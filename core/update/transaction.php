<?php

defined('Just') OR exit;

function update_report(string $status, string $message, ?string $version = null): void {
    update_save(update_state_dir() . '/status.json', ['status' => $status, 'message' => $message, 'version' => $version]);
}

function update_lock_traffic() {
    $file = fopen(update_state_dir() . '/traffic.lock', 'c');
    if (!$file) throw new RuntimeException('Cannot open traffic lock');
    $deadline = microtime(true) + 15;
    do {
        if (flock($file, LOCK_EX | LOCK_NB)) return $file;
        usleep(250000);
    } while (microtime(true) < $deadline);
    fclose($file);
    throw new RuntimeException('Active PHP requests did not drain');
}

function update_work(): string {
    return update_state_dir() . '/work-current';
}

function update_mkdir(string $path): void {
    if (!is_dir($path) && !mkdir($path, 0700, true) && !is_dir($path)) {
        throw new RuntimeException('Cannot create directory');
    }
}

function update_remove_work(string $dir): void {
    if (!is_dir($dir) || is_link($dir)) return;
    foreach (new FilesystemIterator($dir) as $item) {
        if ($item->isDir() && !$item->isLink()) update_remove_work($item->getPathname());
        else @unlink($item->getPathname());
    }
    @rmdir($dir);
}

function update_stage(array $release): void {
    $work = update_work();
    $available = @disk_free_space(update_state_dir());
    if ($available !== false && $available < $release['size'] + 2 * UPDATE_MAX_EXPANDED) {
        throw new RuntimeException('Insufficient space for staging and rollback');
    }
    update_remove_work($work);
    update_mkdir($work);
    $archive = $work . '/download.zip';
    $file = fopen($archive, 'xb');
    if (!$file) throw new RuntimeException('Cannot open staging archive');
    try { update_get($release['url'], $release['size'], $file); }
    finally { fclose($file); }
    clearstatcache(true, $archive);
    if (filesize($archive) !== $release['size'] || !hash_equals($release['sha256'], hash_file('sha256', $archive))) {
        throw new RuntimeException('Package checksum mismatch');
    }
    $zip = new ZipArchive();
    if ($zip->open($archive, ZipArchive::RDONLY) !== true) throw new RuntimeException('Cannot open archive');
    $remaining = array_filter($release['files'], static fn ($hashes) => $hashes['new'] !== null);
    $total = 0;
    try {
        if ($zip->numFiles !== count($remaining)) throw new RuntimeException('Unexpected archive inventory');
        for ($index = 0; $index < $zip->numFiles; ++$index) {
            $info = $zip->statIndex($index);
            $path = $info['name'] ?? '';
            $total += $info['size'] ?? 0;
            if (!isset($remaining[$path]) || $total > UPDATE_MAX_EXPANDED) {
                throw new RuntimeException('Unexpected archive entry');
            }
            $destination = $work . '/next/' . $path;
            update_mkdir(dirname($destination));
            $source = $zip->getStream($path);
            $target = fopen($destination, 'xb');
            try {
                if (!$source || !$target || stream_copy_to_stream($source, $target, $info['size'] + 1) !== $info['size']) {
                    throw new RuntimeException('Cannot stage archive entry');
                }
            } finally {
                if ($source) fclose($source);
                if ($target) fclose($target);
            }
            if (!hash_equals($remaining[$path]['new'], hash_file('sha256', $destination))) {
                throw new RuntimeException('File checksum mismatch');
            }
            unset($remaining[$path]);
        }
    } finally {
        $zip->close();
    }
}

function update_target(string $path): string {
    if (!update_path_valid($path)) throw new RuntimeException('Unmanaged destination');
    $directory = ROOT_DIR;
    foreach (explode('/', $path) as $part) {
        $directory .= '/' . $part;
        $resolved = realpath($directory);
        $expected = str_replace('\\', '/', $directory);
        if (is_link($directory) || ($resolved !== false && strcasecmp(str_replace('\\', '/', $resolved), $expected) !== 0)) {
            throw new RuntimeException('Linked destination');
        }
    }
    return $directory;
}

function update_backup(array $release): array {
    $work = update_work();
    $files = [];
    foreach ($release['files'] as $path => $hashes) {
        $destination = update_target($path);
        if (file_exists($destination) && !is_file($destination)) throw new RuntimeException('Invalid destination type');
        $current = is_file($destination) ? hash_file('sha256', $destination) : null;
        if ($current !== $hashes['old']) throw new RuntimeException('Locally modified file: ' . $path);
        if ($current !== null) {
            $backup = $work . '/old/' . $path;
            update_mkdir(dirname($backup));
            if (!copy($destination, $backup) || hash_file('sha256', $backup) !== $current) {
                throw new RuntimeException('Cannot back up ' . $path);
            }
        }
        $files[$path] = $hashes;
    }
    return ['version' => update_version(), 'files' => $files];
}

function update_apply(array $changes): void {
    foreach ($changes['files'] as $path => $hashes) {
        $destination = update_target($path);
        if ($hashes['new'] === null) {
            if (!unlink($destination)) throw new RuntimeException('Cannot remove ' . $path);
        } else {
            update_mkdir(dirname($destination));
            update_write($destination, file_get_contents(update_work() . '/next/' . $path));
        }
    }
}

function update_php_cli(): string {
    if (is_callable('proc_open') && is_callable('proc_terminate') && is_callable('proc_close')) {
        $name = PHP_OS_FAMILY === 'Windows' ? 'php.exe' : 'php';
        $candidates = PHP_SAPI === 'cli-server' ? [PHP_BINARY] : [];
        $candidates[] = PHP_BINDIR . '/' . $name;
        $candidates[] = dirname(PHP_BINARY) . '/' . $name;
        foreach ($candidates as $path) {
            if (is_file($path) && is_executable($path)) return $path;
        }
    }
    throw new RuntimeException((tr('Хостинг не позволяет запустить проверку PHP. Файлы сайта не изменены.')));
}

function update_health(string $cli): void {
    $pipes = [];
    $process = proc_open([$cli, __DIR__ . '/health.php'], [
        0 => ['pipe', 'r'],
        1 => ['file', update_work() . '/probe.out', 'w'],
        2 => ['file', update_work() . '/probe.err', 'w'],
    ], $pipes, ROOT_DIR);
    if (!is_resource($process)) throw new RuntimeException('Cannot start health check');
    fclose($pipes[0]);
    $deadline = microtime(true) + 15;
    do {
        $result = proc_get_status($process);
        if (!$result['running']) break;
        usleep(100000);
    } while (microtime(true) < $deadline);
    if ($result['running']) proc_terminate($process);
    proc_close($process);
    if ($result['running'] || $result['exitcode'] !== 0 || file_get_contents(update_work() . '/probe.out') !== 'OK') {
        throw new RuntimeException('Updated engine did not pass its launch check');
    }
}

function update_rollback(array $changes): void {
    foreach (array_reverse($changes['files'], true) as $path => $hashes) {
        $destination = update_target($path);
        if ($hashes['old'] === null) {
            if (is_file($destination) && !unlink($destination)) throw new RuntimeException('Cannot undo ' . $path);
        } else {
            $backup = update_work() . '/old/' . $path;
            if (!is_file($backup) || hash_file('sha256', $backup) !== $hashes['old']) {
                throw new RuntimeException('Backup checksum mismatch');
            }
            update_write($destination, file_get_contents($backup));
        }
    }
    update_save(__DIR__ . '/version.json', $changes['version']);
    if (!unlink(update_state_dir() . '/journal.json')) throw new RuntimeException('Cannot clear recovery journal');
}

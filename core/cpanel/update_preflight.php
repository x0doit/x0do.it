<?php

defined('Just') OR exit;

// Keep the existing signed updater's mandatory checks intact. This probe runs
// before it is allowed to start an installation, using the same PHP web pool.
function cpanel_update_preflight(): void {
    $functions = ['proc_open', 'proc_get_status', 'proc_terminate', 'proc_close'];
    foreach ($functions as $function) {
        if (!is_callable($function)) {
            throw new RuntimeException(tr('PHP-пул сайта не разрешает запуск проверки обновления.') . ' ' . $function);
        }
    }
    $binary = PHP_OS_FAMILY === 'Windows' ? 'php.exe' : 'php';
    $candidates = array_unique([PHP_BINDIR . '/' . $binary, dirname(PHP_BINARY) . '/' . $binary]);
    try {
        $cli = @update_php_cli();
    } catch (Throwable $error) {
        throw new RuntimeException(tr('PHP CLI недоступен из веб-пула. Проверьте open_basedir и права запуска.') . ' ' . implode('; ', $candidates));
    }
    if (!is_resource($GLOBALS['update_guard'] ?? null) ||
        !is_writable(update_state_dir()) || !is_writable(ROOT_DIR . '/core/update') ||
        !is_writable(ROOT_DIR . '/core/update/version.json')) {
        throw new RuntimeException(tr('Хостинг не разрешает PHP записывать файлы движка.'));
    }
    if (ini_get('opcache.enable') && !ini_get('opcache.validate_timestamps')) {
        throw new RuntimeException(tr('Хостинг должен проверять изменения PHP-файлов (opcache.validate_timestamps).'));
    }

    // Probe the actual health command, not just the existence of the executable.
    $probe = update_state_dir() . '/preflight-' . bin2hex(random_bytes(12));
    if (!mkdir($probe, 0700)) throw new RuntimeException(tr('Не удалось создать временный каталог проверки.'));
    $process = null;
    try {
        $process = @proc_open([$cli, ROOT_DIR . '/core/update/health.php'], [
            0 => ['pipe', 'r'],
            1 => ['file', $probe . '/out', 'w'],
            2 => ['file', $probe . '/err', 'w'],
        ], $pipes, ROOT_DIR);
        if (!is_resource($process)) throw new RuntimeException(tr('Не удалось запустить проверку PHP CLI.') . ' ' . $cli);
        fclose($pipes[0]);
        $deadline = microtime(true) + 15;
        do {
            $status = proc_get_status($process);
            if (!$status['running']) break;
            usleep(100000);
        } while (microtime(true) < $deadline);
        if ($status['running']) {
            proc_terminate($process, 9);
            throw new RuntimeException(tr('Проверка PHP CLI превысила время ожидания.') . ' ' . $cli);
        }
        if ($status['exitcode'] !== 0 || file_get_contents($probe . '/out') !== 'OK') {
            throw new RuntimeException(tr('PHP CLI не прошёл проверку работоспособности сайта.') . ' ' . $cli);
        }
    } finally {
        if (is_resource($process)) proc_close($process);
        foreach (['out', 'err'] as $file) {
            if (is_file($probe . '/' . $file)) @unlink($probe . '/' . $file);
        }
        @rmdir($probe);
    }
}

function cpanel_update_request_preflight(): void {
    if (!in_array($_POST['update_action'] ?? '', ['check', 'apply'], true)) return;
    if (empty($_SESSION['update_token']) || !hash_equals($_SESSION['update_token'], (string)($_POST['token'] ?? ''))) return;
    try {
        if ((update_panel_status()['status'] ?? '') === 'working') return;
        update_configuration();
        if (($_POST['update_action'] ?? '') === 'check') {
            // Use the same verified release for the response; avoid a second fetch
            // that could expose a new release without a successful preflight.
            $release = update_release();
            if ($release !== null) cpanel_update_preflight();
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store');
            echo json_encode($release
                ? ['status' => 'available', 'message' => tr('Доступна версия') . ' ' . $release['version'] . '.', 'id' => $release['id']]
                : ['status' => 'current', 'message' => tr('Новых обновлений нет.')], JSON_UNESCAPED_UNICODE);
            exit;
        }
        cpanel_update_preflight();
    } catch (Throwable $error) {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        http_response_code(422);
        echo json_encode(['status' => 'error', 'message' => $error instanceof RuntimeException
            ? $error->getMessage() : tr('Не удалось выполнить предварительную проверку обновления.')], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

<?php

// Run on the release machine, with two unpacked clean engine distributions.
if (PHP_SAPI !== 'cli') exit;
define('Just', true);
define('ROOT_DIR', dirname(__DIR__, 2));
require ROOT_DIR . '/core/config/i18n.php';
require __DIR__ . '/common.php';
require ROOT_DIR . '/core/install/migration_plan.php';

function update_inventory(string $root): array {
    $files = [];
    foreach (['core', 'design'] as $directory) {
        $entries = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/' . $directory, FilesystemIterator::SKIP_DOTS));
        foreach ($entries as $entry) {
            $path = str_replace('\\', '/', substr($entry->getPathname(), strlen($root) + 1));
            if (update_path_valid($path)) {
                if (!$entry->isFile() || $entry->isLink()) throw new RuntimeException('Not a regular file: ' . $path);
                $files[$path] = hash_file('sha256', $entry->getPathname());
            }
        }
    }
    ksort($files);
    return $files;
}

try {
    if ($argc !== 5) throw new RuntimeException('Usage: php package.php <previous-engine> <next-engine> <output-dir> <secret-key-file>');
    [$script, $old, $next, $output, $secret_file] = $argv;
    $old = realpath($old);
    $next = realpath($next);
    $output = realpath($output);
    if (!$old || !$next || !$output || $old === $next) throw new RuntimeException('Invalid release directories');
    $secret = base64_decode(trim(file_get_contents($secret_file)), true);
    if (!$secret || strlen($secret) !== SODIUM_CRYPTO_SIGN_SECRETKEYBYTES) throw new RuntimeException('Invalid signing key');
    $publication = update_json($old . '/core/update/channel.json');
    if (!hash_equals($publication['public_key'] ?? '', base64_encode(sodium_crypto_sign_publickey_from_secretkey($secret)))) {
        throw new RuntimeException('The signing key does not match the trusted update channel');
    }
    $from = update_json($old . '/core/update/version.json');
    $to = update_json($next . '/core/update/version.json');
    if (!update_version_valid($from['version'] ?? null) || !update_version_valid($to['version'] ?? null)
        || !version_compare($to['version'], $from['version'], '>') || ($from['schema'] ?? null) !== ($to['schema'] ?? -1)) {
        throw new RuntimeException('The update must preserve the schema and increase the version');
    }
    foreach (['index.php', 'install.php', '.htaccess', 'core/install/schema.php', 'core/config/config.php', 'core/config/server/package.json',
        'core/config/server/package-lock.json', 'core/config/server/server.js',
        'core/update/channel.json', 'core/update/common.php', 'core/update/gate.php', 'core/update/health.php',
        'core/update/panel.php', 'core/update/runner.php', 'core/update/transaction.php',
        'core/update/worker.php'] as $path) {
        if (!is_file($old . '/' . $path) || !is_file($next . '/' . $path)
            || hash_file('sha256', $old . '/' . $path) !== hash_file('sha256', $next . '/' . $path)) {
            throw new RuntimeException('Requires a new base distribution: ' . $path);
        }
    }
    $migrations = migration_transition($old, $next);
    if ($migrations === null) throw new RuntimeException('Install the migration bridge first');
    $before = update_inventory($old);
    $after = update_inventory($next);
    $files = [];
    foreach (array_keys($before + $after) as $path) {
        $previous = $before[$path] ?? null;
        $replacement = $after[$path] ?? null;
        if ($previous !== $replacement) $files[$path] = ['old' => $previous, 'new' => $replacement];
    }
    if (!$files || count($files) > 5000) throw new RuntimeException('Invalid update inventory');
    $archive = $output . '/' . $from['version'] . '--' . $to['version'] . '.zip';
    $manifest = $output . '/' . $from['version'] . '.json';
    $temporary = $output . '/.release-' . bin2hex(random_bytes(12));
    try {
        $zip = new ZipArchive();
        if ($zip->open($temporary, ZipArchive::CREATE | ZipArchive::EXCL) !== true) throw new RuntimeException('Cannot create update archive');
        foreach ($files as $path => $hashes) {
            if ($hashes['new'] !== null) {
                if (!$zip->addFile($next . '/' . $path, $path) || !$zip->setMtimeName($path, 315532800)) {
                    throw new RuntimeException('Cannot add ' . $path);
                }
            }
        }
        if (!array_filter($files, static fn ($item) => $item['new'] !== null)) throw new RuntimeException('At least one replacement or new file is required');
        if (!$zip->close() || filesize($temporary) > UPDATE_MAX_ZIP) throw new RuntimeException('Cannot finalize update archive');
        $payload = json_encode([
            'format' => 1, 'from' => $from['version'], 'version' => $to['version'], 'schema' => $from['schema'],
            'size' => filesize($temporary), 'sha256' => hash_file('sha256', $temporary), 'files' => $files,
        ] + ($migrations ? ['migrations' => $migrations] : []), JSON_THROW_ON_ERROR);
        if (strlen($payload) > 390000) throw new RuntimeException('Signed manifest exceeds client limits');
        $signed = ['payload' => base64_encode($payload), 'signature' => base64_encode(sodium_crypto_sign_detached($payload, $secret))];
        if (!rename($temporary, $archive)) throw new RuntimeException('Cannot publish update archive');
        update_save($manifest, $signed);
        echo basename($manifest) . PHP_EOL . basename($archive) . PHP_EOL;
    } finally {
        sodium_memzero($secret);
        if (is_file($temporary)) @unlink($temporary);
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}

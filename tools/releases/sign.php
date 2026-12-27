<?php

declare(strict_types=1);
require_once __DIR__ . '/lib.php';
define('Just', true);
require_once dirname(__DIR__, 2) . '/core/install/migration_plan.php';

function command(array $args): void {
    $process = proc_open($args, [0 => ['pipe', 'r'], 1 => STDOUT, 2 => STDERR], $pipes, dirname(__DIR__, 2));
    if (!is_resource($process)) release_fail('Cannot start command');
    fclose($pipes[0]);
    if (proc_close($process) !== 0) release_fail('Command failed: ' . $args[0]);
}

function zip_inventory(string $archive, ?string $extract = null): array {
    $zip = new ZipArchive();
    if ($zip->open($archive, ZipArchive::RDONLY) !== true) release_fail('Invalid distribution ZIP');
    $files = [];
    $seen = [];
    $total = 0;
    try {
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $info = $zip->statIndex($i);
            $name = $info['name'];
            if (str_ends_with($name, '/')) continue;
            if (!preg_match('#^(?:(?:core|design)/(?:[a-zA-Z0-9_-]+/)*[a-zA-Z0-9_-]+(?:\.[a-zA-Z0-9_-]+)*|index\.php|install\.php|\.htaccess|LICENSE)$#D', $name) ||
                preg_match('#(?:^|/)(?:node_modules|uploads|content|update-state)(?:/|$)|(?:^|/)(?:db\.php|realtime\.json|install\.lock|install\.pending|install\.mutex)$#i', $name) ||
                isset($seen[strtolower($name)])) release_fail('Unsafe distribution entry');
            $seen[strtolower($name)] = true;
            $total += $info['size'];
            if ($total > RELEASE_MAX_EXPANDED || count($files) >= 5000) release_fail('Distribution limit exceeded');
            $bytes = $zip->getFromIndex($i);
            if ($bytes === false || strlen($bytes) !== $info['size']) release_fail('Cannot read distribution');
            $files[$name] = hash('sha256', $bytes);
            if ($extract !== null) {
                $target = $extract . '/' . $name;
                if (!is_dir(dirname($target))) mkdir(dirname($target), 0700, true);
                if (file_put_contents($target, $bytes) !== strlen($bytes)) release_fail('Cannot extract engine');
            }
        }
    } finally { $zip->close(); }
    ksort($files);
    return $files;
}

function distribution(array $release, string $work): array {
    $version = release_version($release);
    $tag = 'v' . $version;
    $name = 'x0do.it-' . $tag . '.zip';
    $assets = release_assets($release);
    if (!isset($assets[$name])) release_fail('Installation ZIP missing: ' . $tag);
    command(['git', 'merge-base', '--is-ancestor', $tag . '^{commit}', 'HEAD']);
    $original = $work . '/' . $tag . '-git.zip';
    command(['git', 'archive', '--format=zip', '--output=' . $original, $tag]);
    $download = $work . '/' . $name;
    atomic_publish($download, asset_download($release, $assets[$name], RELEASE_MAX_ZIP));
    $directory = $work . '/' . $tag;
    mkdir($directory, 0700);
    $files = zip_inventory($download, $directory);
    if ($files !== zip_inventory($original)) release_fail('Installation ZIP differs from Git tag: ' . $tag);
    $meta = json_decode(file_get_contents($directory . '/core/update/version.json'), true, 8, JSON_THROW_ON_ERROR);
    $channel = json_decode(file_get_contents($directory . '/core/update/channel.json'), true, 8, JSON_THROW_ON_ERROR);
    if (($meta['version'] ?? null) !== $version || ($meta['schema'] ?? null) !== 1 ||
        ($channel['public_key'] ?? null) !== RELEASE_KEY) release_fail('Unsupported distribution: ' . $tag);
    return ['directory' => $directory, 'files' => $files];
}

function expected_changes(array $before, array $after): ?array {
    $changes = [];
    foreach (array_keys($before + $after) as $path) {
        $old = $before[$path] ?? null;
        $new = $after[$path] ?? null;
        if ($old === $new || $path === 'core/update/version.json') continue;
        if (!managed_path($path)) return null;
        $changes[$path] = ['old' => $old, 'new' => $new];
    }
    ksort($changes);
    return $changes;
}

function sign_envelope(array $payload, string $secret): string {
    $json = json_encode($payload, JSON_THROW_ON_ERROR);
    return json_encode(['payload' => base64_encode($json), 'signature' => base64_encode(sodium_crypto_sign_detached($json, $secret))], JSON_THROW_ON_ERROR);
}

function publish_transition(array $release, string $from, string $to, array $old, array $new, array $changes, string $work, string $secret): bool {
    $migrations = migration_transition($old['directory'], $new['directory']);
    if ($migrations === null) {
        echo 'Migration bridge required before ' . $from . ' -> ' . $to . PHP_EOL;
        return false;
    }
    $assets = release_assets($release);
    $name = $from . '--' . $to;
    $zipName = $name . '.zip';
    // Legacy stable publishers only recognize --VERSION.json.
    $preview = str_contains($to, '-rc.');
    $manifestName = $name . ($preview ? '.preview.json' : '.json');
    $dir = $work . '/' . $name;
    mkdir($dir, 0700);
    $zip = $dir . '/' . $zipName;
    $manifest = $dir . '/' . $manifestName;
    if (isset($assets[$zipName])) {
        atomic_publish($zip, asset_download($release, $assets[$zipName], RELEASE_MAX_ZIP));
    } else {
        if (isset($assets[$manifestName])) release_fail('Published manifest has no archive');
        $keyFile = $work . '/.signing-key';
        command([PHP_BINARY, dirname(__DIR__, 2) . '/core/update/package.php', $old['directory'], $new['directory'], $dir, $keyFile]);
    }
    $payload = ['format' => 1, 'from' => $from, 'version' => $to, 'schema' => 1, 'size' => filesize($zip),
        'sha256' => hash_file('sha256', $zip), 'files' => $changes];
    if ($migrations) $payload['migrations'] = $migrations;
    verify_update_zip($zip, $payload);
    if (isset($assets[$manifestName])) {
        $bytes = asset_download($release, $assets[$manifestName], 524288);
        $existing = verify_manifest($bytes, $from, $to, RELEASE_KEY, $preview);
        ksort($existing['files']);
        if ($existing !== $payload) release_fail('Existing manifest differs from expected transition');
        echo 'Already published: ' . $name . PHP_EOL;
        return true;
    }
    $bytes = sign_envelope($payload, $secret);
    if (strlen($bytes) > 524288) release_fail('Manifest exceeds client limits');
    atomic_publish($manifest, $bytes);
    verify_manifest(file_get_contents($manifest), $from, $to, RELEASE_KEY, $preview);
    if (!isset($assets[$zipName])) command(['gh', 'release', 'upload', 'v' . $to, $zip, '--repo', RELEASE_REPO]);
    command(['gh', 'release', 'upload', 'v' . $to, $manifest, '--repo', RELEASE_REPO]);
    return true;
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') !== __FILE__) return;

try {
    if ($argc !== 3 || !version_ok($argv[1])) release_fail('Usage: sign.php <version> <empty work directory>');
    $to = $argv[1];
    $work = realpath($argv[2]);
    if (!$work || iterator_count(new FilesystemIterator($work, FilesystemIterator::SKIP_DOTS)) !== 0) release_fail('Work directory must be empty');
    $secret = base64_decode(trim((string)getenv('UPDATE_SIGNING_KEY')), true);
    putenv('UPDATE_SIGNING_KEY');
    if (!$secret || strlen($secret) !== SODIUM_CRYPTO_SIGN_SECRETKEYBYTES ||
        !hash_equals(RELEASE_KEY, base64_encode(sodium_crypto_sign_publickey_from_secretkey($secret)))) release_fail('Invalid signing key');
    $keyFile = $work . '/.signing-key';
    try {
        umask(0077);
        if (file_put_contents($keyFile, base64_encode($secret), LOCK_EX) === false || !chmod($keyFile, 0600)) release_fail('Cannot protect signing key');
        $releases = github_releases();
        if (!isset($releases[$to])) release_fail('Release is not published');
        $current = distribution($releases[$to], $work);
        $published = 0;
        $candidates = array_filter(array_keys($releases), static fn($v) => str_starts_with($v, $to . '-rc.'));
        usort($candidates, static fn($a, $b) => version_compare($b, $a));
        $pending = $candidates[0] ?? null;
        $preview = str_contains($to, '-rc.');
        foreach ($releases as $from => $release) {
            if (!compatible_channel($from, $to, $preview)) continue;
            // Candidates of a completed series first take its stable release.
            if ($preview && str_contains($from, '-rc.') && isset($releases[explode('-rc.', $from)[0]])) continue;
            $old = distribution($release, $work);
            $changes = expected_changes($old['files'], $current['files']);
            if (!$changes) {
                echo 'No compatible engine transition: ' . $from . ' -> ' . $to . PHP_EOL;
                continue;
            }
            if (publish_transition($releases[$to], $from, $to, $old, $current, $changes, $work, $secret)) {
                ++$published;
                if ($from === $pending) $pending = null;
            }
        }
        if ($pending !== null) release_fail("Missing signed upgrade from $pending to $to");
        if ($preview && !$published) release_fail("No compatible preview transitions to $to");
        echo 'Compatible transitions: ' . $published . PHP_EOL;
    } finally {
        sodium_memzero($secret);
        if (is_file($keyFile)) unlink($keyFile);
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}

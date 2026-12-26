<?php

declare(strict_types=1);
require_once __DIR__ . '/lib.php';

function synchronize(array $releases, string $directory, ?callable $download = null, string $publicKey = RELEASE_KEY): int {
    $download ??= 'asset_download';
    $versions = array_keys($releases);
    usort($versions, static fn ($a, $b) => version_compare($b, $a));
    $selected = [];
    $published = 0;
    foreach ($versions as $to) {
        $release = $releases[$to];
        $assets = release_assets($release);
        foreach ($assets as $name => $asset) {
            if (!str_ends_with($name, '--' . $to . '.json')) continue;
            $from = substr($name, 0, -strlen('--' . $to . '.json'));
            if (!version_ok($from) || !isset($releases[$from]) || !compatible_channel($from, $to)) release_fail('Unexpected transition: ' . $name);
            if (isset($selected[$from])) continue;
            $zipName = $from . '--' . $to . '.zip';
            if (!isset($assets[$zipName])) release_fail('Missing signed archive: ' . $zipName);
            $manifest = $download($release, $asset, 524288);
            $payload = verify_manifest($manifest, $from, $to, $publicKey);
            $zipPath = $directory . '/' . $zipName;
            $manifestPath = $directory . '/' . $from . '.json';
            if (is_link($manifestPath) || is_link($zipPath)) release_fail('Linked publication destination');
            if (is_file($manifestPath)) {
                $oldBytes = file_get_contents($manifestPath);
                $oldEnvelope = json_decode($oldBytes, true, 16, JSON_THROW_ON_ERROR);
                $oldPayload = json_decode(base64_decode($oldEnvelope['payload'], true), true, 16, JSON_THROW_ON_ERROR);
                $previous = verify_manifest($oldBytes, $from, $oldPayload['version'], $publicKey);
                if (version_compare($previous['version'], $to, '>')) {
                    $selected[$from] = true;
                    continue;
                }
                if ($previous['version'] === $to) {
                    // Earlier manually published archives may have different ZIP metadata.
                    // Preserve them only when the signed file changes are identical.
                    ksort($previous['files']);
                    ksort($payload['files']);
                    if ($previous['files'] !== $payload['files'] ||
                        ($previous['migrations'] ?? []) !== ($payload['migrations'] ?? [])) release_fail('Attempt to replace a published transition');
                    verify_update_zip($zipPath, $previous);
                    $selected[$from] = true;
                    continue;
                }
            }
            if (is_file($zipPath)) {
                verify_update_zip($zipPath, $payload);
            } else {
                if (($assets[$zipName]['size'] ?? null) !== $payload['size'] ||
                    ($assets[$zipName]['digest'] ?? '') !== 'sha256:' . $payload['sha256']) release_fail('Archive metadata differs from signature');
                $bytes = $download($release, $assets[$zipName], RELEASE_MAX_ZIP);
                $temporary = $directory . '/.verify-' . bin2hex(random_bytes(12));
                try {
                    atomic_publish($temporary, $bytes);
                    verify_update_zip($temporary, $payload);
                    if (!rename($temporary, $zipPath)) release_fail('Cannot publish archive');
                } finally { if (is_file($temporary)) unlink($temporary); }
            }
            if (!is_file($manifestPath) || file_get_contents($manifestPath) !== $manifest) {
                atomic_publish($manifestPath, $manifest);
                ++$published;
                echo 'Published: ' . $from . ' -> ' . $to . PHP_EOL;
            }
            $selected[$from] = true;
        }
    }
    return $published;
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') !== __FILE__) return;

try {
    if ($argc !== 2 || !is_dir($argv[1]) || is_link($argv[1])) release_fail('Usage: sync.php <existing stable publication directory>');
    $dir = realpath($argv[1]);
    if (!$dir || basename($dir) !== 'stable' || !is_writable($dir)) release_fail('Publication directory must be writable and named stable');
    $lock = fopen($dir . '/.sync.lock', 'c');
    if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) release_fail('Synchronization is already running');
    try {
        $count = synchronize(github_releases(), $dir);
        echo 'Synchronization complete; new manifests: ' . $count . PHP_EOL;
    } finally { fclose($lock); }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}

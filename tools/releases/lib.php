<?php

declare(strict_types=1);

const RELEASE_REPO = 'x0doit/x0do.it';
const RELEASE_KEY = '5JOh12D8FrsF7cdmwx8x3tnS5+RS9gUlVD0lMa6cp8M=';
const RELEASE_MAX_ZIP = 33554432;
const RELEASE_MAX_EXPANDED = 100663296;

function release_fail(string $message): never {
    throw new RuntimeException($message);
}

function version_ok(mixed $version): bool {
    return is_string($version) && preg_match('/^\d+\.\d+\.\d+(?:-rc\.\d+)?$/D', $version) === 1;
}

function release_version(array $release): string {
    $tag = $release['tag_name'] ?? '';
    if (!is_string($tag) || !str_starts_with($tag, 'v') || !version_ok(substr($tag, 1))) release_fail('Invalid release tag');
    return substr($tag, 1);
}

function compatible_channel(string $from, string $to, bool $preview = false): bool {
    return version_compare($to, $from, '>') &&
        ($preview || !str_contains($to, '-rc.') || str_contains($from, '-rc.'));
}

function release_http(string $url, int $limit, bool $api = false): string {
    // Follow only HTTPS redirects to GitHub's own release asset hosts.
    for ($hop = 0; $hop < 5; $hop++) {
        $parts = parse_url($url);
        $host = strtolower($parts['host'] ?? '');
        if (($parts['scheme'] ?? '') !== 'https' || isset($parts['user']) || isset($parts['pass']) ||
            isset($parts['port']) || !in_array($host, ['api.github.com', 'github.com', 'release-assets.githubusercontent.com', 'objects.githubusercontent.com', 'github-releases.githubusercontent.com'], true)) {
            release_fail('Unexpected download host');
        }
        $body = '';
        $curl = curl_init($url);
        $headers = ['Accept: application/vnd.github+json', 'User-Agent: x0doit-release-service/1'];
        if ($api && $host === 'api.github.com' && ($token = getenv('GH_TOKEN'))) $headers[] = 'Authorization: Bearer ' . $token;
        curl_setopt_array($curl, [
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 90,
            CURLOPT_WRITEFUNCTION => static function ($handle, string $chunk) use (&$body, $limit): int {
                if (strlen($body) + strlen($chunk) > $limit) return 0;
                $body .= $chunk;
                return strlen($chunk);
            },
        ]);
        $ok = curl_exec($curl);
        $code = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $redirect = curl_getinfo($curl, CURLINFO_REDIRECT_URL);
        $error = curl_errno($curl);
        curl_close($curl);
        if (!$ok) release_fail('GitHub request failed (cURL ' . $error . ')');
        if (in_array($code, [301, 302, 303, 307, 308], true) && $redirect) {
            $url = $redirect;
            continue;
        }
        if ($code !== 200) release_fail('GitHub returned HTTP ' . $code);
        return $body;
    }
    release_fail('Too many redirects');
}

function github_releases(): array {
    $releases = [];
    for ($page = 1; $page <= 100; $page++) {
        $batch = json_decode(release_http('https://api.github.com/repos/' . RELEASE_REPO . '/releases?per_page=100&page=' . $page, 16777216, true), true, 64, JSON_THROW_ON_ERROR);
        if (!is_array($batch) || !array_is_list($batch)) release_fail('Invalid release list');
        foreach ($batch as $release) {
            if (!empty($release['draft']) || empty($release['published_at'])) continue;
            $tag = $release['tag_name'] ?? '';
            if (!is_string($tag) || !str_starts_with($tag, 'v') || !version_ok(substr($tag, 1))) continue;
            $version = release_version($release);
            if ((bool)($release['prerelease'] ?? false) !== str_contains($version, '-rc.')) release_fail('Release channel does not match tag: ' . $tag);
            if (isset($releases[$version])) release_fail('Duplicate release version');
            $releases[$version] = $release;
        }
        if (count($batch) < 100) return $releases;
    }
    release_fail('Release inventory limit exceeded');
}

function release_assets(array $release): array {
    $assets = [];
    foreach ($release['assets'] ?? [] as $asset) {
        if (($asset['state'] ?? '') !== 'uploaded') continue;
        $name = $asset['name'] ?? '';
        if (!is_string($name) || !preg_match('/^[a-zA-Z0-9][a-zA-Z0-9._-]*$/D', $name)) continue;
        if (isset($assets[$name])) release_fail('Duplicate release asset');
        $assets[$name] = $asset;
    }
    return $assets;
}

function asset_download(array $release, array $asset, int $limit): string {
    $name = $asset['name'] ?? '';
    $size = $asset['size'] ?? 0;
    $digest = $asset['digest'] ?? '';
    if (!is_string($name) || !preg_match('/^[a-zA-Z0-9][a-zA-Z0-9._-]*$/D', $name) ||
        !is_int($size) || $size < 1 || $size > $limit || !is_string($digest) ||
        !preg_match('/^sha256:[a-f0-9]{64}$/D', $digest)) release_fail('Invalid asset metadata');
    $tag = 'v' . release_version($release);
    $body = release_http('https://github.com/' . RELEASE_REPO . '/releases/download/' . $tag . '/' . $name, $limit);
    if (strlen($body) !== $size || !hash_equals(substr($digest, 7), hash('sha256', $body))) release_fail('Asset digest mismatch: ' . $name);
    return $body;
}

function managed_path(string $path): bool {
    return preg_match('#^(?:(?:core/(?:admin|classes|cpanel|install|modules)|design/(?:cpanel|install|x0doit|i18n))/(?:[a-zA-Z0-9_-]+/)*[a-zA-Z0-9_-]+(?:\.[a-zA-Z0-9_-]+)*\.(?:php|tpl|css|js|json|svg|png|jpe?g|webp|woff2?)|core/core\.php|core/config/(?:functions|site_content|i18n)\.php)$#D', $path) === 1
        && $path !== 'core/install/schema.php'
        && !preg_match('#(?:^|/)(?:con|prn|aux|nul|com[1-9]|lpt[1-9])(?:[./]|$)#i', $path)
        && !preg_match('#^design/.*\.php$#i', $path);
}

function verify_manifest(string $envelope, string $from, string $to, string $key = RELEASE_KEY, bool $preview = false): array {
    $signed = json_decode($envelope, true, 16, JSON_THROW_ON_ERROR);
    $payload = base64_decode($signed['payload'] ?? '', true);
    $signature = base64_decode($signed['signature'] ?? '', true);
    $public = base64_decode($key, true);
    if (!$payload || !$signature || !$public || strlen($signature) !== SODIUM_CRYPTO_SIGN_BYTES ||
        strlen($public) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES ||
        !sodium_crypto_sign_verify_detached($signature, $payload, $public)) release_fail('Invalid update signature');
    $release = json_decode($payload, true, 16, JSON_THROW_ON_ERROR);
    if (!version_ok($from) || !version_ok($to) || !compatible_channel($from, $to, $preview) ||
        ($release['format'] ?? null) !== 1 || ($release['from'] ?? null) !== $from || ($release['version'] ?? null) !== $to ||
        ($release['schema'] ?? null) !== 1 || !is_int($release['size'] ?? null) || $release['size'] < 1 || $release['size'] > RELEASE_MAX_ZIP ||
        !is_string($release['sha256'] ?? null) || !preg_match('/^[a-f0-9]{64}$/D', $release['sha256']) ||
        !is_array($release['files'] ?? null) || !$release['files'] || count($release['files']) > 5000) release_fail('Invalid update manifest');
    $seen = [];
    foreach ($release['files'] as $path => $hashes) {
        if (!is_string($path) || !managed_path($path) || isset($seen[strtolower($path)]) || !is_array($hashes) ||
            !array_key_exists('old', $hashes) || !array_key_exists('new', $hashes) || $hashes['old'] === $hashes['new']) release_fail('Invalid update path or hashes');
        foreach (['old', 'new'] as $type) {
            if ($hashes[$type] !== null && (!is_string($hashes[$type]) || !preg_match('/^[a-f0-9]{64}$/D', $hashes[$type]))) release_fail('Invalid file hash');
        }
        $seen[strtolower($path)] = true;
    }
    if (array_key_exists('migrations', $release)) {
        $steps = $release['migrations'];
        if (!is_array($steps) || !array_is_list($steps) || !$steps ||
            !isset($release['files']['core/install/migrations.json']['old'], $release['files']['core/install/migrations.json']['new'])) {
            release_fail('Missing migration history');
        }
        $revision = $steps[0]['version'] ?? null;
        if (!is_int($revision) || $revision < 2) release_fail('Invalid migration revision');
        foreach ($steps as $step) {
            if (($step['version'] ?? null) !== $revision++) release_fail('Nonsequential migration');
        }
    }
    return $release;
}

function verify_update_zip(string $path, array $manifest): void {
    if (!is_file($path) || is_link($path) || filesize($path) !== $manifest['size'] ||
        !hash_equals($manifest['sha256'], hash_file('sha256', $path))) release_fail('Update archive digest mismatch');
    $remaining = array_filter($manifest['files'], static fn(array $hashes) => $hashes['new'] !== null);
    $zip = new ZipArchive();
    if ($zip->open($path, ZipArchive::RDONLY) !== true) release_fail('Invalid update ZIP');
    try {
        if (!$remaining || $zip->numFiles !== count($remaining)) release_fail('Unexpected update inventory');
        $total = 0;
        for ($i = 0; $i < $zip->numFiles; ++$i) {
            $entry = $zip->statIndex($i);
            $name = $entry['name'];
            $total += $entry['size'];
            if (!isset($remaining[$name]) || $total > RELEASE_MAX_EXPANDED) release_fail('Unexpected ZIP entry');
            if ($name === 'core/install/migrations.json') {
                $history = json_decode($zip->getFromIndex($i), true, 16, JSON_THROW_ON_ERROR);
                $steps = $manifest['migrations'] ?? [];
                if (!is_array($history) || !array_is_list($history) ||
                    ($steps && (array_slice($history, -count($steps)) !== $steps ||
                    count($history) + 1 !== $steps[count($steps) - 1]['version']))) {
                    release_fail('Archive and signed migration history differ');
                }
            }
            $stream = $zip->getStream($name);
            if (!$stream) release_fail('Cannot read ZIP entry');
            try {
                $hash = hash_init('sha256');
                if (hash_update_stream($hash, $stream, $entry['size'] + 1) !== $entry['size'] || !hash_equals($remaining[$name]['new'], hash_final($hash))) release_fail('ZIP file hash mismatch');
            } finally { fclose($stream); }
            unset($remaining[$name]);
        }
    } finally { $zip->close(); }
}

function atomic_publish(string $path, string $bytes): void {
    if (is_link($path) || (file_exists($path) && !is_file($path))) release_fail('Unsafe publication destination');
    $temporary = dirname($path) . '/.incoming-' . bin2hex(random_bytes(12));
    try {
        if (file_put_contents($temporary, $bytes, LOCK_EX) !== strlen($bytes)) release_fail('Incomplete write');
        chmod($temporary, 0644);
        if (!rename($temporary, $path)) release_fail('Atomic publication failed');
    } finally { if (is_file($temporary)) unlink($temporary); }
}

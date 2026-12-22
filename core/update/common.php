<?php

defined('Just') OR exit;

const UPDATE_MAX_ZIP = 33554432;
const UPDATE_MAX_EXPANDED = 100663296;

function update_state_dir(): string {
    return ROOT_DIR . '/core/config/update-state';
}

function update_json(string $path): array {
    if (!is_file($path)) return [];
    return json_decode(file_get_contents($path), true, 32, JSON_THROW_ON_ERROR) ?: [];
}

function update_write(string $path, string $contents): void {
    $tmp = dirname($path) . '/.tmp-' . bin2hex(random_bytes(12));
    try {
        if (file_put_contents($tmp, $contents) !== strlen($contents) || !@rename($tmp, $path)) {
            throw new RuntimeException('Cannot write ' . basename($path));
        }
        if (function_exists('opcache_invalidate') && str_ends_with($path, '.php')) {
            @opcache_invalidate($path, true);
        }
    } finally {
        if (is_file($tmp)) @unlink($tmp);
    }
}

function update_save(string $path, array $data): void {
    update_write($path, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
}

function update_version(): array {
    return update_json(__DIR__ . '/version.json');
}

function update_host_issues(): array {
    $issues = [];
    foreach (['curl', 'sodium', 'zip', 'tokenizer'] as $extension) {
        if (!extension_loaded($extension)) $issues[] = $extension;
    }
    foreach (['flock', 'rename', 'random_bytes'] as $function) {
        if (!is_callable($function)) $issues[] = $function;
    }
    if (ini_get('opcache.enable') && !ini_get('opcache.validate_timestamps')) $issues[] = 'opcache.validate_timestamps';
    foreach (['core/config', 'core/update', 'core/update/version.json', 'core/admin', 'core/classes', 'core/cpanel',
        'core/install', 'core/modules', 'design/cpanel', 'design/install', 'design/x0doit', 'design/i18n'] as $path) {
        if (!is_writable(ROOT_DIR . '/' . $path)) $issues[] = $path;
    }
    if (!is_writable(ROOT_DIR . '/core/core.php')) $issues[] = 'core/core.php';
    if (is_dir(update_state_dir()) && !is_writable(update_state_dir())) $issues[] = 'core/config/update-state';
    if (is_dir(ROOT_DIR . '/.git') || is_file(ROOT_DIR . '/.git')) $issues[] = '.git';
    return $issues;
}

function update_version_valid(mixed $version): bool {
    return is_string($version) && preg_match('/^\d+\.\d+\.\d+(?:-rc\.\d+)?$/D', $version) === 1;
}

function update_path_valid(string $path): bool {
    if (!preg_match('#^(?:(?:core/(?:admin|classes|cpanel|install|modules)|design/(?:cpanel|install|x0doit|i18n))/(?:[a-zA-Z0-9_-]+/)*[a-zA-Z0-9_-]+(?:\.[a-zA-Z0-9_-]+)*\.(?:php|tpl|css|js|json|svg|png|jpe?g|webp|woff2?)|core/core\.php|core/config/(?:functions|site_content|i18n)\.php)$#D', $path)) {
        return false;
    }
    return !preg_match('#(?:^|/)(?:con|prn|aux|nul|com[1-9]|lpt[1-9])(?:[./]|$)#i', $path)
        && !preg_match('#^design/.*\.php$#i', $path);
}

function update_configuration(): array {
    if (is_dir(ROOT_DIR . '/.git') || is_file(ROOT_DIR . '/.git')) {
        throw new RuntimeException((tr('Автообновление недоступно в рабочей копии Git.')));
    }
    if (!extension_loaded('curl') || !extension_loaded('sodium') || !extension_loaded('zip') || !extension_loaded('tokenizer')) {
        throw new RuntimeException(tr('Для обновлений необходимы расширения PHP: cURL, Sodium, ZIP, Tokenizer.'));
    }
    if (!is_callable('token_get_all')) {
        throw new RuntimeException(tr('Для обновлений необходимы расширения PHP: cURL, Sodium, ZIP, Tokenizer.'));
    }
    $config = update_json(__DIR__ . '/channel.json');
    $key = base64_decode($config['public_key'] ?? '', true);
    $feed = rtrim($config['feed'] ?? '', '/');
    if (!$key || strlen($key) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES || !update_https_url($feed)) {
        throw new RuntimeException((tr('В дистрибутиве отсутствует доверенный канал обновлений.')));
    }
    return [$feed, $key];
}

function update_https_url(string $url): bool {
    $parts = parse_url($url);
    return filter_var($url, FILTER_VALIDATE_URL) && ($parts['scheme'] ?? '') === 'https'
        && !isset($parts['user']) && !isset($parts['pass'])
        && !str_contains($url, '?') && !str_contains($url, '#');
}

function update_get(string $url, int $limit, $output = null): ?string {
    if (!update_https_url($url)) throw new RuntimeException((tr('Некорректный адрес канала обновлений.')));
    $body = '';
    $received = 0;
    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => $output ? 90 : 12,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_WRITEFUNCTION => static function ($curl, string $chunk) use ($limit, $output, &$body, &$received): int {
            $received += strlen($chunk);
            if ($received > $limit) return 0;
            if ($output) return (int)fwrite($output, $chunk);
            $body .= $chunk;
            return strlen($chunk);
        },
    ]);
    if ($ca = ini_get('curl.cainfo')) curl_setopt($curl, CURLOPT_CAINFO, $ca);
    $ok = curl_exec($curl);
    $code = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    $error = curl_errno($curl);
    if (!$ok) error_log('Update download: ' . curl_error($curl));
    curl_close($curl);
    if ($ok && $code === 404 && !$output) return null;
    if (!$ok && $error === CURLE_SSL_PEER_CERTIFICATE) {
        throw new RuntimeException((tr('Не удалось проверить HTTPS-сертификат канала обновлений.')));
    }
    if (!$ok || $code !== 200) throw new RuntimeException((tr('Канал обновлений не ответил корректно.')));
    return $body;
}

function update_release(): ?array {
    [$feed, $key] = update_configuration();
    $local = update_version();
    if (!update_version_valid($local['version'] ?? null)) throw new RuntimeException((tr('Не удалось определить текущую версию движка.')));
    $envelope = update_get($feed . '/' . $local['version'] . '.json', 524288);
    if ($envelope === null) return null;
    $signed = json_decode($envelope, true, 16, JSON_THROW_ON_ERROR);
    $payload = base64_decode($signed['payload'] ?? '', true);
    $signature = base64_decode($signed['signature'] ?? '', true);
    if (!$payload || !$signature || strlen($signature) !== SODIUM_CRYPTO_SIGN_BYTES ||
        !sodium_crypto_sign_verify_detached($signature, $payload, $key)) {
        throw new RuntimeException((tr('Подпись обновления не прошла проверку.')));
    }
    $release = json_decode($payload, true, 16, JSON_THROW_ON_ERROR);
    if (($release['format'] ?? 0) !== 1 || ($release['from'] ?? null) !== $local['version']
        || ($release['schema'] ?? null) !== $local['schema']
        || !update_version_valid($release['version'] ?? null) || !version_compare($release['version'], $local['version'], '>')
        || !is_string($release['sha256'] ?? null) || !preg_match('/^[a-f0-9]{64}$/D', $release['sha256'])
        || !is_int($release['size'] ?? null) || $release['size'] < 1 || $release['size'] > UPDATE_MAX_ZIP
        || !is_array($release['files'] ?? null) || !$release['files'] || count($release['files']) > 5000) {
        throw new RuntimeException((tr('Пакет не совместим с установленной версией.')));
    }
    $paths = [];
    foreach ($release['files'] as $path => $hashes) {
        $folded = strtolower($path);
        if (!update_path_valid($path) || $path === 'core/install/schema.php'
            || isset($paths[$folded]) || !is_array($hashes)
            || !array_key_exists('old', $hashes) || !array_key_exists('new', $hashes)
            || $hashes['old'] === $hashes['new']) {
            throw new RuntimeException((tr('Список файлов обновления некорректен.')));
        }
        foreach (['old', 'new'] as $kind) {
            if ($hashes[$kind] !== null && (!is_string($hashes[$kind]) || !preg_match('/^[a-f0-9]{64}$/D', $hashes[$kind]))) {
                throw new RuntimeException((tr('Список файлов обновления некорректен.')));
            }
        }
        $paths[$folded] = true;
    }
    $release['url'] = $feed . '/' . $release['from'] . '--' . $release['version'] . '.zip';
    $release['id'] = hash('sha256', $payload);
    return $release;
}

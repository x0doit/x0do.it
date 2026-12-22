<?php

defined('Just') OR exit;

function site_languages(): array {
    return ['en' => 'English', 'ru' => 'Русский', 'uk' => 'Українська', 'es' => 'Español', 'de' => 'Deutsch', 'fr' => 'Français', 'zh-CN' => '简体中文'];
}

function site_locale(): string {
    $value = $GLOBALS['site_locale'] ?? $_COOKIE['site_locale'] ?? '';
    if (is_string($value) && isset(site_languages()[$value])) return $value;
    global $config;
    $default = $config['site_settings']['language'] ?? '';
    if (is_string($default) && isset(site_languages()[$default])) return $default;
    foreach (explode(',', $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '') as $language) {
        $code = strtolower(trim(explode(';', $language, 2)[0]));
        $code = explode('-', $code, 2)[0];
        if ($code === 'zh') return 'zh-CN';
        if (isset(site_languages()[$code])) return $code;
    }
    return 'en';
}

function site_locale_init(): void {
    $selected = $_GET['lang'] ?? null;
    if (is_string($selected) && isset(site_languages()[$selected])) {
        $GLOBALS['site_locale'] = $selected;
        setcookie('site_locale', $selected, [
            'expires' => time() + 31536000,
            'path' => '/',
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'samesite' => 'Lax',
            'httponly' => true,
        ]);
    }
}

function site_dictionary(): array {
    static $catalogs = [];
    $locale = site_locale();
    if (!isset($catalogs[$locale])) {
        $file = ROOT_DIR . '/design/i18n/' . $locale . '.json';
        $english = ROOT_DIR . '/design/i18n/en.json';
        $fallback = is_file($english) ? (json_decode(file_get_contents($english), true) ?: []) : [];
        $catalogs[$locale] = $locale === 'ru' ? [] : array_replace($fallback, is_file($file) ? (json_decode(file_get_contents($file), true) ?: []) : []);
    }
    return $catalogs[$locale];
}


function tr(string $message): string {
    return site_dictionary()[$message] ?? $message;
}

function tr_html(string $message): string {
    return htmlspecialchars(tr($message), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function site_translate_template(string $template): string {
    return preg_replace_callback('/\{i18n:([a-f0-9]{16})\}/', static function ($match) {
        static $messages = null;
        $messages ??= json_decode(file_get_contents(ROOT_DIR . '/design/i18n/messages.json'), true, 32, JSON_THROW_ON_ERROR);
        return tr_html($messages[$match[1]] ?? '');
    }, $template);
}

function site_locale_tokens(): array {
    static $tokens = [];
    $locale = site_locale();
    return $tokens[$locale] ??= [
        '{locale}' => site_locale(),
        '{language-switch}' => site_language_switch(),
        '{locale-head}' => '<script>window.x0doitLocale=' . json_encode(site_locale()) . ';window.x0doitMessages=' . json_encode(site_dictionary(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) . ';</script><script src="/design/i18n/i18n.js?v=' . filemtime(ROOT_DIR . '/design/i18n/i18n.js') . '"></script><link rel="stylesheet" href="/design/i18n/i18n.css?v=' . filemtime(ROOT_DIR . '/design/i18n/i18n.css') . '">',
    ];
}

function site_language_switch(): string {
    $html = '<label class="site-language"><i class="fas fa-globe" aria-hidden="true"></i><select data-site-language aria-label="' . tr_html('Язык') . '">';
    foreach (site_languages() as $code => $label) {
        $html .= '<option value="' . $code . '"' . ($code === site_locale() ? ' selected' : '') . '>' . $label . '</option>';
    }
    return $html . '</select></label>';
}

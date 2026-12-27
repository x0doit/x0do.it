<?php

defined('Just') OR exit;

function site_languages(): array {
    return ['en' => 'English', 'ru' => 'Русский', 'uk' => 'Українська', 'es' => 'Español', 'de' => 'Deutsch', 'fr' => 'Français', 'zh-CN' => '简体中文'];
}

function site_language_policy(): array {
    global $config;
    $settings = $config['site_settings'] ?? [];
    $languages = site_languages();
    $default = $settings['language'] ?? 'en';
    if (!isset($languages[$default])) $default = 'en';
    $order = explode(',', $settings['language_order'] ?? '');
    $ordered = array_replace(array_intersect_key(array_flip($order), $languages), $languages);
    $enabled = array_intersect_key($ordered, array_flip(explode(',', $settings['language_enabled'] ?? '')));
    $enabled = $enabled ? $enabled + [$default => $languages[$default]] : $ordered;
    return [
        'default' => $default, 'ordered' => $ordered, 'enabled' => $enabled,
        'auto' => ($settings['language_auto'] ?? '1') === '1',
        'redirect' => ($settings['language_fallback'] ?? '') === 'redirect',
    ];
}

function site_locale(): string {
    if (isset($GLOBALS['route_locale'])) return $GLOBALS['route_locale'];
    $policy = site_language_policy();
    $value = site_locale_preference();
    if ($value !== 'auto') return $value;
    if (!$policy['auto']) return $policy['default'];
    $matches = [];
    foreach (explode(',', $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '') as $index => $language) {
        $parts = explode(';', $language);
        $code = strtolower(trim(array_shift($parts)));
        $code = explode('-', $code, 2)[0];
        if ($code === 'zh') $code = 'zh-CN';
        if (!isset($policy['enabled'][$code])) continue;
        $weight = 1.0;
        foreach ($parts as $part) {
            if (preg_match('/^\s*q\s*=\s*(0(?:\.\d{0,3})?|1(?:\.0{0,3})?)\s*$/iD', $part, $match)) $weight = (float)$match[1];
        }
        if ($weight > 0) $matches[] = [$code, $weight, $index];
    }
    usort($matches, static fn($a, $b) => ($b[1] <=> $a[1]) ?: ($a[2] <=> $b[2]));
    if ($matches) return $matches[0][0];
    return $policy['default'];
}

function site_locale_preference(): string {
    $value = $GLOBALS['site_locale'] ?? $_COOKIE['site_locale'] ?? '';
    return is_string($value) && isset(site_language_policy()['enabled'][$value]) ? $value : 'auto';
}

function site_locale_init(): void {
    $selected = $_GET['lang'] ?? null;
    if (is_string($selected) && ($selected === 'auto' || isset(site_languages()[$selected]))) {
        $GLOBALS['site_locale'] = $selected;
        setcookie('site_locale', $selected === 'auto' ? '' : $selected, [
            'expires' => $selected === 'auto' ? time() - 3600 : time() + 31536000,
            'path' => '/',
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'samesite' => 'Lax',
            'httponly' => true,
        ]);
    }
    header('Vary: Accept-Language, Cookie', false);
}

function site_dictionary(?string $locale = null): array {
    static $catalogs = [];
    $locale ??= site_locale();
    if (!isset(site_languages()[$locale])) return [];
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

// Only translate known stock values. Custom content stays exactly as entered.
function site_stock_text(string $value, string $source): string {
    if ($value === $source) return tr($source);
    foreach (site_languages() as $locale => $label) {
        if ((site_dictionary($locale)[$source] ?? $source) === $value) return tr($source);
    }
    return $value;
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
    $policy = site_language_policy();
    $selected = $GLOBALS['route_locale'] ?? site_locale_preference();
    if (!$policy['auto'] && $selected === 'auto') $selected = $policy['default'];
    $choice = static function ($code, $label) use ($selected) {
        $active = $code === $selected;
        return '<button type="button" data-site-language="' . $code . '" aria-pressed="' . ($active ? 'true' : 'false') . '"><span>' . $label . '</span><i class="fas fa-check" aria-hidden="true"></i></button>';
    };
    $html = '<div class="site-preferences"><details class="site-preference"><summary aria-label="' . tr_html('Язык') . '" title="' . tr_html('Язык') . '"><i class="fas fa-globe" aria-hidden="true"></i><span class="site-locale-code">' . strtoupper(explode('-', site_locale())[0]) . '</span></summary><div class="site-preference-menu"><div class="site-preference-title">' . tr_html('Язык') . '</div>' . ($policy['auto'] ? $choice('auto', tr_html('Автоматически')) : '');
    foreach ($policy['enabled'] as $code => $label) {
        $html .= $choice($code, $label);
    }
    $html .= '</div></details><details class="site-preference site-appearance"><summary aria-label="' . tr_html('Оформление') . '" title="' . tr_html('Оформление') . '"><i class="fas fa-circle-half-stroke" data-appearance-icon aria-hidden="true"></i></summary><div class="site-preference-menu"><div class="site-preference-title">' . tr_html('Оформление') . '</div>';
    foreach (['auto' => ['Автоматически', 'desktop'], 'light' => ['Светлая', 'sun'], 'dark' => ['Тёмная', 'moon']] as $mode => [$label, $icon]) {
        $html .= '<button type="button" data-site-appearance="' . $mode . '" aria-pressed="false"><i class="fas fa-' . $icon . '" aria-hidden="true"></i><span>' . tr_html($label) . '</span><i class="fas fa-check" aria-hidden="true"></i></button>';
    }
    return $html . '</div></details></div>';
}

<?php
defined('Just') OR exit;

// Scope language prefixes to public editorial routes, never /cpanel, APIs or uploads.
function site_resolve_route(): void {
    if (isset($GLOBALS['update_probe'])) return;
    $path = trim((string)($_GET['route'] ?? ''), '/');
    $parts = explode('/', $path, 2);
    $languages = array_change_key_case(site_languages());
    $prefix = strtolower($parts[0]);
    if (isset($languages[$prefix])) {
        $locale = $prefix === 'zh-cn' ? 'zh-CN' : $prefix;
        $path = $parts[1] ?? '';
        if (!isset(site_language_policy()['enabled'][$locale]) || !site_public_path($path)) {
            http_response_code(404);
            header('X-Robots-Tag: noindex');
            exit;
        }
        $GLOBALS['route_locale'] = $locale;
        $_GET['route'] = $path;
        unset($_GET['app'], $_GET['act'], $_GET['id']);
    }
    if (site_public_path($path) && ($path !== '' || !isset($_GET['app']))) {
        $GLOBALS['page_path'] = '/' . ($path === 'portfolio' ? '' : $path);
    }
}

function site_public_path(string $path): bool {
    return preg_match('#^(?:portfolio|blog|projects|(?:post|project)/[1-9][0-9]*)?$#D', $path) === 1;
}

function site_source_locale(string $section, int $id): string {
    $policy = site_language_policy();
    $locale = site_runtime_setting("original_{$section}_$id");
    return isset(site_languages()[$locale]) ? $locale : $policy['default'];
}

function site_absolute_page(string $path, string $locale): string {
    global $config;
    return rtrim($config['url'], '/') . '/' . $locale . $path;
}

// Use the same eligibility test for HTML, AJAX, language alternates and the sitemap.
function site_page_locales(string $section, array $row, bool $single = false): array {
    $id = $section === 'owner' ? 0 : (int)($row['id'] ?? 0);
    $policy = site_language_policy();
    $source = site_source_locale($section, $id);
    $locales = isset($policy['enabled'][$source]) ? [$source] : [];
    foreach ($policy['enabled'] as $code => $_) {
        if ($code !== $source && site_edition_ready($section, $row,
            static fn($field) => site_translation_for($code, $section, $id, $field, $row[$field], $single))) {
            $locales[] = $code;
        }
    }
    return $locales;
}

function site_edition_ready(string $section, array $row, callable $translation): bool {
    $required = match ($section) {
        'posts' => ['title', 'text'],
        'projects' => ['title', 'descr', 'full_descr'],
        'owner' => ['intro_text'],
    };
    $different = false;
    foreach ($required as $field) {
        $value = trim((string)($row[$field] ?? ''));
        if ($value === '') continue;
        $text = $translation($field);
        if ($text === null) return false;
        if ($field !== 'title' && trim($text) !== $value) $different = true;
    }
    return $different;
}

function site_detail_page(string $section, array $row): void {
    $available = site_page_locales($section, $row, true);
    $GLOBALS['page_locales'] = $available;
    if ($available && site_language_policy()['redirect'] && !in_array(site_locale(), $available, true)
        && isset($GLOBALS['page_path']) && in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)) {
        $args = array_diff_key($_GET, array_flip(['route', 'id', 'app', 'lang']));
        $query = $args ? '?' . http_build_query($args) : '';
        header('Cache-Control: private, no-store');
        header('Location: /' . $available[0] . $GLOBALS['page_path'] . $query, true, 302);
        exit;
    }
}

function site_list_locales(string $section, array $rows): array {
    $locales = [site_language_policy()['default']];
    foreach ($rows as $row) {
        $locales = array_unique(array_merge($locales, site_page_locales($section, $row)));
        if (count($locales) === count(site_language_policy()['enabled'])) break;
    }
    return array_values($locales);
}

function site_page_head(): string {
    if (isset($GLOBALS['translation_preview'])) return '<meta name="robots" content="noindex, nofollow">';
    global $config, $_TITLE;
    $path = $GLOBALS['page_path'] ?? null;
    $locale = site_locale();
    $available = $GLOBALS['page_locales'] ?? [];
    $search = in_array($path, ['/blog', '/projects'], true) && site_content_query() !== '';
    $indexable = $path !== null && in_array($locale, $available, true) && !$search;
    $e = static fn(string $s) => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $html = '<meta data-page-meta name="robots" content="' . ($indexable ? 'index' : 'noindex') . ', follow">' . "\n";
    $html .= '<meta data-page-meta name="description" content="' . $e($config['descr']) . '">' . "\n";
    if ($path === null || !$available) return $html;
    $url = $e(site_absolute_page($path, in_array($locale, $available, true) ? $locale : $available[0]));
    $html .= '<link data-page-meta rel="canonical" href="' . $url . '">' . "\n";
    $og = ['en' => 'en_US', 'ru' => 'ru_RU', 'uk' => 'uk_UA', 'fr' => 'fr_FR',
        'es' => 'es_ES', 'de' => 'de_DE', 'zh-CN' => 'zh_CN'];
    $meta = ['url' => $url, 'type' => str_starts_with($path, '/post/') ? 'article' : 'website',
        'locale' => $og[$locale], 'site_name' => $e(site_name()), 'title' => $e($_TITLE), 'description' => $e($config['descr'])];
    foreach ($meta as $name => $value) {
        $html .= '<meta data-page-meta property="og:' . $name . '" content="' . $value . '">' . "\n";
    }
    if ($indexable) {
        foreach ($available as $lang) {
            $html .= '<link data-page-meta rel="alternate" hreflang="' . $lang . '" href="' . $e(site_absolute_page($path, $lang)) . '">' . "\n";
            if ($lang !== $locale) $html .= '<meta data-page-meta property="og:locale:alternate" content="' . $og[$lang] . '">' . "\n";
        }
        $html .= '<link data-page-meta rel="alternate" hreflang="x-default" href="' . $e(site_absolute_page($path, $available[0])) . '">';
    }
    return $html;
}

function site_sitemap($db): never {
    $pages = ['/' => site_page_locales('owner', site_owner_profile())];
    foreach (['posts' => ['/blog', '/post/', 'title, text'], 'projects' => ['/projects', '/project/', 'title, descr, full_descr']] as $section => [$list, $detail, $columns]) {
        $pages[$list] = [site_language_policy()['default']];
        $rows = $db->super_query("SELECT id, $columns FROM " . DBPREFIX . "_$section ORDER BY id", true);
        foreach ($rows as $row) {
            $locales = site_page_locales($section, $row);
            $pages[$detail . $row['id']] = $locales;
            $pages[$list] = array_values(array_unique(array_merge($pages[$list], $locales)));
        }
        unset($rows);
    }
    header('Content-Type: application/xml; charset=utf-8');
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($pages as $path => $locales) {
        foreach ($locales as $locale) {
            echo '<url><loc>' . htmlspecialchars(site_absolute_page($path, $locale), ENT_XML1, 'UTF-8') . '</loc></url>' . "\n";
        }
    }
    echo '</urlset>';
    exit;
}

<?php
/**
 * Instance translations for public pages. Author: Daniel Chepela (x0doit).
 */

defined('Just') OR exit;

function site_content_catalog(string $locale): array {
    static $catalogs = [];
    if (!isset(site_languages()[$locale])) return [];
    if (!isset($catalogs[$locale])) {
        $file = ROOT_DIR . '/core/config/content/' . $locale . '.json';
        $json = is_file($file) ? @file_get_contents($file) : false;
        $data = $json === false ? null : json_decode($json, true, 12);
        $catalogs[$locale] = is_array($data) ? $data : [];
    }
    return $catalogs[$locale];
}

// Keep the source snapshot with each translation. Older string entries use
// the corresponding English snapshot. Browser forms can change LF to CRLF.
function site_content_overrides(string $section, array $row): array {
    static $fields = [
        'settings' => ['title', 'descr', 'keywords', 'contact_location', 'contact_slogan_title',
            'contact_slogan_text', 'footer_title', 'footer_made_before', 'footer_made_after', 'footer_copyright_text'],
        'owner' => ['hero_greeting', 'hero_intro_prefix', 'hero_intro_suffix', 'hero_role_line_1',
            'hero_role_line_2', 'intro_text', 'about_link_text', 'scroll_hint', 'services_title',
            'theme_chips_label', 'portfolio_title', 'portfolio_button_text', 'contact_title',
            'contact_subtitle', 'contact_name_label', 'contact_email_label', 'contact_message_label', 'contact_submit_text'],
        'stats' => ['label', 'suffix'],
        'services' => ['title', 'descr'],
        'projects' => ['title', 'descr', 'full_descr', 'category'],
        'posts' => ['title', 'text', 'category'],
    ];
    $locale = site_locale();
    $entries = site_content_catalog($locale)[$section] ?? [];
    $id = null;
    if ($section !== 'owner' && $section !== 'settings') {
        $id = $row['id'] ?? null;
        if (!$id) return [];
        $entries = $entries[$id] ?? [];
    }
    if (!is_array($entries) || !$entries) return [];

    $overrides = [];
    foreach ($fields[$section] ?? [] as $field) {
        $current = $row[$field] ?? null;
        $entry = $entries[$field] ?? null;
        if (!is_string($current) || $current === '' || $entry === null) continue;
        if (is_string($entry) && $locale !== 'en') {
            $reference = site_content_catalog('en')[$section] ?? [];
            $source = $id === null ? ($reference[$field] ?? null) : ($reference[$id][$field] ?? null);
            $text = $entry;
        } elseif (is_array($entry)) {
            $source = $entry['source'] ?? null;
            $text = $entry['translation'] ?? null;
        } else {
            continue;
        }
        if (is_string($source) && is_string($text) && trim($text) !== '' &&
            str_replace("\r\n", "\n", $current) === str_replace("\r\n", "\n", $source)) {
            $overrides[$field] = $text;
        }
    }
    return $overrides;
}

function site_content_row(string $section, array $row): array {
    $view = site_content_overrides($section, $row) + $row;
    $category = (string)($row['category'] ?? '');
    $label = site_content_catalog(site_locale())['categories'][$section][$category] ?? null;
    if (is_string($label) && trim($label) !== '') {
        $view['category'] = $label;
    }
    return $view;
}

function site_gallery_caption(int $project, string $image): string {
    $caption = site_content_catalog(site_locale())['gallery'][$project][$image] ?? '';
    return is_string($caption) ? trim($caption) : '';
}

function site_content_query(): string {
    $query = $_GET['q'] ?? '';
    return is_string($query) ? mb_substr(trim($query), 0, 100, 'UTF-8') : '';
}

function site_content_matches(string $query, array $original, array $view): bool {
    if ($query === '') return true;
    foreach (['title', 'category', 'tech', 'descr', 'full_descr', 'text'] as $key) {
        $source = (string)($original[$key] ?? '');
        $text = (string)($view[$key] ?? '');
        if (mb_stripos($source, $query, 0, 'UTF-8') !== false ||
            ($text !== $source && mb_stripos($text, $query, 0, 'UTF-8') !== false)) return true;
    }
    return false;
}

// Filter identity and featured selection always use the untranslated category.
function site_project_filters(array $projects): string {
    $categories = [];
    foreach ($projects as $project) {
        $key = $project['category_key'];
        if ($key === '') continue;
        $categories[$key] ??= match ($key) {
            'Web App' => tr('Приложения'),
            'Tool' => tr('Инструменты'),
            'Backend' => tr('Бэкенд'),
            default => $key,
        };
        if ($project['category'] !== $key) $categories[$key] = $project['category'];
    }
    $html = '';
    foreach ($categories as $key => $label) {
        $html .= '<button class="filter-btn" data-filter="category:' . htmlspecialchars((string)$key, ENT_QUOTES, 'UTF-8')
            . '">' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</button>';
    }
    return $html;
}

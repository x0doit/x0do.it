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

function site_translation_fields(): array {
    return [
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
}

// Published fields are read once per section and language, never per card.
// Drafts are only queried by the owner's editor.
function site_public_translations(string $locale, string $section, ?int $onlyId = null): array {
    global $db;
    static $cache = [];
    if (!defined('DBPREFIX') || !isset($db)) return [];
    $scope = $onlyId ?? 'all';
    if (!isset($cache[$locale][$section][$scope])) {
        $cache[$locale][$section][$scope] = [];
        $filter = $onlyId === null ? '' : " AND entity_id = $onlyId";
        $rows = $db->super_query("SELECT entity_id, field_key, source_hash, published
            FROM `" . DBPREFIX . "_translations` WHERE locale = '{$db->safesql($locale)}'
            AND section = '{$db->safesql($section)}' AND published IS NOT NULL" . $filter, true);
        foreach ($rows as $row) {
            $cache[$locale][$section][$scope][(int)$row['entity_id']][$row['field_key']] = $row;
        }
    }
    return $cache[$locale][$section][$scope];
}

function site_source_hash(string $text): string {
    return hash('sha256', str_replace("\r\n", "\n", $text));
}

// Legacy dictionaries may use the English dictionary as a source snapshot.
function site_file_translation(string $locale, string $section, int $id, string $field, string $current): ?string {
    $catalog = site_content_catalog($locale);
    if ($section === 'gallery') {
        $caption = $catalog['gallery'][$id][$current] ?? '';
        return is_string($caption) && trim($caption) !== '' ? trim($caption) : null;
    }
    if ($field === 'category') {
        $label = $catalog['categories'][$section][$current] ?? '';
        if (is_string($label) && trim($label) !== '') return $label;
    }
    $entries = $catalog[$section] ?? [];
    $entry = $id ? ($entries[$id][$field] ?? null) : ($entries[$field] ?? null);
    if (is_string($entry) && $locale !== 'en') {
        $reference = site_content_catalog('en')[$section] ?? [];
        $source = $id ? ($reference[$id][$field] ?? null) : ($reference[$field] ?? null);
        $text = $entry;
    } elseif (is_array($entry)) {
        $source = $entry['source'] ?? null;
        $text = $entry['translation'] ?? null;
    } else {
        return null;
    }
    return is_string($source) && is_string($text) && trim($text) !== '' &&
        site_source_hash($source) === site_source_hash($current) ? $text : null;
}

function site_translation(string $section, int $id, string $field, string $source, bool $single = false): ?string {
    return site_translation_for(site_locale(), $section, $id, $field, $source, $single);
}

function site_translation_for(string $locale, string $section, int $id, string $field, string $source, bool $single = false): ?string {
    // Only the authenticated Studio POST renderer sets this request-local overlay.
    $preview = $GLOBALS['translation_preview'][$locale][$section][$id][$field] ?? null;
    if ($preview !== null && $preview['hash'] === site_source_hash($source)) {
        return $preview['text'] !== '' ? $preview['text'] : site_file_translation($locale, $section, $id, $field, $source);
    }
    $record = site_public_translations($locale, $section, $single ? $id : null)[$id][$field] ?? null;
    if ($record !== null) {
        return $record['source_hash'] === site_source_hash($source) ? $record['published'] : null;
    }
    return site_file_translation($locale, $section, $id, $field, $source);
}

function site_content_overrides(string $section, array $row, bool $single = false): array {
    $id = in_array($section, ['owner', 'settings'], true) ? 0 : (int)($row['id'] ?? 0);
    $overrides = [];
    foreach (site_translation_fields()[$section] ?? [] as $field) {
        $current = $row[$field] ?? null;
        if (!is_string($current) || $current === '') continue;
        $text = site_translation($section, $id, $field, $current, $single);
        if ($text !== null) $overrides[$field] = $text;
    }
    return $overrides;
}

function site_content_row(string $section, array $row, bool $single = false): array {
    return site_content_overrides($section, $row, $single) + $row;
}

function site_gallery_caption(int $project, string $image): string {
    return site_translation('gallery', $project, site_source_hash($image), $image, true) ?? '';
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

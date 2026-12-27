<?php
defined('Just') OR exit;

const STUDIO_FILTERS = ['empty' => 'Нет перевода', 'draft' => 'Черновики', 'stale' => 'Оригинал изменён'];

function studio_link(string $locale, string $group, int $id, string $filter = ''): string {
    return '/cpanel/settings/translations?' . http_build_query([
        'locale' => $locale, 'group' => $group, 'entity' => $id, 'filter' => $filter ?: null,
    ], '', '&amp;');
}

// Batch source documents by type; no additional query per language or field.
function translation_inventory($db, string $only = ''): Generator {
    foreach (['settings', 'owner'] as $group) {
        if (!$only || $only === $group) yield [$group, 0, tr(TRANSLATION_GROUPS[$group]), translation_sources($db, $group, 0)];
    }
    $tables = ['services' => 'owner_services', 'stats' => 'owner_stats', 'posts' => 'posts', 'projects' => 'projects'];
    foreach ($tables as $group => $table) {
        if ($only && $only !== $group && !($only === 'gallery' && $group === 'projects')) continue;
        foreach ($db->super_query('SELECT * FROM ' . DBPREFIX . '_' . $table . ' ORDER BY id DESC', true) as $row) {
            $name = $row['title'] ?? $row['label'] ?? '';
            if (!$only || $only === $group) yield [$group, (int)$row['id'], $name, translation_source_fields($group, $row)];
            if ((!$only || $only === 'gallery') && $group === 'projects' && !empty($row['gallery'])) {
                yield ['gallery', (int)$row['id'], $name, translation_source_fields('gallery', $row)];
            }
        }
    }
}


// Group queries bound the number of round trips; the editor only loads its active language and section.
function studio_records($db, string $locale = '', string $group = ''): array {
    $records = [];
    $where = $locale ? " WHERE locale = '$locale' AND section = '$group'" : '';
    foreach ($db->super_query('SELECT * FROM ' . DBPREFIX . '_translations' . $where, true) as $row) {
        $records[$row['locale']][$row['section']][$row['entity_id']][$row['field_key']] = $row;
    }
    return $records;
}

function studio_counts(array $fields): array {
    $counts = ['total' => count($fields), 'ready' => 0, 'empty' => 0, 'draft' => 0, 'stale' => 0];
    foreach ($fields as $field) {
        $counts['ready'] += (int)$field['ready'];
        $counts['draft'] += (int)$field['has_draft'];
        if (in_array($field['status'], ['stale', 'empty'], true)) ++$counts[$field['status']];
    }
    return $counts;
}

function studio_queue(string $label, string $icon, array $entries): string {
    $html = '<section><h3><i class="fas fa-' . $icon . '"></i>' . tr_html($label) . '</h3>';
    foreach (array_slice($entries, 0, 5) as $entry) $html .= $entry;
    return $html . (!$entries ? '<p>' . tr_html('Нет материалов.') . '</p>' : '') . '</section>';
}

function translation_overview($db): string {
    $policy = site_language_policy();
    $locale = $_GET['locale'] ?? '';
    if (!is_string($locale) || !isset($policy['ordered'][$locale])) $locale = '';
    $filter = $_GET['filter'] ?? '';
    if (!is_string($filter) || !isset(STUDIO_FILTERS[$filter])) $filter = '';
    $records = studio_records($db);
    $counts = array_fill_keys(array_keys($policy['ordered']), studio_counts([]) + ['pages' => 0]);
    $attention = $drafts = [];
    $details = '';
    $pages = 0;
    foreach (translation_inventory($db) as [$group, $id, $name, $sources]) {
        if (!$sources) continue;
        $page = in_array($group, ['owner', 'projects', 'posts'], true);
        if ($page) ++$pages;
        foreach ($policy['ordered'] as $code => $language) {
            $fields = translation_field_states($sources, $records[$code][$group][$id] ?? [], $code, $group, $id);
            $summary = studio_counts($fields);
            foreach ($summary as $key => $n) $counts[$code][$key] += $n;
            if ($page && isset($policy['enabled'][$code]) && ($code === site_source_locale($group, $id) ||
                site_edition_ready($group, $sources, static fn($key) => $fields[$key]['live']))) {
                ++$counts[$code]['pages'];
            }
            $matches = $summary[$filter ?: 'total'];
            if ($locale === $code && $matches) {
                $details .= '<a href="' . studio_link($code, $group, $id, $filter) . '"><small>' . tr_html(TRANSLATION_GROUPS[$group])
                    . '</small><strong>' . cpanel_e($name) . '</strong><span>' . $matches . ' <i class="fas fa-chevron-right"></i></span></a>';
            }
            if (!$summary['draft'] && !$summary['stale']) continue;
            $link = '<a href="' . studio_link($code, $group, $id) . '"><span>' . cpanel_e($name) . '</span><small>'
                . tr_html(TRANSLATION_GROUPS[$group]) . ' · ' . $language . '</small></a>';
            if ($summary['draft']) $drafts["$code:$group:$id"] = $link;
            if ($summary['stale']) $attention[] = $link;
        }
    }
    $recent = array_intersect_key($_SESSION['studio_recent'] ?? [], $drafts);
    $drafts = array_replace($recent, $drafts);
    $rows = '';
    $head = '<div class="studio-columns">';
    foreach (['Язык', 'Готовность', 'Страницы для индексации', ...array_values(STUDIO_FILTERS)] as $text) {
        $head .= '<span>' . tr_html($text) . '</span>';
    }
    foreach ($counts as $code => $count) {
        $target = '/cpanel/settings/translations?view=overview&amp;locale=' . $code;
        $percent = (int)floor(100 * $count['ready'] / max(1, $count['total']));
        $rows .= '<div class="locale-coverage"><a href="' . $target . '#materials" lang="' . $code . '"><b>'
            . strtoupper(explode('-', $code)[0]) . '</b><span>' . $policy['ordered'][$code]
            . (!isset($policy['enabled'][$code]) ? '<small>' . tr_html('Отключено') . '</small>' : '') . '</span></a>'
            . '<div title="' . $count['ready'] . ' / ' . $count['total'] . '"><progress aria-label="' . tr_html('Готовность')
            . '" max="100" value="' . $percent . '"></progress>' . $percent . '%</div>'
            . '<span><small>' . tr_html('Страницы для индексации') . '</small>' . $count['pages'] . ' / ' . $pages . '</span>';
        foreach (STUDIO_FILTERS as $key => $label) {
            $rows .= '<a href="' . $target . '&amp;filter=' . $key . '#materials" data-filter="' . $key
                . '" aria-label="' . tr_html($label) . ': ' . $count[$key] . '"><small>' . tr_html($label)
                . '</small>' . ($count[$key] ? '<strong>' . $count[$key] . '</strong>' : '0') . '</a>';
        }
        $rows .= '</div>';
    }
    $heading = $locale ? $policy['ordered'][$locale] . ($filter ? ' · ' . tr_html(STUDIO_FILTERS[$filter]) : '') : '';
    return '<section class="locale-overview"><div class="translation-context"><h2>' . tr_html('Обзор переводов')
        . '</h2><a href="/cpanel/settings/languages"><i class="fas fa-sliders"></i> ' . tr_html('Языки') . '</a></div>'
        . $head . '</div>' . $rows
        . ($locale ? '<div id="materials"><h2>' . $heading . '</h2>' . ($details ?: '<p>' . tr_html('Нет материалов.') . '</p>') . '</div>' : '')
        . '<div class="studio-queues">' . studio_queue('Требуют внимания', 'clock-rotate-left', $attention)
        . studio_queue('Продолжить работу', 'pen-to-square', $drafts) . '</div></section>';
}

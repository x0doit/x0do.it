<?php
defined('Just') OR exit;

function language_store($db, array $settings): never {
    $token = $_POST['token'] ?? null;
    if (!is_string($token) || empty($_SESSION['translation_token']) || !hash_equals($_SESSION['translation_token'], $token)) {
        translation_reply(403, 'Обновите страницу и попробуйте снова.');
    }
    $db->query('START TRANSACTION');
    try {
        foreach ($settings as $key => $value) {
            $db->query("INSERT INTO " . DBPREFIX . "_site_settings (setting_key, setting_value, updated_at)
                VALUES ('" . $db->safesql($key) . "', '" . $db->safesql($value) . "', UNIX_TIMESTAMP())
                ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = VALUES(updated_at)");
        }
        $db->query('COMMIT');
    } catch (Throwable $e) {
        $db->query('ROLLBACK');
        translation_reply(500, 'Не удалось сохранить настройки.');
    }
    translation_reply(200, 'Настройки сохранены.');
}

function language_save($db): never {
    header('Content-Type: application/json; charset=utf-8');
    $default = $_POST['language'] ?? null;
    $order = $_POST['order'] ?? [];
    $enabled = $_POST['enabled'] ?? [];
    $valid = array_keys(site_languages());
    foreach ([$order, $enabled] as $codes) {
        if (!is_array($codes) || !array_is_list($codes) || array_filter($codes, 'is_string') !== $codes
            || array_diff($codes, $valid) || count($codes) !== count(array_unique($codes))) {
            translation_reply(422, 'Не удалось сохранить настройки.');
        }
    }
    if (count($order) !== count($valid) || !in_array($default, $enabled, true)) {
        translation_reply(422, 'Включите основной язык сайта.');
    }
    language_store($db, [
        'language' => $default, 'language_order' => implode(',', $order),
        'language_enabled' => implode(',', $enabled),
        'language_auto' => isset($_POST['auto']) ? '1' : '0',
        'language_fallback' => ($_POST['fallback'] ?? '') === 'redirect' ? 'redirect' : 'inline',
    ]);
}

function translation_save_original($db): never {
    header('Content-Type: application/json; charset=utf-8');
    $group = $_POST['group'] ?? '';
    $id = filter_var($_POST['entity'] ?? 0, FILTER_VALIDATE_INT);
    $locale = $_POST['original'] ?? null;
    if (!in_array($group, ['posts', 'projects'], true) || !$id || $id < 1
        || !is_string($locale) || !isset(site_languages()[$locale])
        || !translation_sources($db, $group, $id)) translation_reply(422, 'Не удалось сохранить настройки.');
    language_store($db, ["original_{$group}_$id" => $locale]);
}

function language_options(string $selected): string {
    $html = '';
    foreach (site_language_policy()['ordered'] as $code => $name) {
        $html .= '<option value="' . $code . '"' . ($code === $selected ? ' selected' : '') . '>' . $name . '</option>';
    }
    return $html;
}

function translation_original_form(string $group, int $id, string $token): string {
    return '<form data-original-language class="cpanel-field" method="post">'
        . '<input type="hidden" name="mode" value="original"><input type="hidden" name="token" value="' . $token . '">'
        . '<input type="hidden" name="group" value="' . $group . '"><input type="hidden" name="entity" value="' . $id . '">'
        . '<label for="original-language">' . tr_html('Язык оригинала') . '</label>'
        . '<select id="original-language" name="original">' . language_options(site_runtime_setting("original_{$group}_$id", site_language_policy()['default'])) . '</select>'
        . '<button type="submit" class="cpanel-icon-btn" disabled title="' . tr_html('Сохранить') . '" aria-label="' . tr_html('Сохранить') . '"><i class="fas fa-check"></i></button></form>';
}

function language_screen(): string {
    $policy = site_language_policy();
    $token = $_SESSION['translation_token'] ??= bin2hex(random_bytes(32));
    $rows = '';
    foreach ($policy['ordered'] as $code => $name) {
        $rows .= '<div class="locale-row" data-code="' . $code . '"><input type="hidden" name="order[]" value="' . $code . '">'
            . '<label><input type="checkbox" name="enabled[]" value="' . $code . '"' . (isset($policy['enabled'][$code]) ? ' checked' : '') . '>'
            . '<span lang="' . $code . '">' . $name . '</span><small>/' . $code . '/</small></label>';
        foreach (['up' => 'Выше', 'down' => 'Ниже'] as $move => $label) {
            $rows .= '<button type="button" class="cpanel-icon-btn" data-move="' . $move . '" title="' . tr_html($label)
                . '" aria-label="' . $name . ': ' . tr_html($label) . '"><i class="fas fa-chevron-' . $move . '"></i></button>';
        }
        $rows .= '</div>';
    }
    return cpanel_tpl('sections/languages', [
        '{token}' => $token, '{default-label}' => tr_html('Основной язык'), '{options}' => language_options($policy['default']),
        '{fallback-label}' => tr_html('Если нет перевода'), '{inline}' => tr_html('Показать оригинал'),
        '{redirect}' => tr_html('Открыть страницу на языке оригинала'), '{redirect-selected}' => $policy['redirect'] ? 'selected' : '',
        '{auto-label}' => tr_html('Определять язык по настройкам браузера'), '{auto-checked}' => $policy['auto'] ? 'checked' : '',
        '{rows}' => $rows, '{save}' => tr_html('Сохранить'), '{overview}' => tr_html('Обзор переводов'),
    ]);
}

// Batch source documents by type; no additional query per language or field.
function translation_inventory($db): Generator {
    foreach (['settings', 'owner'] as $group) {
        yield [$group, 0, tr(TRANSLATION_GROUPS[$group]), translation_sources($db, $group, 0)];
    }
    $tables = ['services' => 'owner_services', 'stats' => 'owner_stats', 'posts' => 'posts', 'projects' => 'projects'];
    foreach ($tables as $group => $table) {
        foreach ($db->super_query('SELECT * FROM ' . DBPREFIX . '_' . $table . ' ORDER BY id DESC', true) as $row) {
            $name = $row['title'] ?? $row['label'] ?? '';
            yield [$group, (int)$row['id'], $name, translation_source_fields($group, $row)];
            if ($group === 'projects' && !empty($row['gallery'])) {
                yield ['gallery', (int)$row['id'], $name, translation_source_fields('gallery', $row)];
            }
        }
    }
}

function translation_overview($db): string {
    $policy = site_language_policy();
    $locale = $_GET['locale'] ?? '';
    if (!is_string($locale) || !isset($policy['ordered'][$locale])) $locale = '';
    $filters = ['empty' => 'Нет перевода', 'draft' => 'Черновик', 'stale' => 'Оригинал изменён'];
    $filter = $_GET['filter'] ?? '';
    if (!is_string($filter) || !isset($filters[$filter])) $filter = '';
    $records = [];
    foreach ($db->super_query('SELECT * FROM ' . DBPREFIX . '_translations', true) as $r) {
        $records[$r['locale']][$r['section']][$r['entity_id']][$r['field_key']] = $r;
    }
    $counts = array_fill_keys(array_keys($policy['ordered']), ['total' => 0, 'done' => 0, 'empty' => 0, 'draft' => 0, 'stale' => 0]);
    $details = '';
    $base = '/cpanel/settings/translations';
    foreach (translation_inventory($db) as [$group, $id, $name, $sources]) {
        foreach ($counts as $code => &$count) {
            $fields = translation_field_states($sources, $records[$code][$group][$id] ?? [], $code, $group, $id);
            $matches = 0;
            foreach ($fields as $entry) {
                $state = $entry['status'];
                $count['total']++;
                $count[isset($filters[$state]) ? $state : 'done']++;
                if ($filter === '' || $filter === $state) $matches++;
            }
            if ($locale === $code && $matches) {
                $details .= '<a href="' . $base . '?locale=' . $code . '&amp;group=' . $group . '&amp;entity=' . $id . '">'
                    . '<small>' . tr_html(TRANSLATION_GROUPS[$group]) . '</small><strong>' . cpanel_e($name) . '</strong>'
                    . '<span>' . $matches . ' <i class="fas fa-chevron-right"></i></span></a>';
            }
        }
        unset($count);
    }
    $rows = '';
    foreach ($counts as $code => $count) {
        $target = $base . '?view=overview&amp;locale=' . $code;
        $percent = (int)floor(100 * $count['done'] / max(1, $count['total']));
        $rows .= '<div class="locale-coverage"><a href="' . $target . '#materials" lang="' . $code . '">'
            . $policy['ordered'][$code] . (!isset($policy['enabled'][$code]) ? ' <small>' . tr_html('Отключено') . '</small>' : '')
            . '</a><div><progress max="100" value="' . $percent . '"></progress><span>' . $percent . '%</span></div>';
        foreach ($filters as $key => $label) {
            $rows .= '<a href="' . $target . '&amp;filter=' . $key . '#materials"><small>' . tr_html($label) . '</small> ' . $count[$key] . '</a>';
        }
        $rows .= '</div>';
    }
    $heading = $locale ? $policy['ordered'][$locale] . ($filter ? ' · ' . tr_html($filters[$filter]) : '') : '';
    return '<section class="locale-overview"><div class="translation-context"><h2>' . tr_html('Обзор переводов')
        . '</h2><a href="/cpanel/settings/languages"><i class="fas fa-sliders"></i> ' . tr_html('Языки') . '</a></div>'
        . $rows . ($locale ? '<div id="materials"><h2>' . $heading . '</h2>' . ($details ?: '<p>' . tr_html('Нет материалов.') . '</p>') . '</div>' : '') . '</section>';
}

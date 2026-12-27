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

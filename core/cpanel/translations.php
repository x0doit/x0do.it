<?php
defined('Just') OR exit;

const TRANSLATION_GROUPS = [
    'settings' => 'Сайт', 'owner' => 'О владельце', 'projects' => 'Проекты', 'posts' => 'Блог',
    'services' => 'Услуги', 'stats' => 'Статистика', 'gallery' => 'Галерея',
];

require_once __DIR__ . '/translation_inventory.php';

function translation_sources($db, string $section, int $id, bool $lock = false): array {
    $suffix = $lock ? ' FOR UPDATE' : '';
    if ($section === 'settings') {
        if ($id !== 0) return [];
        $rows = $db->super_query("SELECT setting_key, setting_value FROM `" . DBPREFIX . "_site_settings`" . $suffix, true);
        $row = array_column($rows, 'setting_value', 'setting_key') + site_default_settings();
    } else {
        if (($section === 'owner') !== ($id === 0)) return [];
        $table = match ($section) {
            'owner' => 'owner_profile', 'stats' => 'owner_stats', 'services' => 'owner_services',
            'gallery', 'projects' => 'projects', 'posts' => 'posts',
        };
        $row = $db->super_query("SELECT * FROM `" . DBPREFIX . "_$table` WHERE id = " . ($id ?: 1) . $suffix);
        if (!$row) return [];
    }
    return translation_source_fields($section, $row);
}

function translation_source_fields(string $section, array $row): array {
    $sources = [];
    if ($section === 'gallery') {
        foreach (explode(',', $row['gallery'] ?? '') as $path) {
            $path = trim($path);
            if ($path !== '') $sources[site_source_hash($path)] = $path;
        }
    } else {
        foreach (site_translation_fields()[$section] as $key) {
            $text = (string)($row[$key] ?? '');
            if ($text !== '') $sources[$key] = $text;
        }
    }
    return $sources;
}

function translation_document($db, string $locale, string $section, int $id, bool $lock = false): array {
    $sources = translation_sources($db, $section, $id, $lock);
    $table = DBPREFIX . '_translations';
    $list = $db->super_query("SELECT * FROM `$table` WHERE locale = '$locale' AND section = '$section'
        AND entity_id = $id ORDER BY field_key" . ($lock ? ' FOR UPDATE' : ''), true);
    $records = array_column($list, null, 'field_key');
    $fields = translation_field_states($sources, $records, $locale, $section, $id);
    // The source-language label is presentation only, not a concurrent text change.
    $revision = hash('sha256', json_encode([$locale, $section, $id, $sources, array_column($fields, 'value'), $records], JSON_THROW_ON_ERROR));
    return [$fields, $revision];
}

function translation_field_states(array $sources, array $records, string $locale, string $section, int $id): array {
    $fields = [];
    $original = $section !== 'gallery' && $locale === site_source_locale($section, $id);
    foreach ($sources as $key => $source) {
        $record = $records[$key] ?? [];
        $hash = site_source_hash($source);
        $file = site_file_translation($locale, $section, $id, $key, $source);
        $draft = $record['draft'] ?? null;
        $public = $record['published'] ?? null;
        $stale = $draft !== null ? $record['draft_hash'] !== $hash
            : ($public !== null && $record['source_hash'] !== $hash);
        $status = match (true) {
            $stale => 'stale', $draft !== null => 'draft', $public !== null => 'published',
            $file !== null => 'file', default => 'empty',
        };
        if ($status === 'empty' && $original) {
            $status = 'original';
        }
        $live = $public === null ? $file : ($record['source_hash'] === $hash ? $public : null);
        $fields[$key] = [
            'source' => $source, 'value' => $draft ?? $public ?? $file ?? '', 'status' => $status,
            'has_draft' => $draft !== null, 'live' => $live, 'ready' => $original || $live !== null,
        ];
    }
    return $fields;
}

function translation_reply(int $code, string $message, array $data = []): never {
    http_response_code($code);
    echo json_encode(['status' => $code === 200 ? 'success' : 'error', 'message' => tr($message)] + $data);
    exit;
}

function translation_save($db): never {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    $token = $_POST['token'] ?? null;
    $locale = $_POST['locale'] ?? null;
    $section = $_POST['group'] ?? null;
    $id = filter_var($_POST['entity'] ?? null, FILTER_VALIDATE_INT);
    $mode = $_POST['mode'] ?? '';
    if (!is_string($token) || empty($_SESSION['translation_token']) || !hash_equals($_SESSION['translation_token'], $token)) {
        translation_reply(403, 'Обновите страницу и попробуйте снова.');
    }
    if (!is_string($locale) || !isset(site_languages()[$locale]) || !is_string($section) ||
        !isset(TRANSLATION_GROUPS[$section]) || $id === false || $id < 0 || !in_array($mode, ['draft', 'publish', 'discard', 'preview'], true)) {
        translation_reply(422, 'Не удалось сохранить настройки.');
    }
    if ($mode === 'preview') {
        [$fields, $revision] = translation_document($db, $locale, $section, $id);
        if (!$fields || $revision !== ($_POST['revision'] ?? null)) {
            translation_reply(409, 'Оригинал или перевод изменился. Обновите страницу.');
        }
        require_once CORE_DIR . '/cpanel/translation_preview.php';
        translation_preview($db, $locale, $section, $id, $fields);
    }

    $documentKey = "$locale:$section:$id";
    $submitted = $_POST['revision'] ?? null;
    $editsJson = $_POST['edits'] ?? null;
    if (!is_string($submitted) || !is_string($editsJson)) translation_reply(422, 'Нет изменений.');
    $receipt = $mode === 'draft' ? hash('sha256', $submitted . ':' . $editsJson) : null;
    $db->query('START TRANSACTION');
    try {
        [$fields, $revision] = translation_document($db, $locale, $section, $id, true);
        // The previous POST may have committed before its response was lost.
        // Acknowledge an exact replay only while that write is still current.
        if ($fields && $receipt && $revision !== $submitted &&
            ($_SESSION['studio_receipts'][$documentKey] ?? null) === [$receipt, $revision]) {
            $db->query('ROLLBACK');
            translation_reply(200, 'Черновик сохранён.', ['revision' => $revision]);
        }
        if (!$fields || $revision !== $submitted) {
            throw new DomainException('Оригинал или перевод изменился. Обновите страницу.');
        }
        $edits = json_decode($editsJson, true);
        if (!is_array($edits) || !$edits) throw new InvalidArgumentException('Нет изменений.');
        $table = DBPREFIX . '_translations';
        foreach ($edits as $key => $value) {
            if (!isset($fields[$key]) || !is_string($value) || strlen($value) > 1000000) {
                throw new InvalidArgumentException('Не удалось сохранить настройки.');
            }
            $source = $fields[$key]['source'];
            $value = trim(str_replace(["\r\n", "\0"], ["\n", ''], $value));
            $where = "locale = '$locale' AND section = '$section' AND entity_id = $id AND field_key = '$key'";
            if ($mode === 'discard') {
                $db->query("UPDATE `$table` SET draft = NULL, draft_hash = NULL WHERE $where");
                $db->query("DELETE FROM `$table` WHERE $where AND published IS NULL");
                continue;
            }
            if ($value === '' && $mode === 'publish') {
                $db->query("DELETE FROM `$table` WHERE $where");
                continue;
            }
            if ($mode === 'publish' && $section === 'settings') {
                foreach (['{sname}', '[accent]', '[/accent]'] as $marker) {
                    if (substr_count($source, $marker) !== substr_count($value, $marker)) {
                        throw new InvalidArgumentException('Сохраните метки оригинала в переводе.');
                    }
                }
            }
            $text = "'" . $db->safesql($value) . "'";
            $hash = site_source_hash($source);
            $values = $mode === 'draft' ? "draft = $text, draft_hash = '$hash'"
                : "published = $text, source_hash = '$hash', draft = NULL, draft_hash = NULL";
            $db->query("INSERT INTO `$table` SET locale = '$locale', section = '$section', entity_id = $id,
                field_key = '$key', $values ON DUPLICATE KEY UPDATE $values");
        }
        // Return the revision we wrote, not a concurrent edit committed just after us.
        [, $revision] = translation_document($db, $locale, $section, $id, true);
        $db->query('COMMIT');
    } catch (Throwable $error) {
        $db->query('ROLLBACK');
        if ($error instanceof InvalidArgumentException) translation_reply(422, $error->getMessage());
        if ($error instanceof DomainException) translation_reply(409, $error->getMessage());
        error_log('Translation save: ' . $error->getMessage());
        translation_reply(500, 'Не удалось сохранить настройки.');
    }
    $recent = $_SESSION['studio_recent'] ?? [];
    unset($recent[$documentKey], $_SESSION['studio_receipts'][$documentKey]);
    if ($receipt) {
        $receipts = [$documentKey => [$receipt, $revision]] + ($_SESSION['studio_receipts'] ?? []);
        $_SESSION['studio_receipts'] = array_slice($receipts, 0, 12, true);
    }
    $_SESSION['studio_recent'] = array_slice([$documentKey => true] + $recent, 0, 12, true);
    translation_reply(200, match ($mode) {
        'draft' => 'Черновик сохранён.', 'publish' => 'Перевод опубликован.', 'discard' => 'Черновик удалён.',
    }, ['revision' => $revision]);
}

function translation_screen($db): string {
    if (($_GET['view'] ?? null) === 'overview') return translation_overview($db);
    $groups = TRANSLATION_GROUPS;
    $policy = site_language_policy();
    $languages = $policy['ordered'];
    $targets = array_diff_key($policy['enabled'], [$policy['default'] => true]);
    $locale = $_GET['locale'] ?? (isset($targets[site_locale()]) ? site_locale() : (array_key_first($targets) ?? $policy['default']));
    if (!is_string($locale) || !isset($languages[$locale])) $locale = 'en';
    $section = $_GET['group'] ?? 'settings';
    if (!is_string($section) || !isset($groups[$section])) $section = 'settings';
    $filter = $_GET['filter'] ?? '';
    if (!is_string($filter) || !isset(STUDIO_FILTERS[$filter])) $filter = '';
    $records = studio_records($db, $locale, $section);
    $items = [];
    foreach (translation_inventory($db, $section) as [, $itemId, $title, $sources]) {
        $summary = studio_counts(translation_field_states($sources, $records[$locale][$section][$itemId] ?? [], $locale, $section, $itemId));
        $items[$itemId] = [$title, $summary];
    }
    $id = (int)($_GET['entity'] ?? array_key_first($items));
    if (!isset($items[$id])) $id = (int)array_key_first($items);
    $tabs = $list = $filters = '';
    foreach ($groups as $key => $label) {
        $tabs .= '<a href="/cpanel/settings/translations?locale=' . $locale . '&amp;group=' . $key . '"'
            . ($key === $section ? ' aria-current="page"' : '') . '>' . tr_html($label) . '</a>';
    }
    foreach (['' => 'Все материалы'] + STUDIO_FILTERS as $key => $label) {
        $filters .= '<option value="' . $key . '"' . ($key === $filter ? ' selected' : '') . '>' . tr_html($label) . '</option>';
    }
    foreach ($items as $key => [$title, $counts]) {
        $states = array_keys(array_filter(array_intersect_key($counts, STUDIO_FILTERS)));
        $status = $counts['stale'] ? 'stale' : ($counts['draft'] ? 'draft' : '');
        $list .= '<a href="' . studio_link($locale, $section, $key, $filter) . '" data-flags="' . implode(' ', $states)
            . '"' . ($key === $id ? ' aria-current="page"' : '') . '><span>' . cpanel_e($title)
            . ($status ? '<small data-flag="' . $status . '">' . tr_html(STUDIO_FILTERS[$status]) . '</small>' : '')
            . '</span><b>' . $counts['ready'] . ' / ' . $counts['total'] . '</b></a>';
    }
    $empty = '<p class="translation-empty">' . tr_html('Нет материалов.') . '</p>';
    $nav = '<aside id="studio-list" class="translation-items cpanel-field"><h3>' . tr_html('Материалы')
        . '</h3><input type="search" data-translation-search placeholder="' . tr_html('Поиск по названию')
        . '" aria-label="' . tr_html('Поиск по названию') . '"><select data-studio-filter aria-label="' . tr_html('Статус')
        . '">' . $filters . '</select><nav>' . $list . '</nav><p hidden data-no-results>' . tr_html('Нет материалов.') . '</p></aside>';
    $token = $_SESSION['translation_token'] ??= bin2hex(random_bytes(32));
    [$fields, $revision] = $items ? translation_document($db, $locale, $section, $id) : [[], ''];
    $labels = [
        'title' => 'Заголовок', 'descr' => 'Описание', 'keywords' => 'Ключевые слова',
        'contact_location' => 'Локация', 'contact_slogan_title' => 'Заголовок слогана', 'contact_slogan_text' => 'Слоган',
        'footer_title' => 'Заголовок футера', 'footer_made_before' => 'Текст до иконки', 'footer_made_after' => 'Текст после иконки',
        'footer_copyright_text' => 'Copyright', 'hero_greeting' => 'Приветствие', 'hero_intro_prefix' => 'Префикс имени',
        'hero_intro_suffix' => 'Суффикс имени', 'hero_role_line_1' => 'Роль', 'hero_role_line_2' => 'Роль',
        'intro_text' => 'Обо мне', 'about_link_text' => 'Кнопка “Обо мне”', 'scroll_hint' => 'Листайте ниже',
        'services_title' => 'Заголовок услуг', 'theme_chips_label' => 'Подпись выбора темы', 'portfolio_title' => 'Заголовок портфолио',
        'portfolio_button_text' => 'Кнопка портфолио', 'contact_title' => 'Заголовок формы', 'contact_subtitle' => 'Подзаголовок формы',
        'contact_name_label' => 'Поле имени', 'contact_email_label' => 'Поле e-mail', 'contact_message_label' => 'Поле сообщения',
        'contact_submit_text' => 'Кнопка отправки', 'label' => 'Подпись', 'suffix' => 'Суффикс', 'category' => 'Категория',
        'full_descr' => 'Полное описание', 'text' => 'Текст',
    ];
    $states = ['original' => 'Оригинал', 'empty' => 'Нет перевода', 'draft' => 'Черновик', 'published' => 'Опубликовано',
        'file' => 'Из словаря', 'stale' => 'Оригинал изменён'];
    $rows = '';
    $sourceLocale = site_source_locale($section === 'gallery' ? 'projects' : $section, $id);
    foreach ($fields as $field => $entry) {
        $state = $entry['status'];
        $source = cpanel_e($entry['source']);
        $label = $section === 'gallery' ? tr_html('Подпись') . ' · ' . cpanel_e(basename($entry['source'])) : tr_html($labels[$field]);
        $height = min(16, max(2, (int)ceil(mb_strlen($entry['source']) / 55)));
        if ($section === 'gallery' && str_starts_with($entry['source'], '/uploads/')) {
            $source = '<img src="' . $source . '" loading="lazy" alt="' . $label . '">';
        }
        $value = htmlspecialchars($entry['value'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $rows .= '<div class="translation-row" data-state="' . $state . '">'
            . '<div class="translation-label"><label for="tr-' . $field . '">' . $label . '</label>'
            . '<span class="translation-state">' . tr_html($states[$state]) . '</span>'
            . '<input type="checkbox" data-select-field aria-label="' . tr_html('Выбрать') . ': ' . $label . '"'
            . ($entry['has_draft'] || $state === 'stale' ? '' : ' disabled') . '></div>'
            . '<details open class="translation-source"><summary>' . tr_html('Оригинал') . '</summary><div lang="' . $sourceLocale . '" dir="auto">' . $source . '</div></details>'
            . '<textarea id="tr-' . $field . '" name="' . $field . '" rows="' . $height . '" lang="' . $locale . '" dir="auto"'
            . ($entry['has_draft'] ? ' data-draft' : '') . '>' . $value . '</textarea>'
            . ($state === 'stale' ? '<label class="translation-review"><input type="checkbox" data-review> ' . tr_html('Перевод проверен') . '</label>' : '') . '</div>';
    }
    $counts = studio_counts($fields);
    $editor = !$fields ? $empty : cpanel_tpl('sections/translations', [
        '{token}' => $token, '{locale-code}' => $locale, '{language-name}' => $languages[$locale],
        '{entity-id}' => $id, '{group}' => $section, '{revision}' => $revision, '{rows}' => $rows,
        '{item-title}' => cpanel_e($items[$id][0]), '{progress}' => $counts['ready'] . ' / ' . $counts['total'],
        '{original}' => $languages[$sourceLocale], '{discard}' => tr_html('Удалить черновик'),
        '{draft}' => tr_html('Сохранить черновик'), '{publish}' => tr_html('Опубликовать'),
        '{select}' => tr_html('Выбрать все'), '{preview}' => tr_html('Предпросмотр'),
        '{surfaces}' => $section === 'projects' ? '<select data-surface aria-label="' . tr_html('Предпросмотр')
            . '"><option value="detail">' . tr_html('Проект') . '</option><option value="catalog">' . tr_html('Все проекты') . '</option></select>' : '',
        '{mobile}' => tr_html('Телефон'), '{wide}' => tr_html('Компьютер'),
        '{theme-label}' => tr_html('Сменить тему'), '{close}' => tr_html('Закрыть'),
    ]);
    $original = $fields && in_array($section, ['posts', 'projects'], true) ? translation_original_form($section, $id, $token)
        : '<span>' . $languages[$sourceLocale] . '</span>';
    return '<div class="translation-workbench"><nav class="studio-tabs">' . $tabs . '</nav>'
        . '<div class="translation-toolbar"><button type="button" class="cpanel-icon-btn" data-list-toggle aria-controls="studio-list" aria-expanded="true" title="'
        . tr_html('Материалы') . '" aria-label="' . tr_html('Материалы') . '"><i class="fas fa-list"></i></button>'
        . $original . '<i class="fas fa-arrow-right"></i><label class="cpanel-field"><span>' . tr_html('Язык перевода')
        . '</span><select data-translation-locale data-group="' . $section . '" data-entity="' . $id . '">'
        . language_options($locale) . '</select></label></div>'
        . '<div class="translation-layout">' . $nav . $editor . '</div></div>';
}

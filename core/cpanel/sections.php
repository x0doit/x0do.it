<?php
/**
 * Cpanel section routing and screen composition.
 */

defined('Just') OR die('Hacking!');

if (!function_exists('cpanel_sections')) {
    function cpanel_sections($include_settings = false) {
        $sections = [
            'dashboard' => ['title' => (tr('Обзор')), 'note' => (tr('Состояние сайта, последние действия и быстрый доступ к управлению.'))],
            'blog' => ['title' => (tr('Блог')), 'note' => (tr('Публикации, категории, технологии и материалы для кейсов.'))],
            'projects' => ['title' => (tr('Проекты')), 'note' => (tr('Портфолио, карточки проектов, ссылки, галереи и стек.'))],
            'users' => ['title' => (tr('Пользователи')), 'note' => (tr('Аккаунты, роли, блокировки и административный доступ.'))],
            'messages' => ['title' => (tr('Сообщения')), 'note' => (tr('Заявки и письма из контактной формы.'))],
            'comments' => ['title' => (tr('Комментарии')), 'note' => (tr('Обратная связь под статьями и активность читателей.'))],
        ];

        if ($include_settings) {
            $sections['settings'] = [
                'title' => (tr('Настройки')),
                'note' => (tr('Название, метаданные, контакты и публичные ссылки сайта.')),
            ];
        }

        return $sections;
    }
}

if (!function_exists('cpanel_normalize_section')) {
    function cpanel_normalize_section($section, $include_settings = false) {
        $section = trim((string)$section);
        $sections = cpanel_sections($include_settings);

        return isset($sections[$section]) ? $section : 'dashboard';
    }
}

if (!function_exists('cpanel_section_path')) {
    function cpanel_section_path($section, $include_settings = false) {
        $section = cpanel_normalize_section($section, $include_settings);

        return '/cpanel' . ($section !== 'dashboard' ? '/' . $section : '');
    }
}

if (!function_exists('cpanel_settings_tab')) {
    function cpanel_settings_tab($tab) {
        $tab = trim((string)$tab);
        return in_array($tab, ['site', 'owner', 'translations', 'updates'], true) ? $tab : 'site';
    }
}

if (!function_exists('cpanel_settings_tab_path')) {
    function cpanel_settings_tab_path($tab) {
        return '/cpanel/settings/' . cpanel_settings_tab($tab);
    }
}

if (!function_exists('cpanel_stat_cards')) {
    function cpanel_stat_cards($stats) {
        $cards = cpanel_stat_card('fas fa-users', $stats['users'], (tr('Пользователи')), '/cpanel/users');
        $cards .= cpanel_stat_card('fas fa-newspaper', $stats['posts'], (tr('Статьи')), '/cpanel/blog');
        $cards .= cpanel_stat_card('fas fa-briefcase', $stats['projects'], (tr('Проекты')), '/cpanel/projects');
        $cards .= cpanel_stat_card('fas fa-envelope', $stats['messages'], (tr('Сообщения')), '/cpanel/messages');
        $cards .= cpanel_stat_card('fas fa-comments', $stats['comments'], (tr('Комментарии')), '/cpanel/comments');

        return $cards;
    }
}

if (!function_exists('cpanel_system_overview')) {
    function cpanel_system_overview($health) {
        return cpanel_tpl('system_overview', [
            '{users_online}' => intval($health['users_online']),
            '{users_offline}' => intval($health['users_offline']),
            '{users_online_percent}' => intval($health['users_online_percent']),
            '{users_offline_percent}' => intval($health['users_offline_percent']),
            '{uploads_size}' => cpanel_e($health['uploads_size']),
            '{uploads_percent}' => intval($health['uploads_percent']),
            '{disk_free}' => cpanel_e($health['disk_free']),
            '{disk_used}' => cpanel_e($health['disk_used']),
            '{disk_total}' => cpanel_e($health['disk_total']),
            '{disk_used_percent}' => intval($health['disk_used_percent']),
            '{disk_free_percent}' => intval($health['disk_free_percent']),
        ]);
    }
}

if (!function_exists('cpanel_settings_field_id')) {
    function cpanel_settings_field_id($name) {
        $safe = preg_replace('/[^a-zA-Z0-9_-]+/', '-', (string)$name);
        $safe = trim($safe, '-');
        return 'cpanel-setting-' . ($safe !== '' ? $safe : 'field');
    }
}

if (!function_exists('cpanel_settings_field')) {
    function cpanel_settings_field($name, $label, $value, $type = 'text', $hint = '') {
        $hint_html = $hint !== '' ? '<span class="cpanel-field__hint">' . cpanel_e($hint) . '</span>' : '';
        $id = cpanel_settings_field_id($name);

        return '<div class="cpanel-field">'
            . '<label for="' . cpanel_e($id) . '">' . cpanel_e($label) . '</label>'
            . '<input id="' . cpanel_e($id) . '" type="' . cpanel_e($type) . '" name="' . cpanel_e($name) . '" value="' . cpanel_e($value) . '">'
            . $hint_html
            . '</div>';
    }
}

if (!function_exists('cpanel_settings_textarea')) {
    function cpanel_settings_textarea($name, $label, $value, $rows = 3, $hint = '') {
        $hint_html = $hint !== '' ? '<span class="cpanel-field__hint">' . cpanel_e($hint) . '</span>' : '';
        $id = cpanel_settings_field_id($name);

        return '<div class="cpanel-field">'
            . '<label for="' . cpanel_e($id) . '">' . cpanel_e($label) . '</label>'
            . '<textarea id="' . cpanel_e($id) . '" name="' . cpanel_e($name) . '" rows="' . intval($rows) . '">' . cpanel_e($value) . '</textarea>'
            . $hint_html
            . '</div>';
    }
}

if (!function_exists('cpanel_settings_chip_values')) {
    function cpanel_settings_chip_values($value) {
        $items = preg_split('/[\r\n,]+/', (string)$value);
        $values = [];
        foreach ($items as $item) {
            $item = trim(strip_tags($item));
            if ($item !== '' && !in_array($item, $values, true)) {
                $values[] = $item;
            }
        }

        return $values;
    }
}

if (!function_exists('cpanel_settings_chip_field')) {
    function cpanel_settings_chip_field($name, $label, $value, $hint = '') {
        $id = cpanel_settings_field_id($name);
        $values = cpanel_settings_chip_values($value);
        $chips = '';
        foreach ($values as $chip) {
            $chips .= ('<button type="button" class="cpanel-chip" data-cpanel-chip-remove title="' . tr_html('Удалить') . '">')
                . '<span>' . cpanel_e($chip) . '</span><i class="fas fa-times"></i></button>';
        }

        $hint_html = $hint !== '' ? '<span class="cpanel-field__hint">' . cpanel_e($hint) . '</span>' : '';

        return '<div class="cpanel-field cpanel-chip-field" data-cpanel-chip-editor>'
            . '<label for="' . cpanel_e($id) . '-input">' . cpanel_e($label) . '</label>'
            . '<input type="hidden" id="' . cpanel_e($id) . '" name="' . cpanel_e($name) . '" value="' . cpanel_e(implode(', ', $values)) . '" data-cpanel-chip-value>'
            . '<div class="cpanel-chip-list" data-cpanel-chip-list data-empty-label="' . tr_html('Навыки пока не добавлены') . '">' . $chips . '</div>'
            . '<div class="cpanel-chip-control">'
            . '<input id="' . cpanel_e($id) . ('-input" type="text" data-cpanel-chip-input placeholder="' . tr_html('Новый навык') . '">')
            . ('<button type="button" class="cpanel-icon-btn" data-cpanel-chip-add title="' . tr_html('Добавить навык') . '" aria-label="' . tr_html('Добавить навык') . '"><i class="fas fa-plus"></i></button>')
            . '</div>'
            . $hint_html
            . '</div>';
    }
}

if (!function_exists('cpanel_settings_select')) {
    function cpanel_settings_select($name, $label, $value, $options, $hint = '') {
        $items = '';
        foreach ($options as $option_value => $option_label) {
            $selected = (string)$option_value === (string)$value ? ' selected' : '';
            $items .= '<option value="' . cpanel_e($option_value) . '"' . $selected . '>' . cpanel_e($option_label) . '</option>';
        }
        $hint_html = $hint !== '' ? '<span class="cpanel-field__hint">' . cpanel_e($hint) . '</span>' : '';
        $id = cpanel_settings_field_id($name);

        return '<div class="cpanel-field">'
            . '<label for="' . cpanel_e($id) . '">' . cpanel_e($label) . '</label>'
            . '<select id="' . cpanel_e($id) . '" name="' . cpanel_e($name) . '">' . $items . '</select>'
            . $hint_html
            . '</div>';
    }
}

if (!function_exists('cpanel_settings_group')) {
    function cpanel_settings_group($title, $note, $content) {
        return '<section class="cpanel-settings-group">'
            . '<div class="cpanel-settings-group__head"><h4>' . cpanel_e($title) . '</h4><p>' . cpanel_e($note) . '</p></div>'
            . '<div class="cpanel-form-grid">' . $content . '</div>'
            . '</section>';
    }
}

if (!function_exists('cpanel_settings_checkbox')) {
    function cpanel_settings_checkbox($name, $label, $checked, $hint = '') {
        $hint_html = $hint !== '' ? '<span class="cpanel-field__hint">' . cpanel_e($hint) . '</span>' : '';

        return '<label class="cpanel-checkline">'
            . '<input type="checkbox" name="' . cpanel_e($name) . '" value="1"' . ($checked ? ' checked' : '') . '>'
            . '<span>' . cpanel_e($label) . '</span>'
            . $hint_html
            . '</label>';
    }
}

if (!function_exists('cpanel_settings_media_field')) {
    function cpanel_settings_media_field($id, $label, $current, $hidden_name, $file_name, $hint = '') {
        $hint_html = $hint !== '' ? '<span class="cpanel-field__hint">' . cpanel_e($hint) . '</span>' : '';
        $hidden_id = 'cpanel-setting-' . $id . '-current';
        $file_id = 'cpanel-setting-' . $id . '-file';

        return '<div class="cpanel-field">'
            . '<label for="' . cpanel_e($file_id) . '">' . cpanel_e($label) . '</label>'
            . '<input type="hidden" id="' . cpanel_e($hidden_id) . '" name="' . cpanel_e($hidden_name) . '" value="' . cpanel_e($current) . '">'
            . '<div class="cpanel-media-upload" data-cpanel-media="single" data-cpanel-media-input="' . cpanel_e($file_id) . '" data-cpanel-media-current="' . cpanel_e($hidden_id) . '">'
            . '<div class="cpanel-media-grid" data-cpanel-media-preview></div>'
            . '<div class="cpanel-media-dropzone" data-cpanel-media-dropzone>'
            . '<input class="cpanel-media-input" type="file" id="' . cpanel_e($file_id) . '" name="' . cpanel_e($file_name) . '" accept="image/jpeg,image/png,image/gif,image/webp,image/x-icon" hidden>'
            . ('<button type="button" class="cpanel-ghost-btn" data-cpanel-media-browse><i class="fas fa-image"></i><span>' . tr_html('Выбрать файл') . '</span></button>')
            . ('<span class="cpanel-media-counter" data-cpanel-media-counter>' . tr_html('Файл не выбран') . '</span>')
            . '</div></div>'
            . $hint_html
            . '</div>';
    }
}

if (!function_exists('cpanel_settings_tabs')) {
    function cpanel_settings_tabs($active_tab) {
        $active_tab = in_array($active_tab, ['site', 'owner'], true) ? $active_tab : 'site';

        return ('<nav class="cpanel-settings-tabs" aria-label="' . tr_html('Разделы настроек') . '">')
            . '<a href="' . cpanel_settings_tab_path('site') . '" class="' . ($active_tab === 'site' ? 'active' : '') . ('"><i class="fas fa-globe"></i><span>' . tr_html('Сайт') . '</span></a>')
            . '<a href="' . cpanel_settings_tab_path('owner') . '" class="' . ($active_tab === 'owner' ? 'active' : '') . ('"><i class="fas fa-user-gear"></i><span>' . tr_html('О владельце') . '</span></a>')
            . '</nav>';
    }
}

if (!function_exists('cpanel_settings_site_form')) {
    function cpanel_settings_site_form($settings) {
        $general = '';
        $general .= cpanel_settings_field('sname', (tr('Название сайта')), $settings['sname'] ?? '', 'text', (tr('Например:') . ' ') . ($settings['sname'] ?? site_name()));
        $general .= cpanel_settings_field('url', (tr('URL сайта')), $settings['url'] ?? '', 'url', (tr('Базовый адрес сайта с http:// или https://')));
        $general .= cpanel_settings_field('theme', (tr('Тема')), $settings['theme'] ?? 'x0doit', 'text', (tr('Имя папки в design/.')));
        $general .= cpanel_settings_field('charset', (tr('Кодировка')), $settings['charset'] ?? 'utf-8', 'text');
        $general .= cpanel_settings_select('language', tr('Язык'), $settings['language'] ?? 'en', site_languages());
        $general .= cpanel_settings_select('offline', (tr('Режим сайта')), $settings['offline'] ?? 'no', [
            'no' => (tr('Онлайн')),
            'yes' => (tr('Офлайн')),
        ]);

        $meta = '';
        $meta .= cpanel_settings_field('title', 'Title', $settings['title'] ?? '', 'text', (tr('Можно использовать {sname}.')));
        $meta .= cpanel_settings_textarea('descr', 'Description', $settings['descr'] ?? '', 3, (tr('Можно использовать {sname}.')));
        $meta .= cpanel_settings_textarea('keywords', 'Keywords', $settings['keywords'] ?? '', 3, (tr('Можно использовать {sname}.')));

        $assets = '';
        $assets .= cpanel_settings_media_field('logo-image', (tr('Логотип')), $settings['logo_image'] ?? '', 'logo_image_current', 'logo_file', (tr('Если пусто, используется текстовый логотип.')));
        $assets .= cpanel_settings_media_field('favicon', 'Favicon', $settings['favicon'] ?? '', 'favicon_current', 'favicon_file', 'PNG/WEBP/GIF/JPG/ICO.');
        $assets .= cpanel_settings_media_field('apple-touch-icon', 'Apple touch icon', $settings['apple_touch_icon'] ?? '', 'apple_touch_icon_current', 'apple_touch_icon_file', (tr('Можно оставить пустым.')));
        $assets .= cpanel_settings_media_field('og-image', 'OG image', $settings['og_image'] ?? '', 'og_image_current', 'og_image_file', (tr('Картинка для превью в соцсетях.')));

        $contact = '';
        $contact .= cpanel_settings_field('contact_email', (tr('E-mail сайта')), $settings['contact_email'] ?? '', 'email', (tr('Используется в системных контактах, футере и панели управления.')));
        $contact .= cpanel_settings_field('contact_location', (tr('Локация')), $settings['contact_location'] ?? '', 'text', (tr('Пустое поле скрывает карточку локации.')));
        $contact .= cpanel_settings_field('contact_slogan_title', (tr('Заголовок слогана')), $settings['contact_slogan_title'] ?? '', 'text', (tr('Например: G8 mindset.')));
        $contact .= cpanel_settings_textarea('contact_slogan_text', (tr('Текст слогана')), $settings['contact_slogan_text'] ?? '', 2, (tr('Для акцента используйте [accent]текст[/accent]. Пустое поле скрывает слоган-карточку.')));

        $footer = '';
        $footer .= cpanel_settings_field('footer_title', (tr('Заголовок футера')), $settings['footer_title'] ?? '', 'text');
        $footer .= cpanel_settings_field('footer_made_before', (tr('Текст до иконки')), $settings['footer_made_before'] ?? '', 'text');
        $footer .= cpanel_settings_field('footer_made_icon', (tr('Иконка FontAwesome')), $settings['footer_made_icon'] ?? 'heart', 'text', (tr('Например: heart. Для скрытия укажите none.')));
        $footer .= cpanel_settings_field('footer_made_after', (tr('Текст после иконки')), $settings['footer_made_after'] ?? '', 'text');
        $footer .= cpanel_settings_field('footer_copyright_text', (tr('Copyright текст')), $settings['footer_copyright_text'] ?? '', 'text');
        $footer .= cpanel_settings_field('footer_copyright_year', (tr('Год')), $settings['footer_copyright_year'] ?? '', 'text');
        $footer .= cpanel_settings_checkbox('footer_auto_year', (tr('Автоматически использовать текущий год')), ($settings['footer_auto_year'] ?? '0') === '1');
        $footer .= cpanel_settings_checkbox('footer_show_socials', (tr('Показывать соцсети владельца в футере')), ($settings['footer_show_socials'] ?? '1') === '1');

        return '<form class="cpanel-panel cpanel-settings-form" data-cpanel-form="settings" enctype="multipart/form-data">'
            . '<input type="hidden" name="settings_scope" value="site">'
            . ('<div class="cpanel-panel__head"><div><h3>' . tr_html('Настройки сайта') . '</h3><p>' . tr_html('Бренд, SEO, системные изображения, контакты и футер.') . '</p></div>')
            . ('<button type="submit" class="cpanel-primary-btn"><i class="fas fa-save"></i><span>' . tr_html('Сохранить сайт') . '</span></button></div>')
            . '<div class="cpanel-form__body">'
            . cpanel_settings_group((tr('Основное')), (tr('Название, адрес, тема и режим работы.')), $general)
            . cpanel_settings_group('SEO', (tr('Текстовые шаблоны мета-данных. Значение {sname} подставляется автоматически.')), $meta)
            . cpanel_settings_group((tr('Изображения сайта')), (tr('Файлы хранятся в uploads/settings/1 по типам.')), $assets)
            . cpanel_settings_group((tr('Контакты сайта')), (tr('Системные контактные данные, не личный профиль владельца.')), $contact)
            . cpanel_settings_group((tr('Футер')), (tr('Тексты футера и режим вывода соцсетей.')), $footer)
            . '</div></form>';
    }
}

if (!function_exists('cpanel_settings_repeat_row_attrs')) {
    function cpanel_settings_repeat_row_attrs($type, $index, $extra_class = '') {
        $index_value = is_numeric($index) ? (string)intval($index) : (string)$index;
        $class = trim('cpanel-repeat-row ' . (string)$extra_class);
        return ' class="' . cpanel_e($class) . '" data-cpanel-repeat-row="' . cpanel_e($type) . '" data-repeat-index="' . cpanel_e($index_value) . '"';
    }
}

if (!function_exists('cpanel_settings_stat_row')) {
    function cpanel_settings_stat_row($stat, $index) {
        $i = is_numeric($index) ? (string)intval($index) : (string)$index;
        $order = is_numeric($index) ? (($index + 1) * 10) : 10;
        $active = intval($stat['is_active'] ?? 1) === 1;
        return '<div' . cpanel_settings_repeat_row_attrs('owner-stat', $index) . '>'
            . '<input type="hidden" name="stat_id[' . cpanel_e($i) . ']" value="' . intval($stat['id'] ?? 0) . '">'
            . '<div class="cpanel-repeat-row__grid">'
            . cpanel_settings_field('stat_value[' . $i . ']', (tr('Число')), intval($stat['value'] ?? 0), 'number')
            . cpanel_settings_field('stat_suffix[' . $i . ']', (tr('Суффикс')), $stat['suffix'] ?? '', 'text')
            . cpanel_settings_field('stat_label[' . $i . ']', (tr('Подпись')), $stat['label'] ?? '', 'text')
            . cpanel_settings_field('stat_sort_order[' . $i . ']', (tr('Порядок')), intval($stat['sort_order'] ?? $order), 'number')
            . '</div><div class="cpanel-repeat-row__actions">'
            . cpanel_settings_checkbox('stat_active[' . $i . ']', (tr('Показывать')), $active)
            . ('<button type="button" class="cpanel-small-btn danger" data-cpanel-repeat-remove><i class="fas fa-trash"></i><span>' . tr_html('Удалить') . '</span></button>')
            . '</div></div>';
    }
}

if (!function_exists('cpanel_settings_service_row')) {
    function cpanel_settings_service_row($service, $index) {
        $i = is_numeric($index) ? (string)intval($index) : (string)$index;
        $order = is_numeric($index) ? (($index + 1) * 10) : 10;
        $active = intval($service['is_active'] ?? 1) === 1;
        $title = trim((string)($service['title'] ?? ''));
        $summary_title = $title !== '' ? $title : (tr('Новая услуга'));
        $summary_meta = $active ? (tr('Показывается на сайте')) : (tr('Скрыта'));

        return '<details' . cpanel_settings_repeat_row_attrs('owner-service', $index, 'cpanel-service-card') . '>'
            . '<summary class="cpanel-repeat-summary">'
            . '<span class="cpanel-repeat-summary__icon"><i class="fas fa-layer-group"></i></span>'
            . '<span class="cpanel-repeat-summary__text"><strong>' . cpanel_e($summary_title) . '</strong><small>' . cpanel_e($summary_meta) . '</small></span>'
            . '<i class="fas fa-chevron-down cpanel-repeat-summary__chevron"></i>'
            . '</summary>'
            . '<div class="cpanel-repeat-row__body">'
            . '<input type="hidden" name="service_id[' . cpanel_e($i) . ']" value="' . intval($service['id'] ?? 0) . '">'
            . '<div class="cpanel-repeat-row__grid">'
            . cpanel_settings_field('service_title[' . $i . ']', (tr('Название')), $service['title'] ?? '', 'text')
            . cpanel_settings_field('service_sort_order[' . $i . ']', (tr('Порядок')), intval($service['sort_order'] ?? $order), 'number')
            . '</div>'
            . cpanel_settings_textarea('service_descr[' . $i . ']', (tr('Описание')), $service['descr'] ?? '', 3)
            . cpanel_settings_chip_field('service_tags[' . $i . ']', (tr('Навыки / теги')), $service['tags'] ?? '', (tr('Добавляйте по одному: Enter или плюс.')))
            . '<div class="cpanel-repeat-row__actions">'
            . cpanel_settings_checkbox('service_active[' . $i . ']', (tr('Показывать')), $active)
            . ('<button type="button" class="cpanel-small-btn danger" data-cpanel-repeat-remove><i class="fas fa-trash"></i><span>' . tr_html('Удалить') . '</span></button>')
            . '</div></div></details>';
    }
}

if (!function_exists('cpanel_settings_social_row')) {
    function cpanel_settings_social_row($social, $index) {
        $i = is_numeric($index) ? (string)intval($index) : (string)$index;
        $order = is_numeric($index) ? (($index + 1) * 10) : 10;
        $active = intval($social['is_active'] ?? 0) === 1;
        $key = strtolower(preg_replace('/[^a-z0-9_-]+/i', '', (string)($social['social_key'] ?? '')));
        $label = trim((string)($social['label'] ?? '')) !== '' ? (string)$social['label'] : ($key !== '' ? ucfirst($key) : (tr('Соцсеть')));
        $icon = trim((string)($social['icon'] ?? '')) !== '' ? (string)$social['icon'] : 'fas fa-link';
        $url = trim((string)($social['url'] ?? ''));
        $enabled_class = $active ? ' is-enabled' : '';
        $summary_note = $active && $url !== '' ? preg_replace('#^https?://#i', '', rtrim($url, '/')) : (tr('Не подключено'));

        return '<details' . cpanel_settings_repeat_row_attrs('owner-social', $index, 'cpanel-social-card' . $enabled_class) . ' data-cpanel-social-card data-social-key="' . cpanel_e($key) . '">'
            . '<summary class="cpanel-social-summary" data-cpanel-social-summary title="' . cpanel_e($label) . '" aria-label="' . cpanel_e($label) . '">'
            . '<span class="cpanel-social-icon"><i class="' . cpanel_e($icon) . '"></i></span>'
            . '<span class="cpanel-social-summary__text"><strong>' . cpanel_e($label) . '</strong><small>' . cpanel_e($summary_note) . '</small></span>'
            . '<span class="cpanel-social-state" data-cpanel-social-state>' . ($active ? (tr('Включено')) : '<i class="fas fa-plus"></i>') . '</span>'
            . '<i class="fas fa-chevron-down cpanel-social-chevron"></i>'
            . '</summary>'
            . '<div class="cpanel-social-body">'
            . '<input type="hidden" name="social_key[' . cpanel_e($i) . ']" value="' . cpanel_e($key) . '">'
            . '<input type="hidden" name="social_icon[' . cpanel_e($i) . ']" value="' . cpanel_e($icon) . '">'
            . '<div class="cpanel-repeat-row__grid">'
            . cpanel_settings_field('social_label[' . $i . ']', (tr('Название')), $label, 'text')
            . cpanel_settings_field('social_sort_order[' . $i . ']', (tr('Порядок')), intval($social['sort_order'] ?? $order), 'number')
            . '</div>'
            . cpanel_settings_field('social_url[' . $i . ']', (tr('Ссылка')), $url, 'url', (tr('Пустая или выключенная ссылка не выводится.')))
            . '<div class="cpanel-repeat-row__actions">'
            . cpanel_settings_checkbox('social_active[' . $i . ']', (tr('Показывать')), $active)
            . ('<button type="button" class="cpanel-small-btn danger" data-cpanel-social-disable><i class="fas fa-eye-slash"></i><span>' . tr_html('Отключить') . '</span></button>')
            . '</div></div></details>';
    }
}

if (!function_exists('cpanel_settings_socials_block')) {
    function cpanel_settings_socials_block($rows) {
        $items = '';
        $picker = '';
        $has_active = false;
        $index = 0;

        foreach ($rows as $row) {
            $active = intval($row['is_active'] ?? 0) === 1;
            $key = strtolower(preg_replace('/[^a-z0-9_-]+/i', '', (string)($row['social_key'] ?? '')));
            $label = trim((string)($row['label'] ?? '')) !== '' ? (string)$row['label'] : ($key !== '' ? ucfirst($key) : (tr('Соцсеть')));
            $icon = trim((string)($row['icon'] ?? '')) !== '' ? (string)$row['icon'] : 'fas fa-link';
            $url = trim((string)($row['url'] ?? ''));
            $search = strtolower(trim($label . ' ' . $key . ' ' . $url));

            $items .= cpanel_settings_social_row($row, $index);
            if ($active) {
                $has_active = true;
            } else {
                $picker .= '<button type="button" class="cpanel-social-picker__item" data-cpanel-social-pick data-social-key="' . cpanel_e($key) . '" data-social-search="' . cpanel_e($search) . '">'
                    . '<span class="cpanel-social-picker__icon"><i class="' . cpanel_e($icon) . '"></i></span>'
                    . '<span><strong>' . cpanel_e($label) . '</strong><small>' . cpanel_e($key !== '' ? $key : 'custom') . '</small></span>'
                    . '</button>';
            }
            $index++;
        }

        if ($items === '') {
            $items = cpanel_settings_social_row(['social_key' => 'website', 'label' => 'Website', 'url' => '', 'icon' => 'fas fa-link', 'sort_order' => 10, 'is_active' => 0], 0);
            $picker = '<button type="button" class="cpanel-social-picker__item" data-cpanel-social-pick data-social-key="website" data-social-search="website">'
                . '<span class="cpanel-social-picker__icon"><i class="fas fa-link"></i></span>'
                . '<span><strong>Website</strong><small>website</small></span>'
                . '</button>';
        }

        return '<div class="cpanel-social-manager" data-cpanel-social-manager>'
            . '<div class="cpanel-repeat" data-cpanel-repeat="owner-social">'
            . '<div class="cpanel-repeat__items" data-cpanel-repeat-items>' . $items . '</div>'
            . '<div class="cpanel-social-empty"' . ($has_active ? ' hidden' : '') . ' data-cpanel-social-empty>'
            . ('<i class="fas fa-share-nodes"></i><div><strong>' . tr_html('Активных соцсетей пока нет') . '</strong><span>' . tr_html('Нажмите «Добавить соцсеть» и выберите нужный сервис.') . '</span></div>')
            . '</div>'
            . '<div class="cpanel-social-add">'
            . ('<button type="button" class="cpanel-ghost-btn cpanel-social-add__toggle" data-cpanel-social-picker-toggle><i class="fas fa-plus"></i><span>' . tr_html('Добавить соцсеть') . '</span></button>')
            . '<div class="cpanel-social-picker" data-cpanel-social-picker hidden>'
            . ('<div class="cpanel-social-picker__head"><div><strong>' . tr_html('Выберите соцсеть') . '</strong><span>' . tr_html('После выбора блок появится выше и откроется для ввода ссылки.') . '</span></div><button type="button" class="cpanel-icon-btn" data-cpanel-social-picker-close title="' . tr_html('Закрыть') . '" aria-label="' . tr_html('Закрыть') . '"><i class="fas fa-times"></i></button></div>')
            . ('<label class="cpanel-social-picker__search"><i class="fas fa-search"></i><input type="search" data-cpanel-social-picker-search placeholder="' . tr_html('Найти соцсеть') . '"></label>')
            . '<div class="cpanel-social-picker__grid" data-cpanel-social-picker-grid>' . $picker . '</div>'
            . ('<div class="cpanel-social-picker__empty" data-cpanel-social-picker-empty hidden>' . tr_html('Все доступные соцсети уже добавлены.') . '</div>')
            . '</div></div></div></div>';
    }
}

if (!function_exists('cpanel_settings_repeater')) {
    function cpanel_settings_repeater($type, $rows, $renderer, $button_label, $empty_row) {
        $items = '';
        $index = 0;
        foreach ($rows as $row) {
            $items .= $renderer($row, $index);
            $index++;
        }

        if ($items === '') {
            $items = $renderer($empty_row, 0);
        }

        $add = '';
        if (trim((string)$button_label) !== '') {
            $add = '<button type="button" class="cpanel-ghost-btn" data-cpanel-repeat-add="' . cpanel_e($type) . '"><i class="fas fa-plus"></i><span>' . cpanel_e($button_label) . '</span></button>'
                . '<template data-cpanel-repeat-template="' . cpanel_e($type) . '">' . $renderer($empty_row, '__INDEX__') . '</template>';
        }

        return '<div class="cpanel-repeat" data-cpanel-repeat="' . cpanel_e($type) . '">'
            . '<div class="cpanel-repeat__items" data-cpanel-repeat-items>' . $items . '</div>'
            . $add
            . '</div>';
    }
}

if (!function_exists('cpanel_settings_owner_form')) {
    function cpanel_settings_owner_form($data) {
        $owner = $data['owner'];
        $profile = '';
        $profile .= cpanel_settings_field('owner_display_name', (tr('Имя владельца')), $owner['display_name'] ?? '', 'text');
        $profile .= cpanel_settings_field('owner_nickname', (tr('Ник в hero')), $owner['nickname'] ?? '', 'text', (tr('Например:') . ' ') . (($owner['nickname'] ?? '') !== '' ? $owner['nickname'] : site_short_name()) . '.');
        $profile .= cpanel_settings_field('owner_email', (tr('Публичный e-mail владельца')), $owner['email'] ?? '', 'email', (tr('Можно оставить пустым.')));
        $profile .= cpanel_settings_media_field('owner-avatar', (tr('Аватар/портрет')), $owner['avatar'] ?? '', 'owner_avatar_current', 'owner_avatar_file', (tr('Файл хранится в uploads/owner/1/avatar.')));

        $hero = '';
        $hero .= cpanel_settings_field('hero_greeting', (tr('Приветствие')), $owner['hero_greeting'] ?? '', 'text');
        $hero .= cpanel_settings_field('hero_intro_prefix', (tr('Текст перед ником')), $owner['hero_intro_prefix'] ?? '', 'text');
        $hero .= cpanel_settings_field('hero_intro_suffix', (tr('Текст после ника')), $owner['hero_intro_suffix'] ?? '', 'text');
        $hero .= cpanel_settings_field('hero_role_line_1', (tr('Профессия строка 1')), $owner['hero_role_line_1'] ?? '', 'text');
        $hero .= cpanel_settings_field('hero_role_line_2', (tr('Профессия строка 2')), $owner['hero_role_line_2'] ?? '', 'text');
        $hero .= cpanel_settings_textarea('intro_text', (tr('Описание в hero')), $owner['intro_text'] ?? '', 4);
        $hero .= cpanel_settings_field('about_link_text', (tr('Текст ссылки')), $owner['about_link_text'] ?? '', 'text');
        $hero .= cpanel_settings_field('scroll_hint', (tr('Подсказка скролла')), $owner['scroll_hint'] ?? '', 'text');
        $hero .= cpanel_settings_field('services_title', (tr('Заголовок услуг')), $owner['services_title'] ?? '', 'text');

        $homepage = '';
        $homepage .= cpanel_settings_field('theme_chips_label', (tr('Подпись выбора темы')), $owner['theme_chips_label'] ?? '', 'text');
        $homepage .= cpanel_settings_field('portfolio_title', (tr('Заголовок портфолио')), $owner['portfolio_title'] ?? '', 'text');
        $homepage .= cpanel_settings_field('portfolio_button_text', (tr('Кнопка всех проектов')), $owner['portfolio_button_text'] ?? '', 'text');
        $homepage .= cpanel_settings_field('contact_title', (tr('Заголовок формы')), $owner['contact_title'] ?? '', 'text');
        $homepage .= cpanel_settings_textarea('contact_subtitle', (tr('Подзаголовок формы')), $owner['contact_subtitle'] ?? '', 3);
        $homepage .= cpanel_settings_field('contact_name_label', (tr('Поле имени')), $owner['contact_name_label'] ?? '', 'text');
        $homepage .= cpanel_settings_field('contact_email_label', (tr('Поле e-mail')), $owner['contact_email_label'] ?? '', 'text');
        $homepage .= cpanel_settings_field('contact_message_label', (tr('Поле сообщения')), $owner['contact_message_label'] ?? '', 'text');
        $homepage .= cpanel_settings_field('contact_submit_text', (tr('Кнопка отправки')), $owner['contact_submit_text'] ?? '', 'text');

        $stats = cpanel_settings_repeater('owner-stat', $data['stats'], 'cpanel_settings_stat_row', (tr('Добавить показатель')), ['value' => 0, 'suffix' => '+', 'label' => '', 'sort_order' => 10, 'is_active' => 1]);
        $services = cpanel_settings_repeater('owner-service', $data['services'], 'cpanel_settings_service_row', (tr('Добавить услугу')), ['title' => '', 'descr' => '', 'tags' => '', 'sort_order' => 10, 'is_active' => 1]);
        $socials = cpanel_settings_socials_block($data['socials']);

        return '<form class="cpanel-panel cpanel-settings-form" data-cpanel-form="settings" enctype="multipart/form-data">'
            . '<input type="hidden" name="settings_scope" value="owner">'
            . ('<div class="cpanel-panel__head"><div><h3>' . tr_html('О владельце') . '</h3><p>' . tr_html('Hero, статистика, навыки, услуги и публичные соцсети.') . '</p></div>')
            . ('<button type="submit" class="cpanel-primary-btn"><i class="fas fa-save"></i><span>' . tr_html('Сохранить владельца') . '</span></button></div>')
            . '<div class="cpanel-form__body">'
            . cpanel_settings_group((tr('Профиль')), (tr('Основная публичная информация владельца.')), $profile)
            . cpanel_settings_group((tr('Hero и тексты')), (tr('Тексты первого экрана и заголовок услуг.')), $hero)
            . cpanel_settings_group((tr('Тексты главной')), (tr('Портфолио, контактная форма и вспомогательные подписи.')), $homepage)
            . cpanel_settings_group((tr('Статистика')), (tr('Редактируемые цифры на главной.')), $stats)
            . cpanel_settings_group((tr('Мои навыки & Услуги')), (tr('Можно добавлять, удалять, менять порядок и скрывать элементы.')), $services)
            . cpanel_settings_group((tr('Соцсети владельца')), (tr('Пустые или выключенные ссылки не показываются.')), $socials)
            . '<input type="hidden" name="stat_original_ids" value="' . cpanel_e(implode(',', array_column($data['stats'], 'id'))) . '">'
            . '<input type="hidden" name="service_original_ids" value="' . cpanel_e(implode(',', array_column($data['services'], 'id'))) . '">'
            . '</div></form>';
    }
}

if (!function_exists('cpanel_settings_screen')) {
    function cpanel_settings_screen($data) {
        $tab = cpanel_settings_tab($data['tab'] ?? 'site');
        $form = $tab === 'owner'
            ? cpanel_settings_owner_form($data)
            : cpanel_settings_site_form($data['site'] ?? site_default_settings());

        return cpanel_tpl('sections/settings', [
            '{tabs}' => '',
            '{settings_form}' => $form,
        ]);
    }
}

if (!function_exists('cpanel_render_section')) {
    function cpanel_render_section($section, $data, $current_user_id) {
        $section = cpanel_normalize_section($section, intval($current_user_id) === 1);
        $stats = $data['stats'];

        switch ($section) {
            case 'blog':
                return cpanel_tpl('sections/blog', [
                    '{rows}' => cpanel_posts_rows($data['posts_list']),
                ]);

            case 'projects':
                return cpanel_tpl('sections/projects', [
                    '{rows}' => cpanel_projects_rows($data['projects_list']),
                    '{home-token}' => cpanel_e($_SESSION['home_projects_token'] ??= bin2hex(random_bytes(32))),
                    '{home-count}' => count(site_home_project_ids($data['projects_list'])),
                    '{project-count}' => count($data['projects_list']),
                ]);

            case 'users':
                return cpanel_tpl('sections/users', [
                    '{count}' => intval($stats['users']),
                    '{rows}' => cpanel_users_rows($data['users_list'], $current_user_id),
                    '{pagination}' => cpanel_pagination('/cpanel/users', $data['users_pagination']),
                ]);

            case 'messages':
                return cpanel_tpl('sections/messages', [
                    '{count}' => intval($stats['messages']),
                    '{messages}' => cpanel_messages_cards($data['messages_list']),
                ]);

            case 'comments':
                return cpanel_tpl('sections/comments', [
                    '{count}' => intval($stats['comments']),
                    '{hidden_count}' => intval($stats['comments_hidden']),
                    '{rows}' => cpanel_comments_rows($data['comments_list']),
                    '{pagination}' => cpanel_pagination('/cpanel/comments', $data['comments_pagination']),
                ]);

            case 'settings':
                if (intval($current_user_id) !== 1) {
                    return cpanel_tpl('sections/dashboard', [
                        '{stat_cards}' => cpanel_stat_cards($stats),
                        '{system_overview}' => cpanel_system_overview($data['dashboard_health']),
                        '{recent_posts}' => cpanel_posts_feed(array_slice($data['posts_list'], 0, 5)),
                        '{recent_users}' => cpanel_users_feed(array_slice($data['users_list'], 0, 5)),
                        '{recent_comments}' => cpanel_comments_feed(array_slice($data['comments_list'], 0, 5)),
                    ]);
                }

                return cpanel_settings_screen($data['settings_data'] ?? []);

            case 'dashboard':
            default:
                return cpanel_tpl('sections/dashboard', [
                    '{stat_cards}' => cpanel_stat_cards($stats),
                    '{system_overview}' => cpanel_system_overview($data['dashboard_health']),
                    '{recent_posts}' => cpanel_posts_feed(array_slice($data['posts_list'], 0, 5)),
                    '{recent_users}' => cpanel_users_feed(array_slice($data['users_list'], 0, 5)),
                    '{recent_comments}' => cpanel_comments_feed(array_slice($data['comments_list'], 0, 5)),
                ]);
        }
    }
}

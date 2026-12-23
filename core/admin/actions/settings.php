<?php
/**
 * Site and owner settings admin actions.
 */

defined('Just') OR die('Hacking!');

if (!function_exists('admin_settings_value')) {
    function admin_settings_value($key, $limit = 500) {
        $value = (string)($_POST[$key] ?? '');
        $value = str_replace("\0", '', $value);
        $value = trim(strip_tags($value));

        return $limit > 0 ? mb_substr($value, 0, $limit, 'UTF-8') : $value;
    }
}

if (!function_exists('admin_settings_array')) {
    function admin_settings_array($key) {
        return is_array($_POST[$key] ?? null) ? $_POST[$key] : [];
    }
}

if (!function_exists('admin_settings_url')) {
    function admin_settings_url($key, $label, $required = false) {
        $url = admin_settings_value($key, 500);

        if ($url === '') {
            if ($required) {
                admin_json(['status' => 'error', 'message' => $label . (' ' . tr('обязателен.'))]);
            }
            return '';
        }

        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            admin_json(['status' => 'error', 'message' => $label . (tr(': укажите корректную ссылку.'))]);
        }

        $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
        if ($scheme !== 'http' && $scheme !== 'https') {
            admin_json(['status' => 'error', 'message' => $label . (tr(': разрешены только http:// и https://.'))]);
        }

        return $url;
    }
}

if (!function_exists('admin_upsert_site_setting')) {
    function admin_upsert_site_setting($db, $key, $value, $time) {
        $db->query("INSERT INTO `" . DBPREFIX . "_site_settings` SET
            setting_key = '" . $db->safesql($key) . "',
            setting_value = '" . $db->safesql((string)$value) . "',
            updated_at = '" . intval($time) . "'
            ON DUPLICATE KEY UPDATE
            setting_value = VALUES(setting_value),
            updated_at = VALUES(updated_at)");
    }
}

if (!function_exists('admin_setting_media_value')) {
    function admin_setting_media_value($field, $current_key, $entity, $bucket, $prefix, $old_value, array &$media) {
        $current = trim((string)($_POST[$current_key] ?? ''));
        $old_value = trim((string)$old_value);

        if (admin_media_has_upload($field)) {
            $uploaded = admin_upload_image_file($_FILES[$field], $entity, 1, $bucket, $prefix);
            if ($uploaded !== '') {
                $media['new'][] = $uploaded;
                $media['old'][] = $old_value;
                return $uploaded;
            }
        }

        if ($current === '') {
            $media['old'][] = $old_value;
            return '';
        }

        return $old_value;
    }
}

if (!function_exists('admin_save_site_settings')) {
    function admin_save_site_settings($db, $time, array &$media) {
        global $config;

        $sname = admin_settings_value('sname', 120);
        if ($sname === '') {
            admin_json(['status' => 'error', 'message' => (tr('Название сайта обязательно.'))]);
        }

        $theme = admin_settings_value('theme', 80);
        if ($theme === '' || !preg_match('/^[a-zA-Z0-9_-]+$/', $theme)) {
            admin_json(['status' => 'error', 'message' => (tr('Тема должна быть именем папки без пробелов и спецсимволов.'))]);
        }

        if (!is_file(ROOT_DIR . '/design/' . $theme . '/portfolio.tpl') || !is_file(ROOT_DIR . '/design/' . $theme . '/index.tpl')) {
            admin_json(['status' => 'error', 'message' => (tr('В design/')) . $theme . (' ' . tr('нет шаблонов сайта.'))]);
        }

        $charset = admin_settings_value('charset', 40);
        if ($charset === '' || !preg_match('/^[a-zA-Z0-9._-]+$/', $charset)) {
            $charset = 'utf-8';
        }

        $email = admin_settings_value('contact_email', 180);
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            admin_json(['status' => 'error', 'message' => (tr('Укажите корректный e-mail сайта.'))]);
        }

        $offline = admin_settings_value('offline', 5);
        $offline = in_array($offline, ['yes', 'no'], true) ? $offline : 'no';

        $made_icon = admin_settings_value('footer_made_icon', 40);
        if ($made_icon === '' || !preg_match('/^[a-z0-9-]+$/i', $made_icon)) {
            $made_icon = 'heart';
        }

        $settings = [
            'sname' => $sname,
            'title' => admin_settings_value('title', 250) ?: '{sname}',
            'descr' => admin_settings_value('descr', 600),
            'keywords' => admin_settings_value('keywords', 600),
            'url' => admin_settings_url('url', (tr('URL сайта')), true),
            'theme' => $theme,
            'charset' => $charset,
            'language' => isset(site_languages()[admin_settings_value('language', 10)]) ? admin_settings_value('language', 10) : ($config['site_settings']['language'] ?? 'en'),
            'offline' => $offline,
            'contact_email' => $email,
            'contact_location' => admin_settings_value('contact_location', 180),
            'contact_slogan_title' => admin_settings_value('contact_slogan_title', 80),
            'contact_slogan_text' => admin_settings_value('contact_slogan_text', 260),
            'footer_title' => admin_settings_value('footer_title', 180),
            'footer_made_before' => admin_settings_value('footer_made_before', 120),
            'footer_made_icon' => $made_icon,
            'footer_made_after' => admin_settings_value('footer_made_after', 180),
            'footer_copyright_text' => admin_settings_value('footer_copyright_text', 180),
            'footer_copyright_year' => admin_settings_value('footer_copyright_year', 12),
            'footer_auto_year' => isset($_POST['footer_auto_year']) ? '1' : '0',
            'footer_show_socials' => isset($_POST['footer_show_socials']) ? '1' : '0',
        ];

        $settings['logo_image'] = admin_setting_media_value('logo_file', 'logo_image_current', 'settings', 'logo', 'logo', $config['assets']['logo_image'] ?? '', $media);
        $settings['favicon'] = admin_setting_media_value('favicon_file', 'favicon_current', 'settings', 'favicon', 'favicon', $config['assets']['favicon'] ?? '', $media);
        $settings['apple_touch_icon'] = admin_setting_media_value('apple_touch_icon_file', 'apple_touch_icon_current', 'settings', 'apple', 'apple', $config['assets']['apple_touch_icon'] ?? '', $media);
        $settings['og_image'] = admin_setting_media_value('og_image_file', 'og_image_current', 'settings', 'og', 'og', $config['assets']['og_image'] ?? '', $media);

        foreach ($settings as $key => $value) {
            admin_upsert_site_setting($db, $key, $value, $time);
        }

        return (tr('Настройки сайта сохранены.'));
    }
}

if (!function_exists('admin_save_owner_settings')) {
    function admin_save_owner_settings($db, $time, array &$media) {
        $owner = site_owner_profile();
        $nickname = admin_settings_value('owner_nickname', 160);
        if ($nickname === '') {
            admin_json(['status' => 'error', 'message' => (tr('Ник владельца обязателен для hero-блока.'))]);
        }

        $email = admin_settings_value('owner_email', 180);
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            admin_json(['status' => 'error', 'message' => (tr('Укажите корректный публичный e-mail владельца.'))]);
        }

        $avatar = admin_setting_media_value('owner_avatar_file', 'owner_avatar_current', 'owner', 'avatar', 'avatar', $owner['avatar'] ?? '', $media);

        $db->query("INSERT INTO `" . DBPREFIX . "_owner_profile` SET
            id = 1,
            display_name = '" . $db->safesql(admin_settings_value('owner_display_name', 160)) . "',
            nickname = '" . $db->safesql($nickname) . "',
            email = '" . $db->safesql($email) . "',
            avatar = '" . $db->safesql($avatar) . "',
            hero_greeting = '" . $db->safesql(admin_settings_value('hero_greeting', 160)) . "',
            hero_intro_prefix = '" . $db->safesql(admin_settings_value('hero_intro_prefix', 80)) . "',
            hero_intro_suffix = '" . $db->safesql(admin_settings_value('hero_intro_suffix', 80)) . "',
            hero_role_line_1 = '" . $db->safesql(admin_settings_value('hero_role_line_1', 180)) . "',
            hero_role_line_2 = '" . $db->safesql(admin_settings_value('hero_role_line_2', 180)) . "',
            intro_text = '" . $db->safesql(admin_settings_value('intro_text', 1200)) . "',
            about_link_text = '" . $db->safesql(admin_settings_value('about_link_text', 120)) . "',
            scroll_hint = '" . $db->safesql(admin_settings_value('scroll_hint', 120)) . "',
            services_title = '" . $db->safesql(admin_settings_value('services_title', 180)) . "',
            theme_chips_label = '" . $db->safesql(admin_settings_value('theme_chips_label', 120)) . "',
            portfolio_title = '" . $db->safesql(admin_settings_value('portfolio_title', 180)) . "',
            portfolio_button_text = '" . $db->safesql(admin_settings_value('portfolio_button_text', 160)) . "',
            contact_title = '" . $db->safesql(admin_settings_value('contact_title', 180)) . "',
            contact_subtitle = '" . $db->safesql(admin_settings_value('contact_subtitle', 500)) . "',
            contact_name_label = '" . $db->safesql(admin_settings_value('contact_name_label', 120)) . "',
            contact_email_label = '" . $db->safesql(admin_settings_value('contact_email_label', 120)) . "',
            contact_message_label = '" . $db->safesql(admin_settings_value('contact_message_label', 160)) . "',
            contact_submit_text = '" . $db->safesql(admin_settings_value('contact_submit_text', 160)) . "',
            updated_at = '" . intval($time) . "'
            ON DUPLICATE KEY UPDATE
            display_name = VALUES(display_name),
            nickname = VALUES(nickname),
            email = VALUES(email),
            avatar = VALUES(avatar),
            hero_greeting = VALUES(hero_greeting),
            hero_intro_prefix = VALUES(hero_intro_prefix),
            hero_intro_suffix = VALUES(hero_intro_suffix),
            hero_role_line_1 = VALUES(hero_role_line_1),
            hero_role_line_2 = VALUES(hero_role_line_2),
            intro_text = VALUES(intro_text),
            about_link_text = VALUES(about_link_text),
            scroll_hint = VALUES(scroll_hint),
            services_title = VALUES(services_title),
            theme_chips_label = VALUES(theme_chips_label),
            portfolio_title = VALUES(portfolio_title),
            portfolio_button_text = VALUES(portfolio_button_text),
            contact_title = VALUES(contact_title),
            contact_subtitle = VALUES(contact_subtitle),
            contact_name_label = VALUES(contact_name_label),
            contact_email_label = VALUES(contact_email_label),
            contact_message_label = VALUES(contact_message_label),
            contact_submit_text = VALUES(contact_submit_text),
            updated_at = VALUES(updated_at)");

        admin_replace_owner_stats($db, $time);
        admin_replace_owner_services($db, $time);
        admin_replace_owner_socials($db, $time);

        return (tr('Информация о владельце сохранена.'));
    }
}

// The owner form is saved in a transaction. Never recycle an ID when a row
// moves: the site's translations refer to that ID, not its display position.
function admin_sync_owner_rows($db, string $type, array $rows): void {
    $table = DBPREFIX . ($type === 'stat' ? '_owner_stats' : '_owner_services');
    $current = $db->super_query("SELECT id FROM `{$table}` ORDER BY sort_order ASC, id ASC FOR UPDATE", true);
    $original = array_column($current, 'id');
    $ids = admin_settings_array($type . '_id');
    if (($_POST[$type . '_original_ids'] ?? null) !== implode(',', $original)) {
        throw new RuntimeException(tr('Обновите страницу и попробуйте снова.'));
    }
    $remaining = array_fill_keys($original, true);
    foreach ($rows as $index => $values) {
        $id = $ids[$index] ?? null;
        if ($id === '0') {
            $db->query("INSERT INTO `{$table}` SET {$values}");
        } elseif (is_string($id) && isset($remaining[$id])) {
            $db->query("UPDATE `{$table}` SET {$values} WHERE id = " . intval($id));
            unset($remaining[$id]);
        } else {
            throw new RuntimeException(tr('Обновите страницу и попробуйте снова.'));
        }
    }
    if ($remaining) {
        $db->query("DELETE FROM `{$table}` WHERE id IN (" . implode(',', array_keys($remaining)) . ")");
    }
}

if (!function_exists('admin_replace_owner_stats')) {
    function admin_replace_owner_stats($db, $time) {
        $values = admin_settings_array('stat_value');
        $suffixes = admin_settings_array('stat_suffix');
        $labels = admin_settings_array('stat_label');
        $orders = admin_settings_array('stat_sort_order');
        $active = admin_settings_array('stat_active');

        $rows = [];
        foreach ($labels as $index => $label) {
            $label = trim(strip_tags((string)$label));
            if ($label === '') {
                continue;
            }

            $is_active = isset($active[$index]) ? 1 : 0;
            $rows[$index] = "value = '" . intval($values[$index] ?? 0) . "',
                suffix = '" . $db->safesql(mb_substr(trim(strip_tags((string)($suffixes[$index] ?? ''))), 0, 12, 'UTF-8')) . "',
                label = '" . $db->safesql(mb_substr($label, 0, 180, 'UTF-8')) . "',
                sort_order = '" . intval($orders[$index] ?? (($index + 1) * 10)) . "',
                is_active = '" . $is_active . "',
                updated_at = '" . intval($time) . "'";
        }
        admin_sync_owner_rows($db, 'stat', $rows);
    }
}

if (!function_exists('admin_replace_owner_services')) {
    function admin_replace_owner_services($db, $time) {
        $titles = admin_settings_array('service_title');
        $descrs = admin_settings_array('service_descr');
        $tags = admin_settings_array('service_tags');
        $orders = admin_settings_array('service_sort_order');
        $active = admin_settings_array('service_active');

        $rows = [];
        foreach ($titles as $index => $title) {
            $title = trim(strip_tags((string)$title));
            if ($title === '') {
                continue;
            }

            $is_active = isset($active[$index]) ? 1 : 0;
            $rows[$index] = "title = '" . $db->safesql(mb_substr($title, 0, 180, 'UTF-8')) . "',
                descr = '" . $db->safesql(admin_clean_multiline($descrs[$index] ?? '', 1400)) . "',
                tags = '" . $db->safesql(admin_clean_multiline($tags[$index] ?? '', 600)) . "',
                sort_order = '" . intval($orders[$index] ?? (($index + 1) * 10)) . "',
                is_active = '" . $is_active . "',
                updated_at = '" . intval($time) . "'";
        }
        admin_sync_owner_rows($db, 'service', $rows);
    }
}

if (!function_exists('admin_replace_owner_socials')) {
    function admin_replace_owner_socials($db, $time) {
        $keys = admin_settings_array('social_key');
        $labels = admin_settings_array('social_label');
        $urls = admin_settings_array('social_url');
        $icons = admin_settings_array('social_icon');
        $orders = admin_settings_array('social_sort_order');
        $active = admin_settings_array('social_active');

        $rows = [];
        $seen = [];
        foreach ($keys as $index => $key) {
            $key = strtolower(preg_replace('/[^a-z0-9_-]+/i', '', (string)$key));
            if ($key === '' || isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;

            $url = trim(strip_tags((string)($urls[$index] ?? '')));
            if ($url !== '') {
                if (!filter_var($url, FILTER_VALIDATE_URL)) {
                    admin_json(['status' => 'error', 'message' => (tr('Некорректная ссылка соцсети:') . ' ') . $key]);
                }
                $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
                if ($scheme !== 'http' && $scheme !== 'https') {
                    admin_json(['status' => 'error', 'message' => (tr('Соцсеть') . ' ') . $key . (tr(': разрешены только http:// и https://.'))]);
                }
            }

            $rows[] = [
                'social_key' => mb_substr($key, 0, 80, 'UTF-8'),
                'label' => mb_substr(trim(strip_tags((string)($labels[$index] ?? ''))), 0, 120, 'UTF-8'),
                'url' => mb_substr($url, 0, 500, 'UTF-8'),
                'icon' => mb_substr(trim(strip_tags((string)($icons[$index] ?? ''))), 0, 120, 'UTF-8'),
                'sort_order' => intval($orders[$index] ?? (($index + 1) * 10)),
                'is_active' => isset($active[$index]) ? 1 : 0,
            ];
        }

        $db->query("DELETE FROM `" . DBPREFIX . "_owner_socials`");
        foreach ($rows as $row) {
            $db->query("INSERT INTO `" . DBPREFIX . "_owner_socials` SET
                social_key = '" . $db->safesql($row['social_key']) . "',
                label = '" . $db->safesql($row['label']) . "',
                url = '" . $db->safesql($row['url']) . "',
                icon = '" . $db->safesql($row['icon']) . "',
                sort_order = '" . intval($row['sort_order']) . "',
                is_active = '" . intval($row['is_active']) . "',
                updated_at = '" . intval($time) . "'");
        }
    }
}

if (!function_exists('admin_clean_multiline')) {
    function admin_clean_multiline($value, $limit = 1200) {
        $value = str_replace("\0", '', (string)$value);
        $value = trim(strip_tags($value));
        return mb_substr($value, 0, $limit, 'UTF-8');
    }
}

if (!function_exists('admin_save_settings')) {
    function admin_save_settings($db, $_USER, $_TIME) {
        if (intval($_USER['user_id'] ?? 0) !== 1) {
            admin_json(['status' => 'error', 'message' => (tr('Настройки доступны только владельцу первого аккаунта.'))]);
        }

        $scope = admin_settings_value('settings_scope', 20);
        $media = ['new' => [], 'old' => []];
        try {
            if (!mysqli_begin_transaction($db->db_id)) {
                throw new RuntimeException((tr('Не удалось начать сохранение настроек.')));
            }
            $message = $scope === 'owner'
                ? admin_save_owner_settings($db, $_TIME, $media)
                : admin_save_site_settings($db, $_TIME, $media);
            if (!mysqli_commit($db->db_id)) {
                throw new RuntimeException((tr('Не удалось сохранить настройки.')));
            }
        } catch (Throwable $error) {
            mysqli_rollback($db->db_id);
            foreach ($media['new'] as $file) {
                admin_delete_uploaded_media($file);
            }
            admin_json(['status' => 'error', 'message' => $error->getMessage()]);
        }
        foreach ($media['old'] as $file) {
            admin_delete_uploaded_media($file);
        }
        admin_json(['status' => 'success', 'message' => $message]);
    }
}
?>

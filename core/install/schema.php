<?php
/**
 * Shared database schema and seed layer for runtime and Launch Studio.
 */

defined('Just') OR die('Hacking!');

if (!function_exists('launch_schema_table')) {
    function launch_schema_table($name) {
        return '`' . DBPREFIX . '_' . $name . '`';
    }
}

if (!function_exists('launch_schema_create_tables')) {
    function launch_schema_create_tables($db) {
        $db->query("CREATE TABLE IF NOT EXISTS " . launch_schema_table('messages') . " (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `name` VARCHAR(255) NOT NULL,
            `email` VARCHAR(255) NOT NULL,
            `message` TEXT NOT NULL,
            `date` INT NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

        $db->query("CREATE TABLE IF NOT EXISTS " . launch_schema_table('projects') . " (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `title` VARCHAR(255) NOT NULL,
            `category` VARCHAR(50) NOT NULL,
            `descr` TEXT NOT NULL,
            `tech` VARCHAR(255) NOT NULL,
            `image` VARCHAR(255) NOT NULL,
            `link` VARCHAR(255) NOT NULL,
            `full_descr` TEXT DEFAULT NULL,
            `gallery` TEXT DEFAULT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

        $db->query("CREATE TABLE IF NOT EXISTS " . launch_schema_table('accounts') . " (
            `user_id` INT AUTO_INCREMENT PRIMARY KEY,
            `email` VARCHAR(255) NOT NULL UNIQUE,
            `password` VARCHAR(255) NOT NULL,
            `name` VARCHAR(255) NOT NULL,
            `lastname` VARCHAR(255) NOT NULL,
            `alias` VARCHAR(255) NOT NULL UNIQUE,
            `photo` VARCHAR(255) DEFAULT '',
            `hid` VARCHAR(255) DEFAULT '',
            `online` INT DEFAULT 0,
            `banned` TINYINT DEFAULT 0,
            `reg_date` INT DEFAULT 0,
            `groups` INT DEFAULT 1,
            `ip` VARCHAR(50) DEFAULT ''
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

        $db->query("CREATE TABLE IF NOT EXISTS " . launch_schema_table('posts') . " (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `title` VARCHAR(255) NOT NULL,
            `text` TEXT NOT NULL,
            `date` INT NOT NULL,
            `author_id` INT NOT NULL,
            `image` VARCHAR(255) DEFAULT '',
            `category` VARCHAR(50) DEFAULT '',
            `tech` VARCHAR(255) DEFAULT ''
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

        $db->query("CREATE TABLE IF NOT EXISTS " . launch_schema_table('comments') . " (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `post_id` INT NOT NULL,
            `parent_id` INT DEFAULT 0,
            `text` TEXT NOT NULL,
            `date` INT NOT NULL,
            `edited_at` INT DEFAULT 0,
            `deleted_at` INT DEFAULT 0,
            `deleted_by` INT DEFAULT 0,
            `user_id` INT NOT NULL,
            INDEX `idx_post_parent` (`post_id`, `parent_id`),
            INDEX `idx_user_date` (`user_id`, `date`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

        $db->query("CREATE TABLE IF NOT EXISTS " . launch_schema_table('site_settings') . " (
            `setting_key` VARCHAR(80) NOT NULL PRIMARY KEY,
            `setting_value` TEXT DEFAULT NULL,
            `updated_at` INT DEFAULT 0
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

        $db->query("CREATE TABLE IF NOT EXISTS " . launch_schema_table('owner_profile') . " (
            `id` TINYINT NOT NULL PRIMARY KEY DEFAULT 1,
            `display_name` VARCHAR(160) NOT NULL DEFAULT '',
            `nickname` VARCHAR(160) NOT NULL DEFAULT '',
            `email` VARCHAR(180) NOT NULL DEFAULT '',
            `avatar` VARCHAR(255) NOT NULL DEFAULT '',
            `hero_greeting` VARCHAR(160) NOT NULL DEFAULT '',
            `hero_intro_prefix` VARCHAR(80) NOT NULL DEFAULT '',
            `hero_intro_suffix` VARCHAR(80) NOT NULL DEFAULT '',
            `hero_role_line_1` VARCHAR(180) NOT NULL DEFAULT '',
            `hero_role_line_2` VARCHAR(180) NOT NULL DEFAULT '',
            `intro_text` TEXT DEFAULT NULL,
            `about_link_text` VARCHAR(120) NOT NULL DEFAULT '',
            `scroll_hint` VARCHAR(120) NOT NULL DEFAULT '',
            `services_title` VARCHAR(180) NOT NULL DEFAULT '',
            `theme_chips_label` VARCHAR(120) NOT NULL DEFAULT '',
            `portfolio_title` VARCHAR(180) NOT NULL DEFAULT '',
            `portfolio_button_text` VARCHAR(160) NOT NULL DEFAULT '',
            `contact_title` VARCHAR(180) NOT NULL DEFAULT '',
            `contact_subtitle` TEXT DEFAULT NULL,
            `contact_name_label` VARCHAR(120) NOT NULL DEFAULT '',
            `contact_email_label` VARCHAR(120) NOT NULL DEFAULT '',
            `contact_message_label` VARCHAR(160) NOT NULL DEFAULT '',
            `contact_submit_text` VARCHAR(160) NOT NULL DEFAULT '',
            `updated_at` INT DEFAULT 0
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

        $db->query("CREATE TABLE IF NOT EXISTS " . launch_schema_table('owner_stats') . " (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `value` INT NOT NULL DEFAULT 0,
            `suffix` VARCHAR(12) NOT NULL DEFAULT '',
            `label` VARCHAR(180) NOT NULL DEFAULT '',
            `sort_order` INT NOT NULL DEFAULT 0,
            `is_active` TINYINT NOT NULL DEFAULT 1,
            `updated_at` INT DEFAULT 0
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

        $db->query("CREATE TABLE IF NOT EXISTS " . launch_schema_table('owner_services') . " (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `title` VARCHAR(180) NOT NULL DEFAULT '',
            `descr` TEXT DEFAULT NULL,
            `tags` TEXT DEFAULT NULL,
            `sort_order` INT NOT NULL DEFAULT 0,
            `is_active` TINYINT NOT NULL DEFAULT 1,
            `updated_at` INT DEFAULT 0
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

        $db->query("CREATE TABLE IF NOT EXISTS " . launch_schema_table('owner_socials') . " (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `social_key` VARCHAR(80) NOT NULL DEFAULT '',
            `label` VARCHAR(120) NOT NULL DEFAULT '',
            `url` VARCHAR(500) NOT NULL DEFAULT '',
            `icon` VARCHAR(120) NOT NULL DEFAULT '',
            `sort_order` INT NOT NULL DEFAULT 0,
            `is_active` TINYINT NOT NULL DEFAULT 1,
            `updated_at` INT DEFAULT 0,
            UNIQUE KEY `uniq_social_key` (`social_key`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    }
}

if (!function_exists('launch_schema_save_site_settings')) {
    function launch_schema_save_site_settings($db, array $settings, $time) {
        foreach ($settings as $key => $value) {
            $db->query("INSERT INTO " . launch_schema_table('site_settings') . " SET
                setting_key = '" . $db->safesql($key) . "',
                setting_value = '" . $db->safesql((string)$value) . "',
                updated_at = '" . intval($time) . "'
                ON DUPLICATE KEY UPDATE
                setting_value = VALUES(setting_value),
                updated_at = VALUES(updated_at)");
        }
    }
}

if (!function_exists('launch_schema_save_owner_profile')) {
    function launch_schema_save_owner_profile($db, array $profile, $time) {
        $defaults = site_default_owner_profile();
        $profile = array_merge($defaults, $profile);
        $fields = [
            'display_name', 'nickname', 'email', 'avatar', 'hero_greeting',
            'hero_intro_prefix', 'hero_intro_suffix', 'hero_role_line_1',
            'hero_role_line_2', 'intro_text', 'about_link_text', 'scroll_hint',
            'services_title', 'theme_chips_label', 'portfolio_title',
            'portfolio_button_text', 'contact_title', 'contact_subtitle',
            'contact_name_label', 'contact_email_label', 'contact_message_label',
            'contact_submit_text',
        ];

        $set = ["id = 1"];
        foreach ($fields as $field) {
            $set[] = "`{$field}` = '" . $db->safesql((string)($profile[$field] ?? '')) . "'";
        }
        $set[] = "updated_at = '" . intval($time) . "'";

        $update = [];
        foreach ($fields as $field) {
            $update[] = "`{$field}` = VALUES(`{$field}`)";
        }
        $update[] = "updated_at = VALUES(updated_at)";

        $db->query("INSERT INTO " . launch_schema_table('owner_profile') . " SET " . implode(",\n", $set)
            . " ON DUPLICATE KEY UPDATE " . implode(",\n", $update));
    }
}

if (!function_exists('launch_schema_replace_owner_stats')) {
    function launch_schema_replace_owner_stats($db, array $stats, $time) {
        $db->query("DELETE FROM " . launch_schema_table('owner_stats'));
        foreach ($stats as $index => $stat) {
            $label = launch_clean($stat['label'] ?? '', 180);
            if ($label === '') {
                continue;
            }

            $db->query("INSERT INTO " . launch_schema_table('owner_stats') . " SET
                value = '" . intval($stat['value'] ?? 0) . "',
                suffix = '" . $db->safesql(launch_clean($stat['suffix'] ?? '', 12)) . "',
                label = '" . $db->safesql($label) . "',
                sort_order = '" . intval(($stat['sort_order'] ?? (($index + 1) * 10))) . "',
                is_active = '" . intval($stat['is_active'] ?? 1) . "',
                updated_at = '" . intval($time) . "'");
        }
    }
}

if (!function_exists('launch_schema_replace_owner_services')) {
    function launch_schema_replace_owner_services($db, array $services, $time) {
        $db->query("DELETE FROM " . launch_schema_table('owner_services'));
        foreach ($services as $index => $service) {
            $title = launch_clean($service['title'] ?? '', 180);
            if ($title === '') {
                continue;
            }

            $db->query("INSERT INTO " . launch_schema_table('owner_services') . " SET
                title = '" . $db->safesql($title) . "',
                descr = '" . $db->safesql(launch_clean_multiline($service['descr'] ?? '', 1800)) . "',
                tags = '" . $db->safesql(launch_clean($service['tags'] ?? '', 500)) . "',
                sort_order = '" . intval(($service['sort_order'] ?? (($index + 1) * 10))) . "',
                is_active = '" . intval($service['is_active'] ?? 1) . "',
                updated_at = '" . intval($time) . "'");
        }
    }
}

if (!function_exists('launch_schema_replace_owner_socials')) {
    function launch_schema_replace_owner_socials($db, array $socials, $time) {
        $db->query("DELETE FROM " . launch_schema_table('owner_socials'));
        $definitions = site_social_definitions();
        $order = 10;

        foreach ($definitions as $key => $definition) {
            $url = launch_normalize_url($socials[$key] ?? '');
            $db->query("INSERT INTO " . launch_schema_table('owner_socials') . " SET
                social_key = '" . $db->safesql($key) . "',
                label = '" . $db->safesql($definition['label']) . "',
                url = '" . $db->safesql($url) . "',
                icon = '" . $db->safesql($definition['icon']) . "',
                sort_order = '" . intval($order) . "',
                is_active = '" . ($url !== '' ? 1 : 0) . "',
                updated_at = '" . intval($time) . "'");
            $order += 10;
        }
    }
}

if (!function_exists('launch_validate_owner_credentials')) {
    function launch_validate_owner_credentials(array $admin) {
        $email = trim((string)($admin['email'] ?? ''));
        $password = (string)($admin['password'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new LaunchFieldError('admin_email', (tr('Укажите корректный e-mail владельца.')));
        }
        if (strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")) {
            throw new LaunchFieldError('admin_password', (tr('Пароль должен занимать от 8 до 72 байт.')));
        }
    }
}

if (!function_exists('launch_schema_create_admin')) {
    function launch_schema_create_admin($db, array $admin, $time) {
        $email = $admin['email'];
        $password = $admin['password'];
        $alias = $admin['alias'];
        $hid = bin2hex(random_bytes(32));
        $db->query("INSERT INTO " . launch_schema_table('accounts') . " SET
            user_id = 1,
            email = '" . $db->safesql($email) . "',
            password = '" . $db->safesql(password_hash($password, PASSWORD_DEFAULT)) . "',
            name = '" . $db->safesql(launch_clean($admin['name'] ?? 'Admin', 120)) . "',
            lastname = '" . $db->safesql(launch_clean($admin['lastname'] ?? '', 120)) . "',
            alias = '" . $db->safesql($alias) . "',
            photo = '',
            hid = '" . $db->safesql($hid) . "',
            online = '" . intval($time) . "',
            banned = 0,
            reg_date = '" . intval($time) . "',
            `groups` = 7,
            ip = '" . $db->safesql($_SERVER['REMOTE_ADDR'] ?? '') . "'");

        return intval($db->insert_id());
    }
}

function launch_schema_drop_install_tables($db) {
    $tables = ['messages', 'projects', 'accounts', 'posts', 'comments', 'site_settings', 'owner_profile', 'owner_stats', 'owner_services', 'owner_socials'];
    $db->query('DROP TABLE IF EXISTS ' . implode(', ', array_map('launch_schema_table', $tables)));
}

if (!function_exists('launch_schema_create_project')) {
    function launch_schema_create_project($db, array $project) {
        $title = launch_clean($project['title'] ?? '', 255);
        if ($title === '') {
            return 0;
        }

        $db->query("INSERT INTO " . launch_schema_table('projects') . " SET
            title = '" . $db->safesql($title) . "',
            category = '" . $db->safesql(launch_clean($project['category'] ?? 'Web App', 50)) . "',
            descr = '" . $db->safesql(launch_clean_multiline($project['descr'] ?? '', 1000)) . "',
            tech = '" . $db->safesql(launch_clean($project['tech'] ?? '', 255)) . "',
            image = '" . $db->safesql((string)($project['image'] ?? '')) . "',
            link = '" . $db->safesql(mb_substr(launch_normalize_url($project['link'] ?? ''), 0, 255)) . "',
            full_descr = '" . $db->safesql(launch_clean_multiline($project['full_descr'] ?? ($project['descr'] ?? ''), 4000)) . "',
            gallery = '" . $db->safesql((string)($project['gallery'] ?? '')) . "'");

        return intval($db->insert_id());
    }
}

if (!function_exists('launch_schema_create_post')) {
    function launch_schema_create_post($db, array $post, $author_id, $time) {
        $title = launch_clean($post['title'] ?? '', 255);
        $text = launch_clean_multiline($post['text'] ?? '', 6000);
        if ($title === '' || $text === '') {
            return 0;
        }

        $db->query("INSERT INTO " . launch_schema_table('posts') . " SET
            title = '" . $db->safesql($title) . "',
            text = '" . $db->safesql($text) . "',
            date = '" . intval($time) . "',
            author_id = '" . intval($author_id) . "',
            image = '" . $db->safesql((string)($post['image'] ?? '')) . "',
            category = '" . $db->safesql(launch_clean($post['category'] ?? (tr('Дизайн')), 50)) . "',
            tech = '" . $db->safesql(launch_clean($post['tech'] ?? '', 255)) . "'");

        return intval($db->insert_id());
    }
}

?>

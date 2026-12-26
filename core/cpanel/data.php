<?php
/**
 * Cpanel data providers.
 */

defined('Just') OR die('Hacking!');

if (!function_exists('cpanel_load_data')) {
    function cpanel_load_data($db, $options = []) {
        $section = trim((string)($options['section'] ?? 'dashboard'));
        $page = cpanel_page_number($options['page'] ?? 1);
        $users_per_page = 8;
        $comments_per_page = 10;

        $stats = [
            'users' => intval($db->super_query("SELECT COUNT(*) as total FROM `" . DBPREFIX . "_accounts`")['total']),
            'posts' => intval($db->super_query("SELECT COUNT(*) as total FROM `" . DBPREFIX . "_posts`")['total']),
            'projects' => intval($db->super_query("SELECT COUNT(*) as total FROM `" . DBPREFIX . "_projects`")['total']),
            'messages' => intval($db->super_query("SELECT COUNT(*) as total FROM `" . DBPREFIX . "_messages`")['total']),
            'comments' => intval($db->super_query("SELECT COUNT(*) as total FROM `" . DBPREFIX . "_comments`")['total']),
            'comments_hidden' => intval($db->super_query("SELECT COUNT(*) as total FROM `" . DBPREFIX . "_comments` WHERE deleted_at > 0")['total']),
        ];

        $online_threshold = time() - 300;
        $users_online = intval($db->super_query("SELECT COUNT(*) as total FROM `" . DBPREFIX . "_accounts` WHERE banned != 1 AND online >= " . intval($online_threshold))['total']);
        $users_offline = max(0, $stats['users'] - $users_online);
        $disk_total = (int)@disk_total_space(ROOT_DIR);
        $disk_free = (int)@disk_free_space(ROOT_DIR);
        $disk_used = max(0, $disk_total - $disk_free);
        $uploads_size = cpanel_dir_size(ROOT_DIR . '/uploads');

        $dashboard_health = [
            'users_online' => $users_online,
            'users_offline' => $users_offline,
            'users_online_percent' => cpanel_percent($users_online, $stats['users']),
            'users_offline_percent' => cpanel_percent($users_offline, $stats['users']),
            'uploads_size' => cpanel_format_bytes($uploads_size),
            'uploads_percent' => cpanel_percent($uploads_size, $disk_total),
            'disk_free' => cpanel_format_bytes($disk_free),
            'disk_used' => cpanel_format_bytes($disk_used),
            'disk_total' => cpanel_format_bytes($disk_total),
            'disk_used_percent' => cpanel_percent($disk_used, $disk_total),
            'disk_free_percent' => cpanel_percent($disk_free, $disk_total),
        ];

        $posts_list = cpanel_list($db->super_query("SELECT id, title, category, date FROM `" . DBPREFIX . "_posts` ORDER BY date DESC", true));
        $projects_list = cpanel_list($db->super_query("SELECT id, title, category, tech FROM `" . DBPREFIX . "_projects` ORDER BY id ASC", true));
        $messages_list = cpanel_list($db->super_query("SELECT id, name, email, message, date FROM `" . DBPREFIX . "_messages` ORDER BY date DESC", true));

        $users_page = cpanel_pagination_meta(
            $stats['users'],
            $section === 'users' ? $page : 1,
            $section === 'users' ? $users_per_page : 5
        );
        $comments_page = cpanel_pagination_meta(
            $stats['comments'],
            $section === 'comments' ? $page : 1,
            $section === 'comments' ? $comments_per_page : 5
        );
        $users_list = cpanel_accounts_page($db, $users_page['per_page'], $users_page['offset']);
        $comments_list = cpanel_comments_page($db, $comments_page['per_page'], $comments_page['offset']);

        return [
            'stats' => $stats,
            'dashboard_health' => $dashboard_health,
            'posts_list' => $posts_list,
            'projects_list' => $projects_list,
            'users_list' => $users_list,
            'users_pagination' => $users_page,
            'messages_list' => $messages_list,
            'comments_list' => $comments_list,
            'comments_pagination' => $comments_page,
            'posts_json' => cpanel_posts_json($db),
            'projects_json' => cpanel_projects_json($db),
            'settings_data' => $section === 'settings' ? cpanel_settings_data($db, $options) : [],
        ];
    }
}

if (!function_exists('cpanel_settings_data')) {
    function cpanel_settings_data($db, $options = []) {
        $settings = site_default_settings();
        foreach (cpanel_list($db->super_query("SELECT setting_key, setting_value FROM `" . DBPREFIX . "_site_settings`", true)) as $row) {
            $settings[(string)$row['setting_key']] = (string)$row['setting_value'];
        }

        $owner = site_default_owner_profile();
        $owner_row = $db->super_query("SELECT * FROM `" . DBPREFIX . "_owner_profile` WHERE id = 1");
        if ($owner_row) {
            foreach ($owner as $key => $value) {
                if (array_key_exists($key, $owner_row)) {
                    $owner[$key] = (string)$owner_row[$key];
                }
            }
        }

        $stats = cpanel_list($db->super_query("SELECT * FROM `" . DBPREFIX . "_owner_stats` ORDER BY sort_order ASC, id ASC", true));
        $services = cpanel_list($db->super_query("SELECT * FROM `" . DBPREFIX . "_owner_services` ORDER BY sort_order ASC, id ASC", true));

        $social_definitions = site_social_definitions();
        $stored_socials = cpanel_list($db->super_query("SELECT * FROM `" . DBPREFIX . "_owner_socials` ORDER BY sort_order ASC, id ASC", true));
        $stored_by_key = [];
        $custom_socials = [];
        foreach ($stored_socials as $row) {
            $key = (string)($row['social_key'] ?? '');
            if ($key === '') {
                continue;
            }

            if (isset($social_definitions[$key])) {
                $stored_by_key[$key] = $row;
            } else {
                $custom_socials[] = $row;
            }
        }

        $socials = [];
        $order = 10;
        foreach ($social_definitions as $key => $definition) {
            $row = $stored_by_key[$key] ?? [];
            $socials[] = [
                'id' => intval($row['id'] ?? 0),
                'social_key' => $key,
                'label' => trim((string)($row['label'] ?? '')) !== '' ? (string)$row['label'] : $definition['label'],
                'url' => (string)($row['url'] ?? ''),
                'icon' => trim((string)($row['icon'] ?? '')) !== '' ? (string)$row['icon'] : $definition['icon'],
                'sort_order' => intval($row['sort_order'] ?? $order),
                'is_active' => intval($row['is_active'] ?? 0),
            ];
            $order += 10;
        }
        foreach ($custom_socials as $row) {
            $socials[] = $row;
        }

        $tab = function_exists('cpanel_settings_tab')
            ? cpanel_settings_tab($options['tab'] ?? ($_GET['tab'] ?? 'site'))
            : (in_array(trim((string)($options['tab'] ?? ($_GET['tab'] ?? 'site'))), ['site', 'owner'], true) ? trim((string)($options['tab'] ?? ($_GET['tab'] ?? 'site'))) : 'site');

        return [
            'tab' => $tab,
            'site' => $settings,
            'owner' => $owner,
            'stats' => $stats,
            'services' => $services,
            'socials' => $socials,
        ];
    }
}

if (!function_exists('cpanel_accounts_page')) {
    function cpanel_accounts_page($db, $limit, $offset = 0) {
        $limit = max(1, intval($limit));
        $offset = max(0, intval($offset));

        return cpanel_list($db->super_query("SELECT user_id, email, name, lastname, alias, `groups`, banned, reg_date FROM `" . DBPREFIX . "_accounts` ORDER BY reg_date DESC LIMIT " . $offset . ", " . $limit, true));
    }
}

if (!function_exists('cpanel_comments_page')) {
    function cpanel_comments_page($db, $limit, $offset = 0) {
        $limit = max(1, intval($limit));
        $offset = max(0, intval($offset));

        return cpanel_list($db->super_query("SELECT c.id, c.post_id, c.parent_id, c.text, c.date, c.edited_at, c.deleted_at, c.deleted_by, a.name, a.lastname, a.alias, p.title
            FROM `" . DBPREFIX . "_comments` c
            LEFT JOIN `" . DBPREFIX . "_accounts` a ON c.user_id = a.user_id
            LEFT JOIN `" . DBPREFIX . "_posts` p ON c.post_id = p.id
            ORDER BY c.deleted_at ASC, c.date DESC
            LIMIT " . $offset . ", " . $limit, true));
    }
}

if (!function_exists('cpanel_posts_json')) {
    function cpanel_posts_json($db) {
        $posts_json = [];
        $posts_full = cpanel_list($db->super_query("SELECT * FROM `" . DBPREFIX . "_posts`", true));
        foreach ($posts_full as $post) {
            $posts_json[intval($post['id'])] = [
                'id' => intval($post['id']),
                'title' => $post['title'],
                'category' => $post['category'],
                'tech' => $post['tech'],
                'image' => $post['image'],
                'text' => $post['text'],
            ];
        }

        return $posts_json;
    }
}

if (!function_exists('cpanel_projects_json')) {
    function cpanel_projects_json($db) {
        $projects_json = [];
        $projects_full = cpanel_list($db->super_query("SELECT * FROM `" . DBPREFIX . "_projects`", true));
        foreach ($projects_full as $project) {
            // The editor writes plain input values back through textFilter().
            foreach (['title', 'category', 'descr', 'full_descr', 'tech', 'link'] as $key) {
                $project[$key] = htmlspecialchars_decode((string)($project[$key] ?? ''), ENT_QUOTES);
            }
            $projects_json[intval($project['id'])] = [
                'id' => intval($project['id']),
                'title' => $project['title'],
                'category' => $project['category'],
                'descr' => $project['descr'],
                'full_descr' => $project['full_descr'] ?? '',
                'tech' => $project['tech'],
                'image' => $project['image'],
                'link' => $project['link'],
                'gallery' => $project['gallery'] ?? '',
            ];
        }

        return $projects_json;
    }
}

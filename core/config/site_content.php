<?php
/**
 * Author: github x0doit
 *
 * Runtime site/owner content helpers. Config.php remains the bootstrap
 * fallback, editable content is loaded from the database.
 */

defined('Just') OR die('Hacking!');

// Both the public front controller and Launch Studio pass here after the
// update gate and before their first site query.
if (isset($GLOBALS['update_probe']) || is_file(ROOT_DIR . '/core/config/update-state/database.json')) {
    require_once ROOT_DIR . '/core/install/migration_runtime.php';
    migration_boot(update_state_dir() . '/database.json');
}

if (!function_exists('site_default_settings')) {
    function site_default_settings() {
        global $config;

        return [
            'sname' => (string)($config['sname'] ?? 'x0doit.dev'),
            'title' => site_config_text_pattern('title') ?: '{sname}',
            'descr' => site_config_text_pattern('descr'),
            'keywords' => site_config_text_pattern('keywords'),
            'url' => (string)($config['url'] ?? 'http://zeportfolio.local/'),
            'theme' => (string)($config['theme'] ?? 'x0doit'),
            'charset' => (string)($config['charset'] ?? 'utf-8'),
            'language' => 'en',
            'offline' => (string)($config['offline'] ?? 'no'),
            'contact_email' => (string)($config['contacts']['email'] ?? ''),
            'contact_location' => (string)($config['contacts']['location'] ?? ''),
            'contact_slogan_title' => 'G8 mindset',
            'contact_slogan_text' => "Let's build something [accent]G8[/accent] enough to change the world.",
            'logo_image' => '',
            'favicon' => '',
            'apple_touch_icon' => '',
            'og_image' => '',
            'footer_title' => (tr('Спасибо за визит!')),
            'footer_made_before' => (tr('Реализовано с')),
            'footer_made_icon' => 'heart',
            'footer_made_after' => (tr('по спецификации MD3')),
            'footer_copyright_text' => (tr('Все права защищены.')),
            'footer_copyright_year' => '2026',
            'footer_auto_year' => '0',
            'footer_show_socials' => '1',
        ];
    }
}

if (!function_exists('site_default_owner_profile')) {
    function site_default_owner_profile() {
        return [
            'display_name' => 'x0doit',
            'nickname' => site_developer_name(),
            'email' => site_contact_email(),
            'avatar' => '',
            'hero_greeting' => (tr('Привет,')),
            'hero_intro_prefix' => (tr('Я')),
            'hero_intro_suffix' => ',',
            'hero_role_line_1' => 'Fullstack Dev',
            'hero_role_line_2' => '& Web Designer',
            'intro_text' => (tr('Я проектирую и разрабатываю интерактивные веб-экосистемы, в которых код и дизайн дополняют друг друга. Базируясь на концептах Google Material Design 3 и Material You, я создаю интуитивно понятные интерфейсы и оптимизированную серверную архитектуру на PHP/Node.js.')),
            'about_link_text' => (tr('Обо мне')),
            'scroll_hint' => (tr('Листайте ниже')),
            'services_title' => (tr('Мои навыки & Услуги')),
            'theme_chips_label' => (tr('Акцент темы:')),
            'portfolio_title' => (tr('Моё портфолио')),
            'portfolio_button_text' => (tr('Смотреть все проекты')),
            'contact_title' => (tr('Обсудить проект')),
            'contact_subtitle' => (tr('Заполните форму ниже, чтобы запустить процесс проектирования вашей идеи')),
            'contact_name_label' => (tr('Ваше имя')),
            'contact_email_label' => (tr('Электронная почта')),
            'contact_message_label' => (tr('Детали вашей идеи...')),
            'contact_submit_text' => (tr('Отправить сообщение')),
        ];
    }
}

if (!function_exists('site_default_owner_stats')) {
    function site_default_owner_stats() {
        return [
            ['value' => 6, 'suffix' => '+', 'label' => (tr('Лет коммерческого опыта')), 'sort_order' => 10, 'is_active' => 1],
            ['value' => 32, 'suffix' => '+', 'label' => (tr('Реализованных проектов')), 'sort_order' => 20, 'is_active' => 1],
            ['value' => 98, 'suffix' => '%', 'label' => (tr('Позитивных отзывов')), 'sort_order' => 30, 'is_active' => 1],
        ];
    }
}

if (!function_exists('site_default_owner_services')) {
    function site_default_owner_services() {
        return [
            [
                'title' => 'Design UX/UI',
                'descr' => (tr('Я создаю адаптивные интерфейсы с акцентом на удобство пользователя. От проектирования вайрфреймов в Figma до построения гибких дизайн-систем с интерактивными Material-компонентами и плавными микро-анимациями.')),
                'tags' => 'Figma, Material Design 3, Design Systems, UI Prototyping',
                'sort_order' => 10,
                'is_active' => 1,
            ],
            [
                'title' => 'Frontend Development',
                'descr' => (tr('Интеграция интерактивного фронтенда с использованием современных стандартов: семантический HTML5, сложные CSS Grid/Flexbox макеты, чистый JS (ES6+), а также реактивные фреймворки (Next.js, Vite). Особое внимание уделяю скорости загрузки и оптимизации рендеринга.')),
                'tags' => 'JavaScript (ES6+), TypeScript, CSS Custom Properties, Next.js / React',
                'sort_order' => 20,
                'is_active' => 1,
            ],
            [
                'title' => 'Backend & API Architecture',
                'descr' => (tr('Разработка серверной части с использованием ООП, MVC и современных паттернов. Проектирование RESTful API, интеграция с реляционными (MySQL, PostgreSQL) и нереляционными БД, кэширование через Redis и контейнеризация в Docker.')),
                'tags' => 'PHP (OOP, MVC), Node.js / Express, MySQL / Redis, REST API & WebSockets',
                'sort_order' => 30,
                'is_active' => 1,
            ],
        ];
    }
}

if (!function_exists('site_public_image_url')) {
    function site_public_image_url($value, $fallback = '') {
        $value = trim((string)$value);
        if ($value === '') {
            return $fallback;
        }

        if (preg_match('#^https?://#i', $value)) {
            return $value;
        }

        if (strpos($value, '/uploads/') === 0 && is_file(ROOT_DIR . $value)) {
            return $value;
        }

        return $fallback;
    }
}

if (!function_exists('site_runtime_setting')) {
    function site_runtime_setting($key, $default = '') {
        global $config;

        $settings = is_array($config['site_settings'] ?? null) ? $config['site_settings'] : [];
        return array_key_exists($key, $settings) ? (string)$settings[$key] : (string)$default;
    }
}

function site_home_project_ids(array $projects): array {
    $saved = json_decode(site_runtime_setting('home_project_ids'));
    if (is_array($saved) && array_is_list($saved)) {
        $ids = array_filter($saved, static fn($id) => is_int($id) && $id > 0);
        return array_values(array_intersect(array_map('intval', array_column($projects, 'id')), $ids));
    }

    // Preserve the previous automatic selection until an administrator saves one.
    usort($projects, static fn($a, $b) => intval($b['id']) <=> intval($a['id']));
    $categories = [];
    foreach ($projects as $project) {
        $categories[(string)$project['category']] ??= intval($project['id']);
    }
    return array_values($categories);
}

if (!function_exists('site_hydrate_runtime_config')) {
    function site_hydrate_runtime_config($db) {
        global $config;

        $settings = site_default_settings();
        $rows = $db->super_query("SHOW TABLES LIKE '" . DBPREFIX . "_site_settings'");
        if ($rows) {
            foreach ($db->super_query("SELECT setting_key, setting_value FROM `" . DBPREFIX . "_site_settings`", true) as $row) {
                $settings[(string)$row['setting_key']] = (string)$row['setting_value'];
            }
        }

        $config['site_settings'] = $settings;
        if (function_exists('site_resolve_route')) site_resolve_route();
        $translated = site_content_overrides('settings', $settings);
        $public = $translated + $settings;
        foreach (['sname', 'title', 'descr', 'keywords', 'url', 'theme', 'charset', 'offline'] as $key) {
            if (isset($settings[$key])) {
                $config[$key] = $settings[$key];
            }
        }
        $config['contacts'] = [
            'email' => $settings['contact_email'] ?? '',
            'location' => $public['contact_location'] ?? '',
            'slogan_title' => $public['contact_slogan_title'] ?? '',
            'slogan_text' => $public['contact_slogan_text'] ?? '',
        ];
        $config['assets'] = [
            'logo_image' => $settings['logo_image'] ?? '',
            'favicon' => $settings['favicon'] ?? '',
            'apple_touch_icon' => $settings['apple_touch_icon'] ?? '',
            'og_image' => $settings['og_image'] ?? '',
        ];
        $config['footer'] = [
            'title' => $translated['footer_title'] ?? site_stock_text($settings['footer_title'], 'Спасибо за визит!'),
            'made_before' => $translated['footer_made_before'] ?? site_stock_text($settings['footer_made_before'], 'Реализовано с'),
            'made_icon' => $settings['footer_made_icon'] ?? '',
            'made_after' => $translated['footer_made_after'] ?? site_stock_text($settings['footer_made_after'], 'по спецификации MD3'),
            'copyright_text' => $translated['footer_copyright_text'] ?? site_stock_text($settings['footer_copyright_text'], 'Все права защищены.'),
            'copyright_year' => $settings['footer_copyright_year'] ?? '',
            'auto_year' => $settings['footer_auto_year'] ?? '0',
            'show_socials' => $settings['footer_show_socials'] ?? '1',
        ];

        $owner = site_default_owner_profile();
        if ($db->super_query("SHOW TABLES LIKE '" . DBPREFIX . "_owner_profile'")) {
            $owner_row = $db->super_query("SELECT * FROM `" . DBPREFIX . "_owner_profile` WHERE id = 1");
            if ($owner_row) {
                foreach ($owner as $key => $value) {
                    if (array_key_exists($key, $owner_row)) {
                        $owner[$key] = (string)$owner_row[$key];
                    }
                }
            }
        }
        $config['owner'] = $owner;
        $config['developer_name'] = trim($owner['nickname']) !== '' ? $owner['nickname'] : ($config['developer_name'] ?? site_short_name());

        $config['owner_stats'] = site_default_owner_stats();
        if ($db->super_query("SHOW TABLES LIKE '" . DBPREFIX . "_owner_stats'")) {
            $stats_rows = $db->super_query("SELECT * FROM `" . DBPREFIX . "_owner_stats` WHERE is_active = 1 ORDER BY sort_order ASC, id ASC", true);
            $config['owner_stats'] = $stats_rows;
        }

        $config['owner_services'] = site_default_owner_services();
        if ($db->super_query("SHOW TABLES LIKE '" . DBPREFIX . "_owner_services'")) {
            $service_rows = $db->super_query("SELECT * FROM `" . DBPREFIX . "_owner_services` WHERE is_active = 1 ORDER BY sort_order ASC, id ASC", true);
            $config['owner_services'] = $service_rows;
        }

        $config['owner_socials'] = [];
        $config['socials'] = [];
        if ($db->super_query("SHOW TABLES LIKE '" . DBPREFIX . "_owner_socials'")) {
            $social_rows = $db->super_query("SELECT * FROM `" . DBPREFIX . "_owner_socials` WHERE is_active = 1 AND url != '' ORDER BY sort_order ASC, id ASC", true);
            foreach ($social_rows as $row) {
                $key = (string)$row['social_key'];
                $config['owner_socials'][] = $row;
                $config['socials'][$key] = (string)$row['url'];
            }
        }

        $config['_text_patterns'] = [];
        $stock_meta = [
            'title' => 'Портфолио разработчика & дизайнера | {sname}',
            'descr' => 'Персональное портфолио веб-разработчика и UI/UX дизайнера {sname} в стилистике Material Design 3.',
            'keywords' => '{sname}, портфолио, веб-разработчик, UI/UX дизайнер, Material Design 3, Material You, PHP',
        ];
        foreach (['title', 'descr', 'keywords'] as $config_text_key) {
            $config['_text_patterns'][$config_text_key] = (string)($settings[$config_text_key] ?? $config[$config_text_key] ?? '');
            $pattern = $translated[$config_text_key] ?? site_stock_text($config['_text_patterns'][$config_text_key], $stock_meta[$config_text_key]);
            $config[$config_text_key] = str_replace('{sname}', site_name(), $pattern);
        }
    }
}

if (!function_exists('site_owner_profile')) {
    function site_owner_profile() {
        global $config;

        return is_array($config['owner'] ?? null) ? array_merge(site_default_owner_profile(), $config['owner']) : site_default_owner_profile();
    }
}

if (!function_exists('site_owner_stats')) {
    function site_owner_stats() {
        global $config;

        return is_array($config['owner_stats'] ?? null) ? $config['owner_stats'] : site_default_owner_stats();
    }
}

if (!function_exists('site_owner_services')) {
    function site_owner_services() {
        global $config;

        return is_array($config['owner_services'] ?? null) ? $config['owner_services'] : site_default_owner_services();
    }
}

if (!function_exists('site_favicon_url')) {
    function site_favicon_url() {
        global $config;

        return site_public_image_url($config['assets']['favicon'] ?? '', '/design/x0doit/img/favicon.svg');
    }
}

if (!function_exists('site_logo_mark_html')) {
    function site_logo_mark_html() {
        global $config;

        $logo = site_public_image_url($config['assets']['logo_image'] ?? '', '');
        if ($logo !== '') {
            return '<img src="' . htmlspecialchars($logo, ENT_QUOTES, 'UTF-8') . '" alt="" class="m3-logo__image">';
        }

        return '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 2 7 12 12 22 7 12 2"/></svg>';
    }
}

if (!function_exists('site_apple_touch_icon_url')) {
    function site_apple_touch_icon_url() {
        return site_public_image_url(site_runtime_setting('apple_touch_icon'), '');
    }
}

if (!function_exists('site_og_image_url')) {
    function site_og_image_url() {
        return site_public_image_url(site_runtime_setting('og_image'), '');
    }
}

if (!function_exists('site_head_assets_html')) {
    function site_head_assets_html() {
        $html = '';
        $apple = site_apple_touch_icon_url();
        $og = site_og_image_url();

        if ($apple !== '') {
            $html .= '<link rel="apple-touch-icon" href="' . htmlspecialchars($apple, ENT_QUOTES, 'UTF-8') . '">' . "\n";
        }
        if ($og !== '') {
            $html .= '<meta property="og:image" content="' . htmlspecialchars($og, ENT_QUOTES, 'UTF-8') . '">' . "\n";
        }

        return trim($html);
    }
}

if (!function_exists('site_footer_title_html')) {
    function site_footer_title_html() {
        global $config;

        $title = trim((string)($config['footer']['title'] ?? ''));
        return $title !== '' ? '<p class="footer-title">' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</p>' : '';
    }
}

if (!function_exists('site_footer_made_html')) {
    function site_footer_made_html() {
        global $config;

        $before = trim((string)($config['footer']['made_before'] ?? ''));
        $after = trim((string)($config['footer']['made_after'] ?? ''));
        $icon = trim((string)($config['footer']['made_icon'] ?? 'heart'));
        if ($before === '' && $after === '') {
            return '';
        }

        $icon_html = $icon === 'none' || $icon === ''
            ? ''
            : ' <i class="fas fa-' . htmlspecialchars($icon, ENT_QUOTES, 'UTF-8') . ' footer-heart"></i> ';

        return '<p class="footer-made">' . htmlspecialchars($before, ENT_QUOTES, 'UTF-8') . $icon_html . htmlspecialchars($after, ENT_QUOTES, 'UTF-8') . '</p>';
    }
}

if (!function_exists('site_footer_copyright_html')) {
    function site_footer_copyright_html() {
        global $config;

        $text = trim((string)($config['footer']['copyright_text'] ?? ''));
        $year = trim((string)($config['footer']['copyright_year'] ?? ''));
        if (($config['footer']['auto_year'] ?? '0') === '1' || $year === '') {
            $year = date('Y');
        }
        if ($text === '') {
            return '';
        }

        return '<p class="footer-copyright">&copy; ' . htmlspecialchars(site_name(), ENT_QUOTES, 'UTF-8') . ', ' . htmlspecialchars($year, ENT_QUOTES, 'UTF-8') . '. ' . htmlspecialchars($text, ENT_QUOTES, 'UTF-8') . '</p>';
    }
}
?>

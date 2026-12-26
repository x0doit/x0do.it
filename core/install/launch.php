<?php
/**
 * Launch Studio controller.
 */

defined('Just') OR die('Hacking!');

require_once CORE_DIR . '/admin/actions/uploads.php';
require_once __DIR__ . '/validation.php';
require_once __DIR__ . '/migration_db.php';

if (!function_exists('launch_template')) {
    function launch_template($name, array $vars = []) {
        $path = launch_root() . '/design/install/' . $name . '.tpl';
        if (!is_file($path)) {
            throw new RuntimeException((tr('Не найден шаблон Launch Studio:') . ' ') . $name);
        }

        $tokens = [];
        foreach ($vars as $key => $value) {
            $tokens['{{' . $key . '}}'] = (string)$value;
        }

        return strtr(site_translate_template((string)file_get_contents($path)), $tokens + site_locale_tokens());
    }
}

if (!function_exists('launch_config_defaults')) {
    function launch_config_defaults() {
        $settings = site_default_settings();
        $owner = site_default_owner_profile();

        return [
            'db_host' => 'localhost',
            'db_name' => 'x0doit',
            'db_user' => 'root',
            'db_prefix' => 'Just',
            'sname' => $settings['sname'] ?? 'x0doit.dev',
            'url' => $settings['url'] ?? 'http://localhost/',
            'title' => $settings['title'] ?? (tr('Портфолио | {sname}')),
            'descr' => $settings['descr'] ?? '',
            'keywords' => $settings['keywords'] ?? '',
            'contact_email' => '',
            'contact_location' => $settings['contact_location'] ?? 'Remote / Global',
            'contact_slogan_title' => $settings['contact_slogan_title'] ?? 'G8 mindset',
            'contact_slogan_text' => $settings['contact_slogan_text'] ?? "Let's build something [accent]G8[/accent] enough to change the world.",
            'footer_title' => $settings['footer_title'] ?? (tr('Спасибо за визит!')),
            'footer_made_before' => $settings['footer_made_before'] ?? (tr('Реализовано с')),
            'footer_made_icon' => $settings['footer_made_icon'] ?? 'heart',
            'footer_made_after' => $settings['footer_made_after'] ?? (tr('по спецификации MD3')),
            'footer_copyright_text' => $settings['footer_copyright_text'] ?? (tr('Все права защищены.')),
            'footer_copyright_year' => $settings['footer_copyright_year'] ?? date('Y'),
            'owner_nickname' => '',
            'owner_display_name' => '',
            'owner_email' => '',
            'hero_greeting' => $owner['hero_greeting'] ?? (tr('Привет,')),
            'hero_intro_prefix' => $owner['hero_intro_prefix'] ?? (tr('Я')),
            'hero_intro_suffix' => $owner['hero_intro_suffix'] ?? ',',
            'hero_role_line_1' => $owner['hero_role_line_1'] ?? 'Fullstack Dev',
            'hero_role_line_2' => $owner['hero_role_line_2'] ?? '& Web Designer',
            'intro_text' => $owner['intro_text'] ?? '',
            'services_title' => $owner['services_title'] ?? (tr('Мои навыки & Услуги')),
            'portfolio_title' => $owner['portfolio_title'] ?? (tr('Моё портфолио')),
            'portfolio_button_text' => $owner['portfolio_button_text'] ?? (tr('Смотреть все проекты')),
            'contact_title' => $owner['contact_title'] ?? (tr('Обсудить проект')),
            'contact_subtitle' => $owner['contact_subtitle'] ?? '',
            'contact_name_label' => $owner['contact_name_label'] ?? (tr('Ваше имя')),
            'contact_email_label' => $owner['contact_email_label'] ?? (tr('Электронная почта')),
            'contact_message_label' => $owner['contact_message_label'] ?? (tr('Детали вашей идеи...')),
            'contact_submit_text' => $owner['contact_submit_text'] ?? (tr('Отправить сообщение')),
        ];
    }
}

if (!function_exists('launch_default_services_html')) {
    function launch_default_services_html() {
        $html = '';
        foreach (site_default_owner_services() as $index => $service) {
            $html .= launch_service_row_html($index, $service);
        }
        return $html;
    }
}

if (!function_exists('launch_service_row_html')) {
    function launch_service_row_html($index, array $service = []) {
        return '<div class="launch-list-row" data-launch-service-row>'
            . '<div class="launch-row-head"><span class="launch-row-index">' . str_pad((string)($index + 1), 2, '0', STR_PAD_LEFT) . ('</span><button type="button" class="launch-icon-btn" data-launch-remove-row title="' . tr_html('Удалить') . '"><i class="fas fa-times"></i></button></div>')
            . '<div class="launch-grid two">'
            . ('<label><span>' . tr_html('Название услуги') . '</span><input type="text" name="services[') . intval($index) . '][title]" value="' . launch_e($service['title'] ?? '') . '"></label>'
            . ('<label><span>' . tr_html('Теги') . '</span><input type="text" name="services[') . intval($index) . '][tags]" value="' . launch_e($service['tags'] ?? '') . '"></label>'
            . '</div>'
            . ('<label><span>' . tr_html('Описание') . '</span><textarea name="services[') . intval($index) . '][descr]" rows="3">' . launch_e($service['descr'] ?? '') . '</textarea></label>'
            . '</div>';
    }
}

if (!function_exists('launch_default_stats_html')) {
    function launch_default_stats_html() {
        $html = '';
        foreach (site_default_owner_stats() as $index => $stat) {
            $html .= '<div class="launch-grid three launch-stat-row">'
                . ('<label><span>' . tr_html('Значение') . '</span><input type="number" name="stats[') . $index . '][value]" value="' . launch_e($stat['value'] ?? 0) . '"></label>'
                . ('<label><span>' . tr_html('Суффикс') . '</span><input type="text" name="stats[') . $index . '][suffix]" value="' . launch_e($stat['suffix'] ?? '') . '"></label>'
                . ('<label><span>' . tr_html('Подпись') . '</span><input type="text" name="stats[') . $index . '][label]" value="' . launch_e($stat['label'] ?? '') . '"></label>'
                . '</div>';
        }
        return $html;
    }
}

if (!function_exists('launch_socials_html')) {
    function launch_socials_html() {
        $html = '';

        foreach (site_social_definitions() as $key => $definition) {
            $html .= '<label class="launch-social-tile">'
                . '<span class="launch-social-icon"><i class="' . launch_e($definition['icon']) . '"></i></span>'
                . '<span class="launch-social-label">' . launch_e($definition['label']) . '</span>'
                . '<input type="url" name="socials[' . launch_e($key) . ']" placeholder="https://">'
                . '</label>';
        }

        return $html;
    }
}

if (!function_exists('launch_project_row_html')) {
    function launch_project_row_html($index = 0) {
        return '<div class="launch-list-row launch-content-row" data-launch-project-row>'
            . ('<div class="launch-row-head"><div><span class="launch-row-index">' . tr_html('Проект') . '</span><strong>' . tr_html('Кейс портфолио') . '</strong><small>' . tr_html('Обложка, короткий питч, стек и галерея.') . '</small></div><button type="button" class="launch-icon-btn" data-launch-remove-row title="' . tr_html('Удалить') . '"><i class="fas fa-times"></i></button></div>')
            . '<div class="launch-grid two">'
            . ('<label><span>' . tr_html('Название') . '</span><input type="text" name="projects[') . $index . '][title]" placeholder="Anime Social Online"></label>'
            . ('<label><span>' . tr_html('Категория') . '</span><input type="text" name="projects[') . $index . '][category]" placeholder="Web App"></label>'
            . '</div>'
            . ('<label><span>' . tr_html('Краткое описание') . '</span><input type="text" name="projects[') . $index . ('][descr]" placeholder="' . tr_html('Что делает проект') . '"></label>')
            . ('<label><span>' . tr_html('Полное описание') . '</span><textarea name="projects[') . $index . ('][full_descr]" rows="3" placeholder="' . tr_html('Контекст, реализация, результат') . '"></textarea></label>')
            . '<div class="launch-grid two">'
            . ('<label><span>' . tr_html('Технологии') . '</span><input type="text" name="projects[') . $index . '][tech]" placeholder="PHP, MySQL, WebSockets"></label>'
            . ('<label><span>' . tr_html('Ссылка') . '</span><input type="url" name="projects[') . $index . '][link]" placeholder="https://"></label>'
            . '</div>'
            . '<div class="launch-media-pair">'
            . ('<label class="launch-file" data-launch-file><span><i class="fas fa-image"></i> ' . tr_html('Главное изображение') . '</span><input type="file" name="project_image_') . $index . ('" accept="image/jpeg,image/png,image/gif,image/webp"><strong data-launch-file-name>' . tr_html('Файл не выбран') . '</strong></label>')
            . ('<label class="launch-file" data-launch-file><span><i class="fas fa-images"></i> ' . tr_html('Галерея') . '</span><input type="file" name="project_gallery_') . $index . ('[]" accept="image/jpeg,image/png,image/gif,image/webp" multiple><strong data-launch-file-name>' . tr_html('0 изображений') . '</strong></label>')
            . '</div>'
            . '</div>';
    }
}

if (!function_exists('launch_post_row_html')) {
    function launch_post_row_html($index = 0) {
        return '<div class="launch-list-row launch-content-row" data-launch-post-row>'
            . ('<div class="launch-row-head"><div><span class="launch-row-index">' . tr_html('Запись') . '</span><strong>' . tr_html('Материал блога') . '</strong><small>' . tr_html('Заголовок, тема, текст и обложка.') . '</small></div><button type="button" class="launch-icon-btn" data-launch-remove-row title="' . tr_html('Удалить') . '"><i class="fas fa-times"></i></button></div>')
            . '<div class="launch-grid two">'
            . ('<label><span>' . tr_html('Заголовок') . '</span><input type="text" name="posts[') . $index . ('][title]" placeholder="' . tr_html('Как я проектирую интерфейсы') . '"></label>')
            . ('<label><span>' . tr_html('Категория') . '</span><input type="text" name="posts[') . $index . ('][category]" placeholder="' . tr_html('Дизайн') . '"></label>')
            . '</div>'
            . ('<label><span>' . tr_html('Технологии / темы') . '</span><input type="text" name="posts[') . $index . '][tech]" placeholder="Material Design, CSS, UX"></label>'
            . ('<label><span>' . tr_html('Текст') . '</span><textarea name="posts[') . $index . ('][text]" rows="5" placeholder="' . tr_html('Начальный текст статьи') . '"></textarea></label>')
            . ('<label class="launch-file" data-launch-file><span><i class="fas fa-image"></i> ' . tr_html('Обложка') . '</span><input type="file" name="post_image_') . $index . ('" accept="image/jpeg,image/png,image/gif,image/webp"><strong data-launch-file-name>' . tr_html('Файл не выбран') . '</strong></label>')
            . '</div>';
    }
}

if (!function_exists('launch_public_url_from_request')) {
    function launch_public_url_from_request() {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return $scheme . '://' . $host . '/';
    }
}

if (!function_exists('launch_process_finish')) {
    function launch_process_finish() {
        if (($_POST['launch_complete'] ?? '') !== '1') {
            throw new RuntimeException((tr('Форма получена не полностью. Проверьте размер загружаемых файлов и повторите попытку.')));
        }
        [$db_host, $db_name, $db_user, $db_pass, $db_prefix] = launch_db_input($_POST);
        $url = launch_normalize_url($_POST['url'] ?? '');
        $admin = [
            'email' => trim((string)($_POST['admin_email'] ?? '')),
            'password' => (string)($_POST['admin_password'] ?? ''),
            'name' => launch_clean($_POST['admin_name'] ?? '', 120),
            'lastname' => launch_clean($_POST['admin_lastname'] ?? '', 120),
            'alias' => strtolower(trim((string)($_POST['admin_alias'] ?? ''))),
        ];
        if (!$url) {
            throw new LaunchFieldError('url', (tr('Укажите корректный публичный адрес сайта.')));
        }
        if (launch_clean($_POST['sname'] ?? '', 120) === '') {
            throw new LaunchFieldError('sname', (tr('Укажите название сайта.')));
        }
        if ($admin['name'] === '') {
            throw new LaunchFieldError('admin_name', (tr('Укажите имя владельца.')));
        }
        if (!site_account_alias_allowed($admin['alias'])) {
            throw new LaunchFieldError('admin_alias', (tr('Выберите другой никнейм: 3–20 латинских букв, цифр или подчёркиваний.')));
        }
        launch_validate_owner_credentials($admin);
        foreach (['contact_email', 'owner_email'] as $field) {
            $email = trim((string)($_POST[$field] ?? ''));
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new LaunchFieldError($field, (tr('Укажите корректный e-mail.')));
            }
        }
        if (!is_writable(CORE_DIR . '/config') || (is_dir(ROOT_DIR . '/uploads') ? !is_writable(ROOT_DIR . '/uploads') : !is_writable(ROOT_DIR))) {
            throw new RuntimeException((tr('Проверьте права PHP на запись в core/config и uploads.')));
        }
        $pending = CORE_DIR . '/config/install.pending';
        $mutex = @fopen(CORE_DIR . '/config/install.mutex', 'c');
        if (!$mutex || !flock($mutex, LOCK_EX | LOCK_NB)) {
            if ($mutex) { fclose($mutex); }
            throw new RuntimeException((tr('Установка уже выполняется.')));
        }

        $db = null;
        $files = [];
        $owns_schema = false;
        $extension = null;
        try {
            if (launch_is_installed() || is_file($pending)) {
                throw new RuntimeException((tr('Сайт уже установлен или установка была прервана.')));
            }
            if (is_file(launch_realtime_config_path())) {
                throw new RuntimeException((tr('Найдена существующая конфигурация realtime. Для установки используйте чистый каталог.')));
            }
            $mysqli = launch_open_mysql($db_host, $db_user, $db_pass);
            $db = new LaunchInstallerDb($mysqli);
            $lock = hash('sha256', 'x0doit:' . strtolower($db_name . ':' . $db_prefix));
            $row = $db->super_query("SELECT GET_LOCK('{$lock}', 0) AS acquired");
            if ((int)($row['acquired'] ?? 0) !== 1) {
                throw new RuntimeException((tr('Эта база данных уже настраивается.')));
            }
            if (!launch_select_database($mysqli, $db_name)) {
                try { launch_ensure_database($mysqli, $db_name); }
                catch (RuntimeException $error) {
                    throw new LaunchFieldError('db_name', (tr('Базы нет и MySQL не разрешил её создать. Создайте её на хостинге или проверьте права.')));
                }
                if (!launch_select_database($mysqli, $db_name)) {
                    throw new LaunchFieldError('db_name', (tr('Не удалось открыть созданную базу.')));
                }
            }
            launch_check_namespace($db, $db_prefix);
            launch_define_db_constants($db_host, $db_name, $db_user, $db_pass, $db_prefix, 'utf8');
            launch_write_install_file($pending, 'Launch Studio');
            $owns_schema = true;
            launch_schema_create_tables($db);
            $steps = migration_read(ROOT_DIR);
            if ($steps) {
                $extension = migration_snapshot($db, $steps, 1);
                migration_create_tables($db, $extension);
            }
            if (!mysqli_begin_transaction($mysqli)) {
                throw new RuntimeException((tr('Не удалось начать запись настроек.')));
            }
            launch_save_initial_content($db, $admin, $url, $files);
            if ($steps) migration_write_settings($db, migration_snapshot($db, $steps, 1, true));
            launch_write_db_config($db_host, $db_name, $db_user, $db_pass, $db_prefix, 'utf8');
            $files[] = '/core/config/db.php';
            launch_write_realtime_config($url);
            $files[] = '/core/config/realtime.json';
            launch_write_lock(['studio' => 'Launch Studio']);
            $files[] = '/core/config/install.lock';
            if (!mysqli_commit($mysqli)) {
                throw new RuntimeException((tr('Не удалось сохранить настройки в базе.')));
            }
            $owns_schema = false;
            if (!@unlink($pending)) {
                throw new RuntimeException((tr('Сайт создан, но не удалось снять блокировку установки. Проверьте права на core/config/install.pending.')));
            }
        } catch (Throwable $error) {
            if ($owns_schema) {
                @mysqli_rollback($mysqli);
                $cleaned = true;
                foreach (array_reverse($files) as $file) {
                    $cleaned = @unlink(ROOT_DIR . $file) && $cleaned;
                }
                try {
                    if ($extension) migration_drop_created($db, $extension);
                    launch_schema_drop_install_tables($db);
                }
                catch (Throwable $cleanup_error) {
                    $cleaned = false;
                    error_log('Launch Studio cleanup: ' . $cleanup_error->getMessage());
                }
                if (!$cleaned || !@unlink($pending)) {
                    throw new RuntimeException((tr('Не удалось отменить незавершённую установку. Проверьте журнал PHP.')), 0, $error);
                }
            }
            if (in_array($error->getCode(), [1044, 1142, 1143, 1227], true)) {
                throw new LaunchFieldError('db_user', (tr('Пользователю MySQL не хватает прав для установки в эту базу.')));
            }
            throw $error;
        } finally {
            if ($db) { $db->close(); }
            fclose($mutex);
        }
        return [
            'status' => 'success',
            'message' => (tr('Сайт создан. Войдите с учётной записью владельца.')),
            'redirect' => '/login',
        ];
    }
}

if (!function_exists('launch_save_initial_content')) {
    function launch_save_initial_content($db, array $admin, $url, array &$files) {
        $time = time();
        $settings = array_merge(site_default_settings(), [
            'sname' => launch_clean($_POST['sname'] ?? 'x0doit.dev', 120),
            'url' => $url,
            'title' => launch_clean($_POST['title'] ?? (tr('Портфолио | {sname}')), 180),
            'descr' => launch_clean_multiline($_POST['descr'] ?? '', 700),
            'keywords' => launch_clean($_POST['keywords'] ?? '', 500),
            'theme' => 'x0doit',
            'language' => site_locale(),
            'charset' => 'utf-8',
            'offline' => 'no',
            'contact_email' => launch_clean($_POST['contact_email'] ?? '', 180),
            'contact_location' => launch_clean($_POST['contact_location'] ?? '', 180),
            'contact_slogan_title' => launch_clean($_POST['contact_slogan_title'] ?? 'G8 mindset', 120),
            'contact_slogan_text' => launch_clean($_POST['contact_slogan_text'] ?? '', 240),
            'footer_title' => launch_clean($_POST['footer_title'] ?? '', 160),
            'footer_made_before' => launch_clean($_POST['footer_made_before'] ?? '', 120),
            'footer_made_icon' => launch_clean($_POST['footer_made_icon'] ?? 'heart', 60),
            'footer_made_after' => launch_clean($_POST['footer_made_after'] ?? '', 160),
            'footer_copyright_text' => launch_clean($_POST['footer_copyright_text'] ?? '', 180),
            'footer_copyright_year' => launch_clean($_POST['footer_copyright_year'] ?? date('Y'), 12),
            'footer_auto_year' => !empty($_POST['footer_auto_year']) ? '1' : '0',
            'footer_show_socials' => !empty($_POST['footer_show_socials']) ? '1' : '0',
        ]);

        $media_settings = [
            'logo_file' => ['logo_image', 'settings', 'logo', 'logo'],
            'favicon_file' => ['favicon', 'settings', 'favicon', 'favicon'],
            'apple_file' => ['apple_touch_icon', 'settings', 'apple', 'apple'],
            'og_file' => ['og_image', 'settings', 'og', 'og'],
        ];
        foreach ($media_settings as $field => $media) {
            if (admin_media_has_upload($field)) {
                $settings[$media[0]] = launch_upload_single_from_field($field, $media[1], 1, $media[2], $media[3], $files);
            }
        }
        launch_schema_save_site_settings($db, $settings, $time);

        $owner = array_merge(site_default_owner_profile(), [
            'display_name' => launch_clean($_POST['owner_display_name'] ?? '', 160) ?: trim($admin['name'] . ' ' . $admin['lastname']),
            'nickname' => launch_clean($_POST['owner_nickname'] ?? '', 160) ?: $admin['alias'],
            'email' => launch_clean($_POST['owner_email'] ?? '', 180),
            'hero_greeting' => launch_clean($_POST['hero_greeting'] ?? '', 160),
            'hero_intro_prefix' => launch_clean($_POST['hero_intro_prefix'] ?? '', 80),
            'hero_intro_suffix' => launch_clean($_POST['hero_intro_suffix'] ?? '', 80),
            'hero_role_line_1' => launch_clean($_POST['hero_role_line_1'] ?? '', 180),
            'hero_role_line_2' => launch_clean($_POST['hero_role_line_2'] ?? '', 180),
            'intro_text' => launch_clean_multiline($_POST['intro_text'] ?? '', 1800),
            'about_link_text' => launch_clean($_POST['about_link_text'] ?? (tr('Обо мне')), 120),
            'scroll_hint' => launch_clean($_POST['scroll_hint'] ?? (tr('Листайте ниже')), 120),
            'services_title' => launch_clean($_POST['services_title'] ?? '', 180),
            'theme_chips_label' => launch_clean($_POST['theme_chips_label'] ?? (tr('Акцент темы:')), 120),
            'portfolio_title' => launch_clean($_POST['portfolio_title'] ?? '', 180),
            'portfolio_button_text' => launch_clean($_POST['portfolio_button_text'] ?? '', 160),
            'contact_title' => launch_clean($_POST['contact_title'] ?? '', 180),
            'contact_subtitle' => launch_clean_multiline($_POST['contact_subtitle'] ?? '', 500),
            'contact_name_label' => launch_clean($_POST['contact_name_label'] ?? '', 120),
            'contact_email_label' => launch_clean($_POST['contact_email_label'] ?? '', 120),
            'contact_message_label' => launch_clean($_POST['contact_message_label'] ?? '', 160),
            'contact_submit_text' => launch_clean($_POST['contact_submit_text'] ?? '', 160),
        ]);
        if (admin_media_has_upload('owner_avatar_file')) {
            $owner['avatar'] = launch_upload_single_from_field('owner_avatar_file', 'owner', 1, 'avatar', 'avatar', $files);
        }
        launch_schema_save_owner_profile($db, $owner, $time);

        $stats = is_array($_POST['stats'] ?? null) ? $_POST['stats'] : site_default_owner_stats();
        launch_schema_replace_owner_stats($db, $stats, $time);

        $services = is_array($_POST['services'] ?? null) ? $_POST['services'] : [];
        launch_schema_replace_owner_services($db, $services, $time);

        $socials = is_array($_POST['socials'] ?? null) ? $_POST['socials'] : [];
        launch_schema_replace_owner_socials($db, $socials, $time);

        $admin_id = launch_schema_create_admin($db, $admin, $time);

        $projects = is_array($_POST['projects'] ?? null) ? $_POST['projects'] : [];
        foreach ($projects as $index => $project) {
            $project_id = launch_schema_create_project($db, $project);
            if ($project_id <= 0) {
                continue;
            }

            $image = admin_media_has_upload('project_image_' . $index)
                ? launch_upload_single_from_field('project_image_' . $index, 'projects', $project_id, 'image', 'project', $files)
                : '';

            $gallery_items = admin_media_has_upload('project_gallery_' . $index)
                ? launch_upload_files_from_field('project_gallery_' . $index, 'projects', $project_id, 'gallery', 'gallery', $files)
                : [];
            $gallery = admin_join_media_list($gallery_items);

            $db->query("UPDATE " . launch_schema_table('projects') . " SET
                image = '" . $db->safesql($image) . "',
                gallery = '" . $db->safesql($gallery) . "'
                WHERE id = '" . intval($project_id) . "'");
        }

        $posts = is_array($_POST['posts'] ?? null) ? $_POST['posts'] : [];
        foreach ($posts as $index => $post) {
            $post_id = launch_schema_create_post($db, $post, $admin_id, $time);
            if ($post_id <= 0) {
                continue;
            }

            if (admin_media_has_upload('post_image_' . $index)) {
                $image = launch_upload_single_from_field('post_image_' . $index, 'posts', $post_id, 'image', 'post', $files);
                $db->query("UPDATE " . launch_schema_table('posts') . " SET image = '" . $db->safesql($image) . "' WHERE id = '" . intval($post_id) . "'");
            }
        }

    }
}

function launch_update_readiness_html(): string {
    require_once ROOT_DIR . '/core/update/common.php';
    $issues = update_host_issues();
    $message = $issues
        ? tr('Для автоматических обновлений проверьте хостинг:') . ' ' . implode(', ', $issues)
        : tr('Основные требования выполнены. PHP CLI не требуется.');
    return '<div><dt>' . tr_html('Обновления') . '</dt><dd class="' .
        ($issues ? 'launch-readiness-warning' : 'launch-readiness-ready') . '">' .
        launch_e($message) . '</dd></div>';
}

if (!function_exists('launch_render_page')) {
    function launch_render_page($installed) {
        $css_version = (string)filemtime(launch_root() . '/design/install/css/launch-studio.css');
        if ($installed) {
            echo launch_template('layout', [
                'asset_version' => $css_version,
                'layout_class' => 'is-installed',
                'navigation' => '',
                'content' => launch_template('installed'),
                'script' => '',
            ]);
            return;
        }

        $vars = [];
        foreach (launch_config_defaults() as $key => $value) {
            $vars[$key] = launch_e($value);
        }

        $vars += [
            'update_readiness' => launch_update_readiness_html(),
            'services_rows' => launch_default_services_html(),
            'empty_service' => launch_service_row_html(0),
            'stats_rows' => launch_default_stats_html(),
            'socials_rows' => launch_socials_html(),
            'project_rows' => launch_project_row_html(0),
            'post_rows' => launch_post_row_html(0),
            'public_url' => launch_e(launch_public_url_from_request()),
            'form_token' => launch_form_token(),
        ];

        echo launch_template('layout', [
            'asset_version' => $css_version,
            'layout_class' => '',
            'navigation' => launch_template('steps'),
            'content' => launch_template('index', $vars),
            'script' => '<script src="/design/install/js/launch-studio.js?v='
                . filemtime(launch_root() . '/design/install/js/launch-studio.js') . '"></script>',
        ]);
    }
}

header('Cache-Control: no-store');
header('Content-Language: ' . site_locale());

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && array_key_exists('preview', $_GET)) {
    header('Location: /install', true, 302);
    exit;
}

$launch_installed = launch_is_installed();
if ($launch_installed && !launch_primary_owner_authenticated()) {
    launch_deny_installed_access();
}

if (is_file(CORE_DIR . '/config/install.pending')) {
    http_response_code(503);
    header('Retry-After: 30');
    exit((tr('Установка выполняется или была прервана.')));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    try {
        if ($launch_installed) {
            throw new RuntimeException((tr('Сайт уже установлен.')));
        }
        if (empty($_POST) && !empty($_SERVER['CONTENT_LENGTH'])) {
            throw new RuntimeException((tr('Форма превышает лимит сервера. Уменьшите размер загружаемых файлов.')));
        }
        if (!hash_equals(launch_form_token(), (string)($_POST['launch_token'] ?? ''))) {
            http_response_code(403);
            echo json_encode(['status' => 'error', 'message' => (tr('Сессия истекла. Обновите страницу.'))], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $result = ($_POST['launch_action'] ?? '') === 'check_connection'
            ? launch_check_connection($_POST)
            : launch_process_finish();
        echo json_encode($result, JSON_UNESCAPED_UNICODE);
    } catch (LaunchFieldError $e) {
        http_response_code(422);
        echo json_encode(['status' => 'error', 'errors' => [$e->field => $e->getMessage()]], JSON_UNESCAPED_UNICODE);
    } catch (Throwable $e) {
        http_response_code(launch_is_installed() ? 409 : 422);
        $message = $e->getMessage();
        if (str_starts_with($message, 'MySQL error:') || get_class($e) !== RuntimeException::class) {
            error_log('Launch Studio: ' . $message);
            $message = (tr('Не удалось завершить установку. Проверьте журнал PHP.'));
        }
        echo json_encode([
            'status' => 'error',
            'message' => $message,
        ], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

launch_render_page($launch_installed);
?>

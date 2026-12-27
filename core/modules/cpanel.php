<?php
/**
 * Author: github x0doit
 */

defined('Just') OR die('Hacking!');

if (!$_LOGIN || intval($_USER['groups']) !== 7) {
    header('Location: /');
    exit;
}

$is_root_user = intval($_USER['user_id']) === 1;
$is_language_tab = ($_GET['section'] ?? '') === 'settings' && ($_GET['tab'] ?? '') === 'languages';
$is_translation_tab = ($_GET['section'] ?? '') === 'settings' && ($_GET['tab'] ?? '') === 'translations';
if ($is_translation_tab || $is_language_tab) {
    header('Cache-Control: private, no-store');
    header('X-Robots-Tag: noindex, nofollow');
    if (!$is_root_user) {
        http_response_code(403);
        exit;
    }
    require_once ROOT_DIR . '/core/cpanel/translations.php';
    require_once ROOT_DIR . '/core/cpanel/languages.php';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if ($is_language_tab) language_save($db);
        if (($_POST['mode'] ?? '') === 'original') translation_save_original($db);
        translation_save($db);
    }
}
$is_update_tab = ($_GET['section'] ?? '') === 'settings' && ($_GET['tab'] ?? '') === 'updates';
if ($is_update_tab) {
    if (!$is_root_user) {
        http_response_code(403);
        exit;
    }
    require_once ROOT_DIR . '/core/update/panel.php';
    require_once ROOT_DIR . '/core/cpanel/channel.php';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (($_POST['update_action'] ?? '') === 'channel') cpanel_change_channel();
        require_once ROOT_DIR . '/core/cpanel/update_preflight.php';
        cpanel_update_request_preflight();
        update_panel_post();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    include ROOT_DIR . '/core/modules/admin.php';
    exit;
}

require_once ROOT_DIR . '/core/cpanel/helpers.php';
require_once ROOT_DIR . '/core/cpanel/renderers.php';
require_once ROOT_DIR . '/core/cpanel/data.php';
require_once ROOT_DIR . '/core/cpanel/sections.php';

$section = cpanel_normalize_section($_GET['section'] ?? 'dashboard', $is_root_user);
$settings_tab = cpanel_settings_tab($_GET['tab'] ?? 'site');
if ($section === 'settings') {
    $_GET['tab'] = $settings_tab;
}
$sections = cpanel_sections($is_root_user);
$section_title = $sections[$section]['title'];
$section_note = $sections[$section]['note'];
if ($section === 'settings') {
    if ($settings_tab === 'updates') {
        $section_title = (tr('Обновления'));
        $section_note = (tr('Обновления движка с сохранением настроек, записей и медиа.'));
    } elseif ($settings_tab === 'languages') {
        $section_title = tr('Языки');
        $section_note = tr('Языки сайта и порядок в меню.');
    } elseif ($settings_tab === 'translations') {
        $section_title = 'Translation Studio';
        $section_note = '';
    } elseif ($settings_tab === 'owner') {
        $section_title = (tr('О владельце'));
        $section_note = (tr('Публичный профиль, первый экран, статистика, навыки, услуги и соцсети владельца.'));
    } else {
        $section_title = (tr('Сайт'));
        $section_note = (tr('Бренд, SEO, системные изображения, контакты сайта и футер.'));
    }
}
$_TITLE = $section_title . ' | ' . site_name() . ' Control';

$cpanel_data = ($is_update_tab || $is_translation_tab || $is_language_tab) ? ['posts_json' => [], 'projects_json' => []] : cpanel_load_data($db, [
    'section' => $section,
    'page' => $_GET['page'] ?? 1,
    'tab' => $_GET['tab'] ?? 'site',
]);
$content = match (true) {
    $is_update_tab => update_panel_screen() . cpanel_channel_screen(),
    $is_language_tab => language_screen(),
    $is_translation_tab => translation_screen($db),
    default => cpanel_render_section($section, $cpanel_data, intval($_USER['user_id'])),
};

$is_xhr = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
$accept_header = strtolower($_SERVER['HTTP_ACCEPT'] ?? '');
$is_cpanel_ajax = $is_xhr && strpos($accept_header, 'application/json') !== false;

if ($is_xhr && !$is_cpanel_ajax) {
    http_response_code(409);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'status' => 'redirect',
        'location' => $section === 'settings' ? cpanel_settings_tab_path($settings_tab) : cpanel_section_path($section, $is_root_user),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($is_cpanel_ajax) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'status' => 'success',
        'section' => $section,
        'settings_tab' => $section === 'settings' ? $settings_tab : '',
        'page_title' => $_TITLE,
        'section_title' => $section_title,
        'section_note' => $section_note,
        'content' => $content,
        'posts_json_data' => $cpanel_data['posts_json'],
        'projects_json_data' => $cpanel_data['projects_json'],
    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    exit;
}

$admin_avatar = user_avatar_url($_USER['user_id'], $_USER['photo'] ?? '', 50);
$admin_account_email = trim((string)($_USER['email'] ?? ''));
$admin_display_email = site_contact_email();
if ($admin_display_email === '') {
    $admin_display_email = $admin_account_email;
}
$site_theme_url = '/design/' . $config['theme'];
$cpanel_js_version = cpanel_asset_version('js/cpanel.js');
$settings_nav_item = '';
if ($is_root_user) {
    $settings_open = $section === 'settings' && !$is_translation_tab;
    $studio = cpanel_settings_tab_path('translations');
    $settings_nav_item = '<div class="cpanel-nav-group ' . ($is_translation_tab ? 'active is-open' : '') . '" data-cpanel-nav-group="translations">'
        . '<button type="button" class="cpanel-nav-parent ' . ($is_translation_tab ? 'active' : '') . '" data-cpanel-nav-toggle-group="translations" aria-expanded="' . ($is_translation_tab ? 'true' : 'false') . '">'
        . '<i class="fas fa-language"></i><span>' . tr_html('Переводы') . '</span><i class="fas fa-chevron-down cpanel-nav-group__chevron"></i></button>'
        . '<div class="cpanel-nav-sub">'
        . '<a href="' . $studio . '?view=overview" data-cpanel-nav-tab="translations" data-studio-view="overview"><i class="fas fa-chart-simple"></i><span>' . tr_html('Обзор') . '</span></a>'
        . '<a href="' . $studio . '" data-cpanel-nav-tab="translations" data-studio-view="editor"><i class="fas fa-file-lines"></i><span>' . tr_html('Материалы') . '</span></a>'
        . '</div></div>';
    $settings_nav_item .= '<div class="cpanel-nav-group ' . ($settings_open ? 'active is-open' : '') . '" data-cpanel-nav-group="settings">'
        . '<button type="button" class="cpanel-nav-parent ' . ($settings_open ? 'active' : '') . '" data-cpanel-nav-toggle-group="settings" aria-expanded="' . ($settings_open ? 'true' : 'false') . '">'
        . ('<i class="fas fa-sliders"></i><span>' . tr_html('Настройки') . '</span><i class="fas fa-chevron-down cpanel-nav-group__chevron"></i></button>')
        . '<div class="cpanel-nav-sub">'
        . '<a href="' . cpanel_settings_tab_path('site') . '" class="' . ($settings_open && $settings_tab === 'site' ? 'active' : '') . ('" data-cpanel-nav-section="settings" data-cpanel-nav-tab="site"><i class="fas fa-globe"></i><span>' . tr_html('Сайт') . '</span></a>')
        . '<a href="' . cpanel_settings_tab_path('owner') . '" class="' . ($settings_open && $settings_tab === 'owner' ? 'active' : '') . ('" data-cpanel-nav-section="settings" data-cpanel-nav-tab="owner"><i class="fas fa-user-gear"></i><span>' . tr_html('О владельце') . '</span></a>')
        . '<a href="' . cpanel_settings_tab_path('languages') . '" class="' . ($settings_open && $settings_tab === 'languages' ? 'active' : '') . '" data-cpanel-nav-section="settings" data-cpanel-nav-tab="languages"><i class="fas fa-globe"></i><span>' . tr_html('Языки') . '</span></a>'
        . '<a href="' . cpanel_settings_tab_path('updates') . '" class="' . ($settings_open && $settings_tab === 'updates' ? 'active' : '') . ('" data-cpanel-nav-section="settings" data-cpanel-nav-tab="updates"><i class="fas fa-arrows-rotate"></i><span>' . tr_html('Обновления') . '</span></a>')
        . '</div></div>';
}

cpanel_set_template('shell', [
    '{site-theme}' => $site_theme_url,
    '{cpanel-theme}' => cpanel_design_url(),
    '{cpanel-js-version}' => $cpanel_js_version,
    '{admin-name}' => cpanel_e(trim($_USER['name'] . ' ' . $_USER['lastname'])),
    '{admin-email}' => cpanel_e($admin_display_email),
    '{admin-account-email}' => cpanel_e($admin_account_email),
    '{admin-avatar}' => cpanel_e($admin_avatar),
    '{no-avatar-url}' => cpanel_e($site_theme_url . '/img/noava.svg'),
    '{admin_auth_json}' => json_encode([
        'user_id' => intval($_USER['user_id']),
        'hid' => strval($_USER['hid'] ?? ''),
    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT),
    '{section-title}' => cpanel_e($section_title),
    '{section-note}' => cpanel_e($section_note),
    '{section-content}' => $content,
    '{post-modal}' => cpanel_tpl('modals/post'),
    '{project-modal}' => cpanel_tpl('modals/project', [
        '{max-files}' => (int)ini_get('max_file_uploads'),
        '{max-post}' => function_exists('ini_parse_quantity') ? ini_parse_quantity(ini_get('post_max_size')) : 8388608,
    ]),
    '{active-dashboard}' => $section === 'dashboard' ? 'active' : '',
    '{active-blog}' => $section === 'blog' ? 'active' : '',
    '{active-projects}' => $section === 'projects' ? 'active' : '',
    '{active-users}' => $section === 'users' ? 'active' : '',
    '{active-messages}' => $section === 'messages' ? 'active' : '',
    '{active-comments}' => $section === 'comments' ? 'active' : '',
    '{settings-nav-item}' => $settings_nav_item,
    '{posts_json_data}' => json_encode($cpanel_data['posts_json'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT),
    '{projects_json_data}' => json_encode($cpanel_data['projects_json'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT),
], false, 'content');
?>

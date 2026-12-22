<?php
/**
 * Author: github x0doit
 */

// Инициализация буферизации
ob_start();
ob_implicit_flush(0);

// Константы ядра
define('Just', true);
define('ROOT_DIR', __DIR__);
define('UPDATE_WEB_ENTRY', true);
require ROOT_DIR . '/core/update/gate.php';
require ROOT_DIR . '/core/config/i18n.php';
site_locale_init();

if (is_file(ROOT_DIR . '/core/config/install.pending')) {
    http_response_code(503);
    header('Retry-After: 30');
    exit((tr('Сайт временно недоступен.')));
}

// A release archive intentionally has no database credentials. Send a fresh
// instance to Launch Studio before the runtime tries to load db.php.
if (!is_file(ROOT_DIR . '/core/config/db.php')) {
    header('Location: /install', true, 302);
    exit;
}

// Подключение системного ядра
include ROOT_DIR . '/core/core.php';

// Если это AJAX-запрос, отдаем только JSON
if (ajaxCheck()) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'title' => $_TITLE,
        'content' => $tpl->get['content'],
        'login' => $_LOGIN,
        'user' => $_LOGIN ? [
            'user_id' => $_USER['user_id'],
            'alias' => $_USER['alias'],
            'name' => $_USER['name'],
            'lastname' => $_USER['lastname'],
            'photo' => user_avatar_url($_USER['user_id'], $_USER['photo'] ?? '', 50),
            'is_admin' => intval($_USER['groups']) === 7
        ] : null
    ], JSON_UNESCAPED_UNICODE);
} else {
    // Инициализация главного каркаса представления (index.tpl)
    $is_cpanel_layout = isset($app) && $app === 'cpanel';
    $layout_tpl = 'index';

    $theme_dir = ROOT_DIR . '/design/' . $config['theme'];
    $site_theme_url = '/design/' . $config['theme'];
    $cpanel_design_dir = function_exists('cpanel_design_dir') ? cpanel_design_dir() : ROOT_DIR . '/design/cpanel/';
    $cpanel_design_url = function_exists('cpanel_design_url') ? cpanel_design_url() : '/design/cpanel';
    $portfolio_asset_version = filemtime($theme_dir . '/js/portfolio.js');
    $portfolio_css_version = file_exists($theme_dir . '/css/portfolio.css') ? filemtime($theme_dir . '/css/portfolio.css') : $portfolio_asset_version;
    $layout_css_version = file_exists($theme_dir . '/css/layout.css') ? filemtime($theme_dir . '/css/layout.css') : $portfolio_asset_version;
    $post_css_version = file_exists($theme_dir . '/css/post.css') ? filemtime($theme_dir . '/css/post.css') : $portfolio_asset_version;
    $project_css_version = file_exists($theme_dir . '/css/project.css') ? filemtime($theme_dir . '/css/project.css') : $portfolio_asset_version;
    $auth_css_version = file_exists($theme_dir . '/css/auth.css') ? filemtime($theme_dir . '/css/auth.css') : $portfolio_asset_version;
    $profile_css_version = file_exists($theme_dir . '/css/profile.css') ? filemtime($theme_dir . '/css/profile.css') : $portfolio_asset_version;
    $auth_js_version = file_exists($theme_dir . '/js/auth.js') ? filemtime($theme_dir . '/js/auth.js') : $portfolio_asset_version;
    $profile_js_version = file_exists($theme_dir . '/js/profile.js') ? filemtime($theme_dir . '/js/profile.js') : $portfolio_asset_version;
    $comments_js_version = file_exists($theme_dir . '/js/comments.js') ? filemtime($theme_dir . '/js/comments.js') : $portfolio_asset_version;
    $cpanel_css_version = function_exists('cpanel_asset_version') ? cpanel_asset_version('css/cpanel.css', $portfolio_asset_version) : (file_exists($cpanel_design_dir . 'css/cpanel.css') ? filemtime($cpanel_design_dir . 'css/cpanel.css') : $portfolio_asset_version);
    $cpanel_js_version = function_exists('cpanel_asset_version') ? cpanel_asset_version('js/cpanel.js', $portfolio_asset_version) : (file_exists($cpanel_design_dir . 'js/cpanel.js') ? filemtime($cpanel_design_dir . 'js/cpanel.js') : $portfolio_asset_version);

    $previous_tpl_dir = $tpl->dir;
    if ($is_cpanel_layout) {
        $tpl->dir = $cpanel_design_dir;
    }

    $tpl->set($layout_tpl, [
        '{title}' => $_TITLE,
        '{description}' => $config['descr'],
        '{keywords}' => $config['keywords'],
        '{theme}' => $site_theme_url,
        '{site-theme}' => $site_theme_url,
        '{cpanel-theme}' => $cpanel_design_url,
        '{asset-version}' => $portfolio_asset_version,
        '{portfolio-css-version}' => $portfolio_css_version,
        '{layout-css-version}' => $layout_css_version,
        '{post-css-version}' => $post_css_version,
        '{project-css-version}' => $project_css_version,
        '{auth-css-version}' => $auth_css_version,
        '{profile-css-version}' => $profile_css_version,
        '{comments-js-version}' => $comments_js_version,
        '{auth-js-version}' => $auth_js_version,
        '{profile-js-version}' => $profile_js_version,
        '{cpanel-css-version}' => $cpanel_css_version,
        '{cpanel-js-version}' => $cpanel_js_version,
        '{content}' => $tpl->get['content'],
        '{my-alias}' => $_LOGIN ? $_USER['alias'] : '',
        '{my-name}' => $_LOGIN ? $_USER['name'] : '',
        '{my-avatar}' => $_LOGIN ? user_avatar_url($_USER['user_id'], $_USER['photo'] ?? '', 50) : ''
    ], [
        'login' => $_LOGIN,
        'admin' => ($_LOGIN && intval($_USER['USER_groups'] ?? $_USER['groups'] ?? 0) === 7)
    ], 'main');
    $tpl->dir = $previous_tpl_dir;

    // Рендеринг и вывод страницы
    echo $tpl->get['main'];
}

// Очистка и закрытие ресурсов
$tpl->clear();
$db->close();
if (isset($GLOBALS['update_probe'])) {
    while (ob_get_level() > 1) ob_end_flush();
    $result = json_decode((string)ob_get_contents(), true);
    $code = http_response_code();
    update_finish_probe(($code === false || $code === 200) && is_array($result) &&
        is_string($result['content'] ?? null) && trim($result['content']) !== '');
}
?>

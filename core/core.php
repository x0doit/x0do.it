<?php
/**
 * Author: github x0doit
 */

defined('Just') OR die('Hacking!');

define('CORE_DIR', ROOT_DIR . '/core');

if (!defined('UPDATE_HEALTH_PROBE') && session_status() === PHP_SESSION_NONE) {
    session_start();
}

include CORE_DIR . '/config/config.php';
include CORE_DIR . '/classes/db.class.php';
include CORE_DIR . '/config/db.php';
include CORE_DIR . '/classes/theme.class.php';
include CORE_DIR . '/config/functions.php';
require_once CORE_DIR . '/classes/content.php';
require_once CORE_DIR . '/classes/localized_pages.php';
include CORE_DIR . '/config/site_content.php';

$_IP = getUserHostAddress();
$_TIME = time();

try {
    site_hydrate_runtime_config($db);
    header('Content-Language: ' . site_locale());
} catch (Throwable $e) {
    error_log('Unable to load site settings: ' . $e->getMessage());
    http_response_code(503);
    echo (tr('Сайт временно недоступен.'));
    exit;
}

if (($_GET['route'] ?? '') === 'sitemap.xml') site_sitemap($db);

$_TITLE = isset($_TITLE) ? $_TITLE : $config['title'];
$_LOGIN = false;
$_USER = [];

$sessionId = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 0;
$cookieId = isset($_COOKIE['user_id']) ? intval($_COOKIE['user_id']) : 0;
$ids = $sessionId ?: $cookieId;

if ($ids > 0) {
    $check_user = user_info($ids);
    if (!empty($check_user['user_id'])) {
        if (intval($check_user['banned'] ?? 0) === 1) {
            set_cookie('user_id', '', -3600);
            set_cookie('hid', '', -3600);
            unset($_SESSION['user_id']);
        } elseif ($sessionId) {
            $_USER = $check_user;
            $_LOGIN = true;
        } elseif ($cookieId && !empty($check_user['hid']) && isset($_COOKIE['hid']) && hash_equals($check_user['hid'], $_COOKIE['hid'])) {
            $_SESSION['user_id'] = $check_user['user_id'];
            $_USER = $check_user;
            $_LOGIN = true;
        }
    }
}

$tpl = new tpl;
$tpl->dir = ROOT_DIR . '/design/' . $config['theme'] . '/';

$route = isset($_GET['route']) ? trim($_GET['route'], '/') : '';
if ($route !== '') {
    $route_parts = explode('/', $route);
    $app = $route_parts[0];
    if ($app === 'cpanel') {
        $_GET['section'] = isset($route_parts[1]) && $route_parts[1] !== ''
            ? htmlspecialchars($route_parts[1], ENT_QUOTES, 'UTF-8')
            : 'dashboard';

        if (isset($route_parts[2])) {
            if ($_GET['section'] === 'settings' && in_array($route_parts[2], ['site', 'owner', 'languages', 'translations', 'updates'], true)) {
                $_GET['tab'] = $route_parts[2];
            } elseif (is_numeric($route_parts[2])) {
                $_GET['id'] = intval($route_parts[2]);
            } else {
                $_GET['act'] = htmlspecialchars($route_parts[2], ENT_QUOTES, 'UTF-8');
            }
        }
    } else {
        if (isset($route_parts[1])) {
            if (is_numeric($route_parts[1])) {
                $_GET['id'] = intval($route_parts[1]);
            } else {
                $_GET['act'] = htmlspecialchars($route_parts[1], ENT_QUOTES, 'UTF-8');
            }
        }
        if (isset($route_parts[2])) {
            $_GET['act'] = htmlspecialchars($route_parts[2], ENT_QUOTES, 'UTF-8');
        }
    }
} else {
    $app = isset($_GET['app'])
        ? htmlspecialchars(strip_tags(stripslashes(trim(urldecode(addslashes($_GET['app']))))))
        : '';
}

if ($app === 'logout') {
    set_cookie('user_id', '', -3600);
    set_cookie('hid', '', -3600);
    if ($_LOGIN) {
        $id = (int)$_USER['user_id'];
        $db->query("UPDATE `" . DBPREFIX . "_accounts` SET hid = '' WHERE user_id = {$id}");
    }
    unset($_SESSION['user_id']);
    session_write_close();
    header('Location: /');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $app === 'contact') {
    header('Content-Type: application/json; charset=utf-8');

    $name = textFilter($_POST['name'] ?? '', 100);
    $email = textFilter($_POST['email'] ?? '', 100);
    $message = textFilter($_POST['message'] ?? '', 2000);

    if ($name === '' || $email === '' || $message === '') {
        echo json_encode(['status' => 'error', 'message' => (tr('Все поля обязательны к заполнению!'))]);
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['status' => 'error', 'message' => (tr('Некорректный адрес электронной почты!'))]);
        exit;
    }

    $db->query("INSERT INTO `" . DBPREFIX . "_messages` SET
        name = '" . $db->safesql($name) . "',
        email = '" . $db->safesql($email) . "',
        message = '" . $db->safesql($message) . "',
        date = '" . intval($_TIME) . "'");

    echo json_encode(['status' => 'success']);
    exit;
}

if ($app === '' || $app === 'portfolio') {
    include ROOT_DIR . '/core/modules/portfolio.php';
} elseif ($app === 'blog' || $app === 'post') {
    include ROOT_DIR . '/core/modules/blog.php';
} elseif ($app === 'login' || $app === 'register') {
    include ROOT_DIR . '/core/modules/login.php';
} elseif ($app === 'profile') {
    include ROOT_DIR . '/core/modules/profile.php';
} elseif ($app === 'comments') {
    include ROOT_DIR . '/core/modules/comments.php';
} elseif ($app === 'project') {
    include ROOT_DIR . '/core/modules/project.php';
} elseif ($app === 'projects') {
    include ROOT_DIR . '/core/modules/projects.php';
} elseif ($app === 'cpanel') {
    include ROOT_DIR . '/core/modules/cpanel.php';
} elseif ($app === 'admin') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        include ROOT_DIR . '/core/modules/admin.php';
    } else {
        header('Location: /cpanel');
        exit;
    }
} else {
    $alias_user = $db->super_query("SELECT user_id FROM `" . DBPREFIX . "_accounts` WHERE alias = '" . $db->safesql($app) . "'");
    if ($alias_user) {
        $_GET['id'] = $alias_user['user_id'];
        include ROOT_DIR . '/core/modules/profile.php';
    } else {
        header('Location: /');
        exit;
    }
}

if (ajaxCheck() && isset($tpl->get['content']) && $app !== 'cpanel') {
    $tpl->get['content'] .= '<template data-page-head lang="' . site_locale() . '">' . site_page_head() . '</template>';
}

if (isset($GLOBALS['update_probe'])) {
    // The candidate has rendered the public route. Validate its actual response
    // before index.php can flush it into a hosting-level output buffer.
    $code = http_response_code();
    $content = $tpl->get['content'] ?? null;
    $healthy = ($code === false || $code === 200) && !headers_sent() &&
        !$_LOGIN && is_string($content) && trim($content) !== '' &&
        ob_get_length() === 0 && json_encode(['title' => $_TITLE, 'content' => $content]) !== false;
    $tpl->clear();
    $db->close();
    update_finish_probe($healthy);
}
?>

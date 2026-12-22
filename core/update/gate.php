<?php

defined('Just') OR exit;

$update_dir = ROOT_DIR . '/core/config/update-state';
if (!defined('UPDATE_HEALTH_PROBE') && is_file(ROOT_DIR . '/core/config/db.php')) {
    if (!is_dir($update_dir) && !@mkdir($update_dir, 0700) && !is_dir($update_dir)) return;
    if (defined('UPDATE_WEB_ENTRY') && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' &&
        isset($_GET['engine_update_probe'])) {
        require_once __DIR__ . '/runner.php';
        if (!is_file($update_dir . '/journal.json')) update_probe_unavailable();
        $token = $_POST['probe'] ?? '';
        if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/D', $token)) update_probe_unavailable();
        update_begin_probe($token);
        header('Cache-Control: no-store');
        // Run the normal public home page in a fresh web request, without
        // authentication cookies or attacker-controlled route/POST parameters.
        define('UPDATE_HEALTH_PROBE', true);
        $_GET = $_POST = $_COOKIE = $_REQUEST = [];
        $_SESSION = [];
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['REQUEST_URI'] = '/';
        $_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
        return;
    }
    if (is_file($update_dir . '/journal.json')) {
        require_once __DIR__ . '/runner.php';
        update_recover();
    }
    // Held until the request completes, or until the updater takes exclusive control.
    $update_guard = @fopen($update_dir . '/traffic.lock', 'c');
    if (!$update_guard || !flock($update_guard, LOCK_SH | LOCK_NB) || is_file($update_dir . '/journal.json')) {
        http_response_code(503);
        header('Retry-After: 5');
        header('Cache-Control: no-store');
        exit(function_exists('tr') ? tr('Сайт временно недоступен.') : 'Site temporarily unavailable.');
    }
}

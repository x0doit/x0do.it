<?php

defined('Just') OR exit;

$update_dir = ROOT_DIR . '/core/config/update-state';
if (!defined('UPDATE_HEALTH_PROBE') && is_file(ROOT_DIR . '/core/config/db.php') &&
    (is_dir($update_dir) || @mkdir($update_dir, 0700) || is_dir($update_dir))) {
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
        exit((tr('Сайт временно недоступен.')));
    }
}

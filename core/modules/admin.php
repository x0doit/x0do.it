<?php
/**
 * Author: github x0doit
 */

defined('Just') OR die('Hacking!');

if (!$_LOGIN || intval($_USER['groups']) !== 7) {
    header('Location: /');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /cpanel');
    exit;
}

$act = isset($_GET['act']) ? trim((string)$_GET['act']) : '';

require_once ROOT_DIR . '/core/admin/actions.php';
admin_dispatch_action($act, $db, $_USER, $_TIME);
?>

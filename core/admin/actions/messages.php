<?php
/**
 * Contact message admin actions.
 */

defined('Just') OR die('Hacking!');

if (!function_exists('admin_delete_message')) {
    function admin_delete_message($db) {
        $message_id = intval($_POST['message_id'] ?? 0);
        if ($message_id <= 0) {
            admin_json(['status' => 'error', 'message' => (tr('Некорректный ID!'))]);
        }

        $db->query("DELETE FROM `" . DBPREFIX . "_messages` WHERE id = '{$message_id}'");
        admin_json(['status' => 'success', 'message' => (tr('Сообщение удалено!'))]);
    }
}

<?php
/**
 * User admin actions.
 */

defined('Just') OR die('Hacking!');

if (!function_exists('admin_change_role')) {
    function admin_change_role($db, $_USER) {
        $target_user_id = intval($_POST['target_user_id'] ?? 0);
        $new_group = intval($_POST['groups'] ?? 1);

        if ($target_user_id === 1) {
            admin_json(['status' => 'error', 'message' => (tr('Роль главного владельца изменить нельзя.'))]);
        }
        if ($target_user_id === intval($_USER['user_id'])) {
            admin_json(['status' => 'error', 'message' => (tr('Вы не можете изменить роль самому себе!'))]);
        }

        if ($target_user_id <= 0 || ($new_group !== 1 && $new_group !== 7)) {
            admin_json(['status' => 'error', 'message' => (tr('Ошибка параметров!'))]);
        }

        $db->query("UPDATE `" . DBPREFIX . "_accounts` SET `groups` = '{$new_group}' WHERE user_id = '{$target_user_id}'");
        admin_json(['status' => 'success', 'message' => (tr('Роль пользователя успешно изменена!'))]);
    }
}

if (!function_exists('admin_toggle_ban')) {
    function admin_toggle_ban($db, $_USER) {
        $target_user_id = intval($_POST['target_user_id'] ?? 0);

        if ($target_user_id === 1) {
            admin_json(['status' => 'error', 'message' => (tr('Главного владельца нельзя заблокировать.'))]);
        }
        if ($target_user_id === intval($_USER['user_id'])) {
            admin_json(['status' => 'error', 'message' => (tr('Вы не можете забанить самого себя!'))]);
        }

        $target = $db->super_query("SELECT banned FROM `" . DBPREFIX . "_accounts` WHERE user_id = '{$target_user_id}'");
        if (!$target) {
            admin_json(['status' => 'error', 'message' => (tr('Пользователь не найден!'))]);
        }

        $new_ban = intval($target['banned']) === 1 ? 0 : 1;
        $db->query("UPDATE `" . DBPREFIX . "_accounts` SET banned = '{$new_ban}' WHERE user_id = '{$target_user_id}'");
        $msg = $new_ban === 1 ? (tr('Пользователь заблокирован!')) : (tr('Пользователь разблокирован!'));
        admin_json(['status' => 'success', 'message' => $msg, 'banned' => $new_ban]);
    }
}

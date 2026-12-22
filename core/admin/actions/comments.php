<?php
/**
 * Comment moderation admin actions.
 */

defined('Just') OR die('Hacking!');

if (!function_exists('admin_delete_comment')) {
    function admin_delete_comment($db, $_USER, $_TIME) {
        $comment_id = intval($_POST['comment_id'] ?? 0);
        if ($comment_id <= 0) {
            admin_json(['status' => 'error', 'message' => (tr('Некорректный ID!'))]);
        }

        $comment = $db->super_query("SELECT id, post_id, deleted_at FROM `" . DBPREFIX . "_comments` WHERE id = '{$comment_id}'");
        if (!$comment) {
            admin_json(['status' => 'error', 'message' => (tr('Комментарий не найден!'))]);
        }

        if (intval($comment['deleted_at']) === 0) {
            $db->query("UPDATE `" . DBPREFIX . "_comments` SET deleted_at = '{$_TIME}', deleted_by = '{$_USER['user_id']}' WHERE id = '{$comment_id}'");
        }

        admin_json([
            'status' => 'success',
            'message' => (tr('Комментарий скрыт.')),
            'comment_id' => $comment_id,
            'post_id' => intval($comment['post_id']),
        ]);
    }
}

if (!function_exists('admin_restore_comment')) {
    function admin_restore_comment($db) {
        $comment_id = intval($_POST['comment_id'] ?? 0);
        if ($comment_id <= 0) {
            admin_json(['status' => 'error', 'message' => (tr('Некорректный ID!'))]);
        }

        $comment = $db->super_query("SELECT id, post_id FROM `" . DBPREFIX . "_comments` WHERE id = '{$comment_id}'");
        if (!$comment) {
            admin_json(['status' => 'error', 'message' => (tr('Комментарий не найден!'))]);
        }

        $db->query("UPDATE `" . DBPREFIX . "_comments` SET deleted_at = '0', deleted_by = '0' WHERE id = '{$comment_id}'");
        admin_json([
            'status' => 'success',
            'message' => (tr('Комментарий восстановлен.')),
            'comment_id' => $comment_id,
            'post_id' => intval($comment['post_id']),
        ]);
    }
}

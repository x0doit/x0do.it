<?php
/**
 * Admin POST action dispatcher used by cpanel.
 */

defined('Just') OR die('Hacking!');

require_once ROOT_DIR . '/core/admin/actions/response.php';
require_once ROOT_DIR . '/core/admin/actions/uploads.php';
require_once ROOT_DIR . '/core/admin/actions/posts.php';
require_once ROOT_DIR . '/core/admin/actions/projects.php';
require_once ROOT_DIR . '/core/admin/actions/users.php';
require_once ROOT_DIR . '/core/admin/actions/messages.php';
require_once ROOT_DIR . '/core/admin/actions/comments.php';
require_once ROOT_DIR . '/core/admin/actions/settings.php';

if (!function_exists('admin_dispatch_action')) {
    function admin_dispatch_action($act, $db, $_USER, $_TIME) {
        header('Content-Type: application/json; charset=utf-8');

        switch ($act) {
            case 'save_post':
                admin_save_post($db, $_USER, $_TIME);
                break;

            case 'delete_post':
                admin_delete_post($db);
                break;

            case 'save_project':
                admin_save_project($db);
                break;

            case 'delete_project':
                admin_delete_project($db);
                break;
            case 'save_home_projects':
                admin_save_home_projects($db, $_TIME);
                break;

            case 'change_role':
                admin_change_role($db, $_USER);
                break;

            case 'toggle_ban':
                admin_toggle_ban($db, $_USER);
                break;

            case 'delete_message':
                admin_delete_message($db);
                break;

            case 'delete_comment':
                admin_delete_comment($db, $_USER, $_TIME);
                break;

            case 'restore_comment':
                admin_restore_comment($db);
                break;

            case 'save_settings':
                admin_save_settings($db, $_USER, $_TIME);
                break;

            default:
                admin_json(['status' => 'error', 'message' => (tr('Неизвестное действие!'))]);
        }
    }
}

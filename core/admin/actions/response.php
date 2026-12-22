<?php
/**
 * Shared admin action response helpers.
 */

defined('Just') OR die('Hacking!');

if (!function_exists('admin_json')) {
    function admin_json($payload) {
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        exit;
    }
}

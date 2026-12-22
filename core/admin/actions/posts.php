<?php
/**
 * Blog post admin actions.
 */

defined('Just') OR die('Hacking!');

if (!function_exists('admin_save_post')) {
    function admin_save_post($db, $_USER, $_TIME) {
        $created_post_id = 0;
        $new_image = '';

        try {
            $post_id = intval($_POST['post_id'] ?? 0);
            $title = textFilter($_POST['title'] ?? '', 200);
            $category = textFilter($_POST['category'] ?? '', 50);
            $tech = textFilter($_POST['tech'] ?? '', 250);
            $text = textFilter($_POST['text'] ?? '', 10000);
            $default_image = 'https://images.unsplash.com/photo-1499750310107-5fef28a66643?w=800&auto=format&fit=crop&q=80';

            if (empty($title) || empty($category) || empty($text)) {
                admin_json(['status' => 'error', 'message' => (tr('Название, категория и текст статьи обязательны!'))]);
            }

            if ($post_id > 0) {
                $current = $db->super_query("SELECT id, image FROM `" . DBPREFIX . "_posts` WHERE id = '{$post_id}'");
                if (!$current) {
                    admin_json(['status' => 'error', 'message' => (tr('Статья не найдена!'))]);
                }

                $old_image = trim((string)($current['image'] ?? ''));
                $image = $old_image;
                if (admin_media_has_upload('image_file')) {
                    $new_image = admin_upload_image_file($_FILES['image_file'], 'posts', $post_id, 'image', 'post');
                    if ($new_image !== '') {
                        $image = $new_image;
                    }
                }

                $db->query("UPDATE `" . DBPREFIX . "_posts` SET 
                    title = '{$db->safesql($title)}', 
                    category = '{$db->safesql($category)}', 
                    tech = '{$db->safesql($tech)}', 
                    image = '{$db->safesql($image)}', 
                    text = '{$db->safesql($text)}' 
                    WHERE id = '{$post_id}'");

                if ($new_image !== '') {
                    $new_image = '';
                    admin_delete_uploaded_media($old_image);
                }

                admin_json(['status' => 'success', 'message' => (tr('Статья обновлена!'))]);
            }

            $db->query("INSERT INTO `" . DBPREFIX . "_posts` SET 
                title = '{$db->safesql($title)}', 
                category = '{$db->safesql($category)}', 
                tech = '{$db->safesql($tech)}', 
                image = '{$db->safesql($default_image)}', 
                text = '{$db->safesql($text)}',
                date = '{$_TIME}',
                author_id = '{$_USER['user_id']}'");
            $created_post_id = intval($db->insert_id());

            if (admin_media_has_upload('image_file')) {
                $image = admin_upload_image_file($_FILES['image_file'], 'posts', $created_post_id, 'image', 'post');
                $db->query("UPDATE `" . DBPREFIX . "_posts` SET image = '{$db->safesql($image)}' WHERE id = '{$created_post_id}'");
            }

            admin_json(['status' => 'success', 'message' => (tr('Статья добавлена!'))]);
        } catch (RuntimeException $e) {
            if ($new_image !== '') {
                admin_delete_uploaded_media($new_image);
            }
            if ($created_post_id > 0) {
                $db->query("DELETE FROM `" . DBPREFIX . "_posts` WHERE id = '{$created_post_id}'");
                admin_delete_upload_tree('posts', $created_post_id);
            }

            admin_json(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }
}

if (!function_exists('admin_delete_post')) {
    function admin_delete_post($db) {
        $post_id = intval($_POST['post_id'] ?? 0);
        if ($post_id <= 0) {
            admin_json(['status' => 'error', 'message' => (tr('Некорректный ID!'))]);
        }

        $db->query("DELETE FROM `" . DBPREFIX . "_posts` WHERE id = '{$post_id}'");
        $db->query("DELETE FROM `" . DBPREFIX . "_comments` WHERE post_id = '{$post_id}'");
        admin_delete_upload_tree('posts', $post_id);

        admin_json(['status' => 'success', 'message' => (tr('Статья удалена!'))]);
    }
}

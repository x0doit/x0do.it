<?php
/**
 * Project admin actions.
 */

defined('Just') OR die('Hacking!');

function admin_save_home_projects($db, $time): void {
    $token = $_POST['token'] ?? null;
    if (!is_string($token) || empty($_SESSION['home_projects_token']) || !hash_equals($_SESSION['home_projects_token'], $token)) {
        http_response_code(403);
        admin_json(['status' => 'error', 'message' => tr('Обновите страницу и попробуйте снова.')]);
    }

    try {
        $input = $_POST['project_ids'] ?? null;
        $ids = is_string($input) ? json_decode($input) : null;
        $projects = $db->super_query("SELECT id FROM `" . DBPREFIX . "_projects` ORDER BY id DESC", true);
        $allowed = array_map('intval', array_column($projects, 'id'));
        if (!is_array($ids) || !array_is_list($ids) || count($ids) > count($allowed)) {
            throw new RuntimeException(tr('Обновите страницу и попробуйте снова.'));
        }
        foreach ($ids as $id) {
            if (!is_int($id) || !in_array($id, $allowed, true)) {
                throw new RuntimeException(tr('Обновите страницу и попробуйте снова.'));
            }
        }
        $selected = array_values(array_intersect($allowed, $ids));
        $encoded = json_encode($selected, JSON_THROW_ON_ERROR);
        if (strlen($encoded) > 65535) throw new RuntimeException(tr('Не удалось сохранить настройки.'));
        admin_upsert_site_setting($db, 'home_project_ids', $encoded, $time);
        admin_json(['status' => 'success', 'ids' => $selected, 'message' => tr('Настройки сохранены.')]);
    } catch (Throwable $error) {
        error_log('Home project selection: ' . $error->getMessage());
        http_response_code(422);
        admin_json(['status' => 'error', 'message' => tr('Не удалось сохранить настройки.')]);
    }
}

if (!function_exists('admin_save_project')) {
    function admin_save_project($db) {
        $created_project_id = 0;
        $new_files = [];

        try {
            $project_id = intval($_POST['project_id'] ?? 0);
            $title = textFilter($_POST['title'] ?? '', 200);
            $category = textFilter($_POST['category'] ?? '', 50);
            $descr = textFilter($_POST['descr'] ?? '', 500);
            $full_descr = textFilter($_POST['full_descr'] ?? '', 5000);
            $tech = textFilter($_POST['tech'] ?? '', 250);
            $link = textFilter($_POST['link'] ?? '', 250);

            if (empty($title) || empty($category) || empty($descr)) {
                admin_json(['status' => 'error', 'message' => (tr('Название, категория и краткое описание обязательны!'))]);
            }

            if (empty($link)) {
                $link = '#';
            }

            if ($project_id > 0) {
                $current = $db->super_query("SELECT id, image, gallery FROM `" . DBPREFIX . "_projects` WHERE id = '{$project_id}'");
                if (!$current) {
                    admin_json(['status' => 'error', 'message' => (tr('Проект не найден!'))]);
                }

                $old_image = trim((string)($current['image'] ?? ''));
                $image = $old_image;
                if (admin_media_has_upload('image_file')) {
                    $new_image = admin_upload_image_file($_FILES['image_file'], 'projects', $project_id, 'image', 'project');
                    if ($new_image !== '') {
                        $new_files[] = $new_image;
                        $image = $new_image;
                    }
                }

                $old_gallery = admin_split_media_list($current['gallery'] ?? '');
                $gallery_items = array_key_exists('gallery', $_POST)
                    ? admin_split_media_list($_POST['gallery'] ?? '')
                    : $old_gallery;

                foreach (admin_media_file_items('gallery_files') as $file) {
                    if (intval($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                        continue;
                    }
                    if (count($gallery_items) >= 20) {
                        throw new RuntimeException((tr('В галерею можно добавить до 20 изображений.')));
                    }

                    $uploaded = admin_upload_image_file($file, 'projects', $project_id, 'gallery', 'gallery');
                    if ($uploaded !== '') {
                        $new_files[] = $uploaded;
                        $gallery_items[] = $uploaded;
                    }
                }

                $gallery = admin_join_media_list($gallery_items);

                $db->query("UPDATE `" . DBPREFIX . "_projects` SET 
                    title = '{$db->safesql($title)}', 
                    category = '{$db->safesql($category)}', 
                    descr = '{$db->safesql($descr)}', 
                    full_descr = '{$db->safesql($full_descr)}', 
                    tech = '{$db->safesql($tech)}', 
                    image = '{$db->safesql($image)}', 
                    link = '{$db->safesql($link)}', 
                    gallery = '{$db->safesql($gallery)}'
                    WHERE id = '{$project_id}'");

                $new_files = [];
                if ($old_image !== $image) {
                    admin_delete_uploaded_media($old_image);
                }
                foreach (array_diff($old_gallery, $gallery_items) as $old_item) {
                    admin_delete_uploaded_media($old_item);
                }

                admin_json(['status' => 'success', 'message' => (tr('Проект обновлен!'))]);
            }

            if (!admin_media_has_upload('image_file')) {
                admin_json(['status' => 'error', 'message' => (tr('Выберите изображение проекта с компьютера.'))]);
            }

            $db->query("INSERT INTO `" . DBPREFIX . "_projects` SET 
                title = '{$db->safesql($title)}', 
                category = '{$db->safesql($category)}', 
                descr = '{$db->safesql($descr)}', 
                full_descr = '{$db->safesql($full_descr)}', 
                tech = '{$db->safesql($tech)}', 
                image = '', 
                link = '{$db->safesql($link)}', 
                gallery = ''");
            $created_project_id = intval($db->insert_id());

            $image = admin_upload_image_file($_FILES['image_file'], 'projects', $created_project_id, 'image', 'project');
            $gallery_items = [];

            foreach (admin_media_file_items('gallery_files') as $file) {
                if (intval($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                if (count($gallery_items) >= 20) {
                    throw new RuntimeException((tr('В галерею можно добавить до 20 изображений.')));
                }

                $uploaded = admin_upload_image_file($file, 'projects', $created_project_id, 'gallery', 'gallery');
                if ($uploaded !== '') {
                    $gallery_items[] = $uploaded;
                }
            }

            $gallery = admin_join_media_list($gallery_items);
            $db->query("UPDATE `" . DBPREFIX . "_projects` SET 
                image = '{$db->safesql($image)}', 
                gallery = '{$db->safesql($gallery)}'
                WHERE id = '{$created_project_id}'");

            admin_json(['status' => 'success', 'message' => (tr('Проект добавлен!'))]);
        } catch (RuntimeException $e) {
            foreach ($new_files as $file) {
                admin_delete_uploaded_media($file);
            }
            if ($created_project_id > 0) {
                $db->query("DELETE FROM `" . DBPREFIX . "_projects` WHERE id = '{$created_project_id}'");
                admin_delete_upload_tree('projects', $created_project_id);
            }

            admin_json(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }
}

if (!function_exists('admin_delete_project')) {
    function admin_delete_project($db) {
        $project_id = intval($_POST['project_id'] ?? 0);
        if ($project_id <= 0) {
            admin_json(['status' => 'error', 'message' => (tr('Некорректный ID!'))]);
        }

        $db->query("DELETE FROM `" . DBPREFIX . "_projects` WHERE id = '{$project_id}'");
        admin_delete_upload_tree('projects', $project_id);

        admin_json(['status' => 'success', 'message' => (tr('Проект удален!'))]);
    }
}

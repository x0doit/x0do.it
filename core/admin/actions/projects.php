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
        $new_files = [];
        $project_id = (int)($_POST['project_id'] ?? 0);
        $editing = $project_id > 0;
        $files = array_values(array_filter(admin_media_file_items('gallery_files'),
            static fn($file) => (int)$file['error'] !== UPLOAD_ERR_NO_FILE));
        // PHP can silently discard uploads beyond max_file_uploads.
        if (isset($_POST['expected_gallery_count']) && (string)count($files) !== $_POST['expected_gallery_count']) {
            admin_json(['status' => 'error', 'message' => tr('Сервер принял не все изображения. Попробуйте загрузить меньше файлов.')]);
        }

        $title = textFilter($_POST['title'] ?? '', 200);
        $category = textFilter($_POST['category'] ?? '', 50);
        $descr = textFilter($_POST['descr'] ?? '', 500);
        $full_descr = textFilter(str_replace("\r\n", "\n", $_POST['full_descr'] ?? ''), 5000);
        $tech = textFilter($_POST['tech'] ?? '', 250);
        $link = textFilter($_POST['link'] ?? '', 250) ?: '#';
        if (empty($title) || empty($category) || empty($descr)) {
            admin_json(['status' => 'error', 'message' => tr('Название, категория и краткое описание обязательны!')]);
        }
        if (!$editing && !admin_media_has_upload('image_file')) {
            admin_json(['status' => 'error', 'message' => tr('Выберите изображение проекта с компьютера.')]);
        }

        $table = "`" . DBPREFIX . "_projects`";
        $fields = "title = '{$db->safesql($title)}', category = '{$db->safesql($category)}',
            descr = '{$db->safesql($descr)}', full_descr = '{$db->safesql($full_descr)}',
            tech = '{$db->safesql($tech)}', link = '{$db->safesql($link)}'";
        $old_image = '';
        $old_gallery = [];
        $gallery_items = [];
        $db->query('START TRANSACTION');
        try {
            if ($editing) {
                $current = $db->super_query("SELECT image, gallery FROM $table WHERE id = $project_id FOR UPDATE");
                if (!$current) {
                    throw new RuntimeException(tr('Проект не найден!'));
                }
                $old_image = (string)$current['image'];
                $old_gallery = admin_split_media_list($current['gallery']);
                if (isset($_POST['original_gallery']) && admin_split_media_list($_POST['original_gallery']) !== $old_gallery) {
                    throw new RuntimeException(tr('Обновите страницу и попробуйте снова.'));
                }
                $gallery_items = isset($_POST['gallery']) ? admin_split_media_list($_POST['gallery']) : $old_gallery;
                if (array_diff($gallery_items, $old_gallery)) {
                    throw new RuntimeException(tr('Обновите страницу и попробуйте снова.'));
                }
            } else {
                $db->query("INSERT INTO $table SET $fields, image = '', gallery = ''");
                $project_id = (int)$db->insert_id();
            }

            $image = $old_image;
            if (admin_media_has_upload('image_file')) {
                $image = admin_upload_image_file($_FILES['image_file'], 'projects', $project_id, 'image', 'project');
                $new_files[] = $image;
            }
            foreach ($files as $file) {
                $uploaded = admin_upload_image_file($file, 'projects', $project_id, 'gallery', 'gallery');
                $new_files[] = $uploaded;
                $gallery_items[] = $uploaded;
            }

            $gallery = admin_join_media_list($gallery_items);
            $db->query("UPDATE $table SET $fields, image = '{$db->safesql($image)}',
                gallery = '{$db->safesql($gallery)}' WHERE id = $project_id");
            $db->query('COMMIT');
        } catch (Throwable $e) {
            $db->query('ROLLBACK');
            foreach ($new_files as $file) {
                admin_delete_uploaded_media($file);
            }
            $message = get_class($e) === RuntimeException::class ? $e->getMessage() : tr('Не удалось сохранить проект.');
            admin_json(['status' => 'error', 'message' => $message]);
        }

        // Never remove existing media until its replacement has committed.
        if ($old_image !== $image) {
            admin_delete_uploaded_media($old_image);
        }
        foreach (array_diff($old_gallery, $gallery_items) as $old_item) {
            admin_delete_uploaded_media($old_item);
        }
        admin_json([
            'status' => 'success',
            'message' => $editing ? tr('Проект обновлен!') : tr('Проект добавлен!'),
            'project_id' => $project_id,
            'gallery' => $gallery,
            'image' => $image,
            'accepted' => count($files),
        ]);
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

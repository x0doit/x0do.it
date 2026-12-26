<?php
/**
 * Shared admin media upload helpers.
 */

defined('Just') OR die('Hacking!');

if (!function_exists('admin_media_has_upload')) {
    function admin_media_has_upload($field) {
        if (empty($_FILES[$field])) {
            return false;
        }

        $errors = $_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE;
        if (is_array($errors)) {
            foreach ($errors as $error) {
                if (intval($error) !== UPLOAD_ERR_NO_FILE) {
                    return true;
                }
            }
            return false;
        }

        return intval($errors) !== UPLOAD_ERR_NO_FILE;
    }
}

if (!function_exists('admin_media_file_items')) {
    function admin_media_file_items($field) {
        if (empty($_FILES[$field])) {
            return [];
        }

        $file = $_FILES[$field];
        if (!is_array($file['name'])) {
            return [$file];
        }

        $items = [];
        foreach ($file['name'] as $index => $name) {
            $items[] = [
                'name' => $name,
                'type' => $file['type'][$index] ?? '',
                'tmp_name' => $file['tmp_name'][$index] ?? '',
                'error' => $file['error'][$index] ?? UPLOAD_ERR_NO_FILE,
                'size' => $file['size'][$index] ?? 0,
            ];
        }

        return $items;
    }
}

if (!function_exists('admin_media_detect_mime')) {
    function admin_media_detect_mime($tmp_name) {
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $mime = finfo_file($finfo, $tmp_name);
                finfo_close($finfo);
                if ($mime) {
                    return $mime;
                }
            }
        }

        return function_exists('mime_content_type') ? mime_content_type($tmp_name) : '';
    }
}

if (!function_exists('admin_media_random_name')) {
    function admin_media_random_name($prefix, $extension) {
        try {
            $token = bin2hex(random_bytes(8));
        } catch (Exception $e) {
            $token = md5(uniqid('', true));
        }

        return $prefix . '_' . date('Ymd_His') . '_' . $token . '.' . $extension;
    }
}

if (!function_exists('admin_upload_image_file')) {
    function admin_upload_image_file($file, $entity, $entity_id, $bucket, $prefix = 'image') {
        $error = intval($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error === UPLOAD_ERR_NO_FILE) {
            return '';
        }
        if ($error !== UPLOAD_ERR_OK) {
            throw new RuntimeException((tr('Файл не удалось загрузить. Попробуйте выбрать его заново.')));
        }

        $tmp_name = (string)($file['tmp_name'] ?? '');
        if ($tmp_name === '' || !is_uploaded_file($tmp_name)) {
            throw new RuntimeException((tr('Файл не прошел проверку загрузки.')));
        }

        $max_size = 10 * 1024 * 1024;
        if (intval($file['size'] ?? 0) > $max_size) {
            throw new RuntimeException((tr('Изображение должно быть не больше 10 МБ.')));
        }

        $mime = admin_media_detect_mime($tmp_name);
        $extensions = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
            'image/x-icon' => 'ico',
            'image/vnd.microsoft.icon' => 'ico',
        ];

        if (!isset($extensions[$mime])) {
            throw new RuntimeException((tr('Можно загружать только JPG, PNG, WEBP или GIF.')));
        }

        if ($extensions[$mime] !== 'ico' && @getimagesize($tmp_name) === false) {
            throw new RuntimeException((tr('Файл не похож на корректное изображение.')));
        }

        $entity_id = intval($entity_id);
        $allowed_buckets = [
            'posts' => ['image'],
            'projects' => ['image', 'gallery'],
            'settings' => ['logo', 'favicon', 'apple', 'og'],
            'owner' => ['avatar'],
        ];
        if ($entity_id <= 0 || !isset($allowed_buckets[$entity]) || !in_array($bucket, $allowed_buckets[$entity], true)) {
            throw new RuntimeException((tr('Некорректная папка для загрузки.')));
        }

        $relative_dir = '/uploads/' . $entity . '/' . $entity_id . '/' . $bucket;
        $absolute_dir = ROOT_DIR . $relative_dir;
        if (!is_dir($absolute_dir) && !mkdir($absolute_dir, 0755, true)) {
            throw new RuntimeException((tr('Не удалось создать папку для загрузки.')));
        }

        $filename = admin_media_random_name($prefix, $extensions[$mime]);
        $absolute_path = $absolute_dir . '/' . $filename;

        if (!move_uploaded_file($tmp_name, $absolute_path)) {
            throw new RuntimeException((tr('Не удалось сохранить загруженный файл.')));
        }

        @chmod($absolute_path, 0644);

        return $relative_dir . '/' . $filename;
    }
}

if (!function_exists('admin_split_media_list')) {
    function admin_split_media_list($value) {
        $value = (string)$value;
        $chunks = preg_split('/[\r\n,]+/', $value) ?: [];
        $items = [];

        foreach ($chunks as $chunk) {
            $media = trim(strip_tags($chunk));
            if ($media === '') {
                continue;
            }

            if (!preg_match('#^(https?://|/uploads/)#i', $media)) {
                continue;
            }

            $items[] = $media;
        }

        return array_values(array_unique($items));
    }
}

if (!function_exists('admin_join_media_list')) {
    function admin_join_media_list(array $items) {
        $safe = [];
        foreach ($items as $item) {
            $item = trim((string)$item);
            if ($item !== '') {
                $safe[] = $item;
            }
        }

        $gallery = implode(',', array_values(array_unique($safe)));
        // MySQL TEXT is limited in bytes, not in characters or image count.
        if (strlen($gallery) > 65535) {
            throw new RuntimeException(tr('Список изображений слишком большой. Уберите часть файлов.'));
        }
        return $gallery;
    }
}

if (!function_exists('admin_delete_uploaded_media')) {
    function admin_delete_uploaded_media($public_path) {
        $path = parse_url(html_entity_decode((string)$public_path, ENT_QUOTES, 'UTF-8'), PHP_URL_PATH);
        if (!$path || !preg_match('#^/uploads/(posts|projects|settings|owner)/[0-9]+/(image|gallery|logo|favicon|apple|og|avatar)/[^/]+$#', $path)) {
            return;
        }

        $uploads_root = realpath(ROOT_DIR . '/uploads');
        $absolute = realpath(ROOT_DIR . $path);
        if (!$uploads_root || !$absolute || strpos($absolute, $uploads_root . DIRECTORY_SEPARATOR) !== 0) {
            return;
        }

        if (is_file($absolute)) {
            @unlink($absolute);
        }
    }
}

if (!function_exists('admin_delete_upload_tree')) {
    function admin_delete_upload_tree($entity, $entity_id) {
        $entity_id = intval($entity_id);
        if ($entity_id <= 0 || !in_array($entity, ['posts', 'projects', 'settings', 'owner'], true)) {
            return;
        }

        $uploads_root = realpath(ROOT_DIR . '/uploads');
        $target = ROOT_DIR . '/uploads/' . $entity . '/' . $entity_id;
        $real_target = realpath($target);
        if (!$uploads_root || !$real_target || strpos($real_target, $uploads_root . DIRECTORY_SEPARATOR) !== 0) {
            return;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($real_target, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($iterator as $item) {
            if ($item->isDir()) {
                @rmdir($item->getPathname());
            } else {
                @unlink($item->getPathname());
            }
        }

        @rmdir($real_target);
    }
}

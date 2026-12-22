<?php
/**
 * Author: github x0doit
 */

defined('Just') OR die('Hacking!');

$user_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($user_id <= 0 && $_LOGIN) {
    $user_id = $_USER['user_id'];
}

if ($user_id <= 0) {
    header('Location: /login');
    exit;
}

// Запрос информации о профиле
$profile = $db->super_query("SELECT * FROM `" . DBPREFIX . "_accounts` WHERE user_id = '{$user_id}'");

if (!$profile) {
    header('Location: /');
    exit;
}

$_TITLE = $profile['name'] . ' ' . $profile['lastname'] . ' (@' . $profile['alias'] . (tr(') | Профиль пользователя'));

// Определение роли
$role = (tr('Пользователь'));
if (intval($profile['groups']) === 7) {
    $role = (tr('Администратор'));
}

$avatar = user_avatar_url($profile['user_id'], $profile['photo'] ?? '', 100);
$reg_date = date('d.m.Y', $profile['reg_date']);

// Загрузка аватарки и рендеринг формы редактирования (если это свой профиль)
$is_own = ($_LOGIN && $_USER['user_id'] === $profile['user_id']);

// Обработка загрузки аватарки через AJAX POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['act']) && $_GET['act'] === 'upload_avatar' && $is_own) {
    header('Content-Type: application/json; charset=utf-8');

    if (!empty($_FILES['avatar']) && is_uploaded_file($_FILES['avatar']['tmp_name'])) {
        $allowed_mime = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        $mime = @mime_content_type($_FILES['avatar']['tmp_name']);
        
        if (!in_array($mime, $allowed_mime, true)) {
            echo json_encode(['status' => 'error', 'message' => (tr('Неподдерживаемый формат изображения!'))]);
            exit;
        }

        if ($_FILES['avatar']['size'] > 5 * 1024 * 1024) {
            echo json_encode(['status' => 'error', 'message' => (tr('Размер файла не должен превышать 5 МБ!'))]);
            exit;
        }

        $upload_dir = ROOT_DIR . '/uploads/accounts/';
        @mkdir($upload_dir . $user_id, 0777, true);
        @mkdir($upload_dir . $user_id . '/photo', 0777, true);

        $ext = ($mime === 'image/png') ? 'png' : (($mime === 'image/webp') ? 'webp' : (($mime === 'image/gif') ? 'gif' : 'jpg'));
        $fname = 'ava_' . $user_id . '_' . substr(md5($user_id . time()), 0, 8) . '.' . $ext;
        $dst = $upload_dir . $user_id . '/photo/' . $fname;

        if (@move_uploaded_file($_FILES['avatar']['tmp_name'], $dst)) {
            @chmod($dst, 0644);

            // Ресайзим аватарки 50x50 и 100x100 с помощью GD
            $make_thumb = function($src_path, $dst_path, $size) use ($mime) {
                $info = @getimagesize($src_path);
                if (!$info) return false;
                list($sw, $sh) = $info;
                switch ($mime) {
                    case 'image/png':  $src = @imagecreatefrompng($src_path);  break;
                    case 'image/webp': $src = @imagecreatefromwebp($src_path); break;
                    case 'image/gif':  $src = @imagecreatefromgif($src_path);  break;
                    default:           $src = @imagecreatefromjpeg($src_path); break;
                }
                if (!$src) return false;
                $side = min($sw, $sh);
                $sx = (int)(($sw - $side) / 2);
                $sy = (int)(($sh - $side) / 2);
                $thumb = imagecreatetruecolor($size, $size);
                if (in_array($mime, ['image/png', 'image/webp', 'image/gif'], true)) {
                    imagealphablending($thumb, false);
                    imagesavealpha($thumb, true);
                    $transparent = imagecolorallocatealpha($thumb, 0, 0, 0, 127);
                    imagefilledrectangle($thumb, 0, 0, $size, $size, $transparent);
                }
                imagecopyresampled($thumb, $src, 0, 0, $sx, $sy, $size, $size, $side, $side);
                $ok = false;
                switch ($mime) {
                    case 'image/png':  $ok = @imagepng($thumb,  $dst_path, 8); break;
                    case 'image/webp': $ok = @imagewebp($thumb, $dst_path, 92); break;
                    case 'image/gif':  $ok = @imagegif($thumb,  $dst_path); break;
                    default:           $ok = @imagejpeg($thumb, $dst_path, 92); break;
                }
                imagedestroy($src);
                imagedestroy($thumb);
                if ($ok) @chmod($dst_path, 0644);
                return $ok;
            };

            $make_thumb($dst, $upload_dir . $user_id . '/photo/50_' . $fname, 50);
            $make_thumb($dst, $upload_dir . $user_id . '/photo/100_' . $fname, 100);

            // Сохраняем имя файла
            $db->query("UPDATE `" . DBPREFIX . "_accounts` SET photo = '{$fname}' WHERE user_id = '{$user_id}'");

            echo json_encode(['status' => 'success', 'avatar_url' => user_avatar_url($user_id, $fname, 100)]);
            exit;
        } else {
            echo json_encode(['status' => 'error', 'message' => (tr('Не удалось сохранить загруженный файл!'))]);
            exit;
        }
    }

    echo json_encode(['status' => 'error', 'message' => (tr('Файл не был передан!'))]);
    exit;
}

$tpl->set('profile', [
    '{user-id}' => $profile['user_id'],
    '{name}' => htmlspecialchars($profile['name'], ENT_QUOTES, 'UTF-8'),
    '{lastname}' => htmlspecialchars($profile['lastname'], ENT_QUOTES, 'UTF-8'),
    '{alias}' => htmlspecialchars($profile['alias'], ENT_QUOTES, 'UTF-8'),
    '{role}' => $role,
    '{avatar}' => $avatar,
    '{reg-date}' => $reg_date
], [
    'own' => $is_own
], 'content');
?>

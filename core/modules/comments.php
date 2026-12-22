<?php
/**
 * Author: github x0doit
 */

defined('Just') OR die('Hacking!');

header('Content-Type: application/json; charset=utf-8');

$act = isset($_GET['act']) ? htmlspecialchars($_GET['act'], ENT_QUOTES, 'UTF-8') : '';
$edit_window = 2 * 60 * 60;

function comments_json($payload) {
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function comments_clean_text($text, $limit = 1000) {
    $text = trim(strip_tags((string)$text));
    if ($limit > 0) {
        $text = mb_substr($text, 0, $limit, 'UTF-8');
    }
    return $text;
}

function comments_short_text($text, $limit = 140) {
    $text = trim(strip_tags((string)$text));
    if (mb_strlen($text, 'UTF-8') > $limit) {
        $text = mb_substr($text, 0, $limit - 1, 'UTF-8') . '…';
    }
    return $text;
}

function comments_reply_to_payload($parent_id) {
    global $db, $config;

    $parent_id = intval($parent_id);
    if ($parent_id <= 0) {
        return null;
    }

    $parent = $db->super_query("SELECT c.id, c.text, c.deleted_at, c.user_id, a.name, a.lastname, a.alias, a.photo
        FROM `" . DBPREFIX . "_comments` c
        LEFT JOIN `" . DBPREFIX . "_accounts` a ON c.user_id = a.user_id
        WHERE c.id = '{$parent_id}'");

    if (!$parent) {
        return null;
    }

    $name = trim(($parent['name'] ?? '') . ' ' . ($parent['lastname'] ?? ''));
    if ($name === '') {
        $name = (tr('Пользователь'));
    }

    $text = intval($parent['deleted_at'] ?? 0) > 0
        ? (tr('Комментарий удален'))
        : comments_short_text($parent['text'] ?? '');

    $photo = user_avatar_url($parent['user_id'] ?? 0, $parent['photo'] ?? '', 50);

    return [
        'id' => intval($parent['id']),
        'name' => htmlspecialchars($name, ENT_QUOTES, 'UTF-8'),
        'alias' => htmlspecialchars($parent['alias'] ?? '', ENT_QUOTES, 'UTF-8'),
        'photo' => $photo,
        'text' => htmlspecialchars($text, ENT_QUOTES, 'UTF-8'),
        'deleted' => intval($parent['deleted_at'] ?? 0) > 0,
    ];
}

function comments_user_can_edit($comment) {
    global $_LOGIN, $_USER, $_TIME, $edit_window;

    return $_LOGIN
        && intval($comment['deleted_at'] ?? 0) === 0
        && intval($comment['user_id']) === intval($_USER['user_id'])
        && ($_TIME - intval($comment['date'])) <= $edit_window;
}

function comments_user_can_delete($comment) {
    global $_LOGIN, $_USER;

    if (!$_LOGIN || intval($comment['deleted_at'] ?? 0) > 0) {
        return false;
    }

    return intval($comment['user_id']) === intval($_USER['user_id']) || intval($_USER['groups']) === 7;
}

function comments_row_payload($comment) {
    global $config;

    $is_deleted = intval($comment['deleted_at'] ?? 0) > 0;
    $name = trim(($comment['name'] ?? '') . ' ' . ($comment['lastname'] ?? ''));
    if ($name === '') {
        $name = (tr('Пользователь'));
    }

    $photo = user_avatar_url($comment['user_id'] ?? 0, $comment['photo'] ?? '', 50);

    return [
        'id' => intval($comment['id']),
        'post_id' => intval($comment['post_id']),
        'parent_id' => intval($comment['parent_id'] ?? 0),
        'reply_to' => comments_reply_to_payload($comment['parent_id'] ?? 0),
        'user_id' => intval($comment['user_id']),
        'text' => $is_deleted
            ? (tr('Комментарий удален'))
            : nl2br(htmlspecialchars($comment['text'], ENT_QUOTES, 'UTF-8')),
        'date' => realTime(intval($comment['date'])),
        'edited_at' => intval($comment['edited_at'] ?? 0),
        'edited_label' => intval($comment['edited_at'] ?? 0) > 0 ? (tr('изменено') . ' ') . realTime(intval($comment['edited_at'])) : '',
        'deleted' => $is_deleted,
        'name' => htmlspecialchars($name, ENT_QUOTES, 'UTF-8'),
        'alias' => htmlspecialchars($comment['alias'] ?? '', ENT_QUOTES, 'UTF-8'),
        'photo' => $photo,
        'can_edit' => comments_user_can_edit($comment),
        'can_delete' => comments_user_can_delete($comment),
        'permissions_known' => true,
    ];
}

function comments_fetch_row($comment_id) {
    global $db;

    $comment_id = intval($comment_id);
    return $db->super_query("SELECT c.*, a.name, a.lastname, a.alias, a.photo
        FROM `" . DBPREFIX . "_comments` c
        LEFT JOIN `" . DBPREFIX . "_accounts` a ON c.user_id = a.user_id
        WHERE c.id = '{$comment_id}'");
}

function comments_fetch_rows($post_id, $comment_ids, $latest_comment_id = 0) {
    global $db;

    $post_id = intval($post_id);
    $ids = array_values(array_unique(array_filter(array_map('intval', (array)$comment_ids))));
    $ids = array_slice($ids, 0, 120);
    $latest_comment_id = intval($latest_comment_id);

    if ($post_id <= 0) {
        return [];
    }

    $filters = [];
    if (count($ids) > 0) {
        $filters[] = 'c.id IN (' . implode(',', $ids) . ')';
    }
    if ($latest_comment_id > 0) {
        $filters[] = "c.id > '{$latest_comment_id}'";
    }
    if (!$filters) {
        $filters[] = 'c.id > 0';
    }

    $filter_sql = implode(' OR ', $filters);
    return $db->super_query("SELECT c.*, a.name, a.lastname, a.alias, a.photo
        FROM `" . DBPREFIX . "_comments` c
        LEFT JOIN `" . DBPREFIX . "_accounts` a ON c.user_id = a.user_id
        WHERE c.post_id = '{$post_id}' AND ({$filter_sql})
        ORDER BY c.date ASC
        LIMIT 180", true);
}

if (!in_array($act, ['add', 'edit', 'delete', 'sync'], true)) {
    comments_json(['status' => 'error', 'message' => (tr('Некорректный запрос!'))]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    comments_json(['status' => 'error', 'message' => (tr('Метод запроса не поддерживается!'))]);
}

if ($act === 'sync') {
    $post_id = intval($_POST['post_id'] ?? 0);
    $raw_ids = preg_split('/[,\s]+/', (string)($_POST['comment_ids'] ?? ''), -1, PREG_SPLIT_NO_EMPTY);
    $latest_comment_id = intval($_POST['latest_comment_id'] ?? 0);
    $rows = comments_fetch_rows($post_id, $raw_ids, $latest_comment_id);
    $comments = [];

    if (is_array($rows)) {
        foreach ($rows as $row) {
            $comments[] = comments_row_payload($row);
        }
    }

    comments_json([
        'status' => 'success',
        'comments' => $comments,
    ]);
}

if (!$_LOGIN) {
    comments_json(['status' => 'error', 'message' => (tr('Для работы с комментариями необходимо авторизоваться!'))]);
}

if ($act === 'add') {
    $post_id = intval($_POST['post_id'] ?? 0);
    $parent_id = intval($_POST['parent_id'] ?? 0);
    $text = comments_clean_text($_POST['text'] ?? '', 1000);

    if ($post_id <= 0) {
        comments_json(['status' => 'error', 'message' => (tr('Неверный идентификатор статьи!'))]);
    }

    if ($text === '') {
        comments_json(['status' => 'error', 'message' => (tr('Текст комментария не может быть пустым!'))]);
    }

    $post = $db->super_query("SELECT id FROM `" . DBPREFIX . "_posts` WHERE id = '{$post_id}'");
    if (!$post) {
        comments_json(['status' => 'error', 'message' => (tr('Статья не найдена!'))]);
    }

    if ($parent_id > 0) {
        $parent = $db->super_query("SELECT id, post_id, deleted_at FROM `" . DBPREFIX . "_comments` WHERE id = '{$parent_id}'");
        if (!$parent || intval($parent['post_id']) !== $post_id || intval($parent['deleted_at'] ?? 0) > 0) {
            comments_json(['status' => 'error', 'message' => (tr('Комментарий для ответа не найден!'))]);
        }
    }

    $db->query("INSERT INTO `" . DBPREFIX . "_comments` SET
        post_id = '{$post_id}',
        parent_id = '{$parent_id}',
        text = '{$db->safesql($text)}',
        date = '{$_TIME}',
        edited_at = '0',
        deleted_at = '0',
        deleted_by = '0',
        user_id = '{$_USER['user_id']}'");

    $comment_id = intval($db->insert_id());
    $comment = comments_fetch_row($comment_id);

    comments_json([
        'status' => 'success',
        'comment' => comments_row_payload($comment),
    ]);
}

if ($act === 'edit') {
    $comment_id = intval($_POST['comment_id'] ?? 0);
    $text = comments_clean_text($_POST['text'] ?? '', 1000);

    if ($comment_id <= 0 || $text === '') {
        comments_json(['status' => 'error', 'message' => (tr('Некорректные данные комментария!'))]);
    }

    $comment = comments_fetch_row($comment_id);
    if (!$comment) {
        comments_json(['status' => 'error', 'message' => (tr('Комментарий не найден!'))]);
    }

    if (!comments_user_can_edit($comment)) {
        comments_json(['status' => 'error', 'message' => (tr('Редактирование доступно только автору в течение 2 часов.'))]);
    }

    $db->query("UPDATE `" . DBPREFIX . "_comments` SET
        text = '{$db->safesql($text)}',
        edited_at = '{$_TIME}'
        WHERE id = '{$comment_id}'");

    comments_json([
        'status' => 'success',
        'comment' => comments_row_payload(comments_fetch_row($comment_id)),
    ]);
}

if ($act === 'delete') {
    $comment_id = intval($_POST['comment_id'] ?? 0);

    if ($comment_id <= 0) {
        comments_json(['status' => 'error', 'message' => (tr('Некорректный идентификатор комментария!'))]);
    }

    $comment = comments_fetch_row($comment_id);
    if (!$comment) {
        comments_json(['status' => 'error', 'message' => (tr('Комментарий не найден!'))]);
    }

    if (!comments_user_can_delete($comment)) {
        comments_json(['status' => 'error', 'message' => (tr('У вас нет прав на удаление этого комментария.'))]);
    }

    $db->query("UPDATE `" . DBPREFIX . "_comments` SET
        deleted_at = '{$_TIME}',
        deleted_by = '{$_USER['user_id']}'
        WHERE id = '{$comment_id}'");

    comments_json([
        'status' => 'success',
        'comment' => comments_row_payload(comments_fetch_row($comment_id)),
    ]);
}
?>

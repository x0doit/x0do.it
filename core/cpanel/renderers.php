<?php
/**
 * Cpanel table and card renderers.
 */

defined('Just') OR die('Hacking!');

if (!function_exists('cpanel_posts_rows')) {
    function cpanel_posts_rows($posts) {
        if (!$posts) {
            return cpanel_empty_row(5, (tr('Публикаций пока нет.')));
        }

        $html = '';
        foreach ($posts as $post) {
            $id = intval($post['id']);
            $html .= cpanel_tpl('rows/post', [
                '{id}' => $id,
                '{title}' => cpanel_e($post['title']),
                '{category}' => cpanel_e($post['category']),
                '{date}' => cpanel_date($post['date']),
            ]);
        }

        return $html;
    }
}

if (!function_exists('cpanel_posts_feed')) {
    function cpanel_posts_feed($posts) {
        if (!$posts) {
            return cpanel_tpl('empty_state', [
                '{text}' => (tr('Публикаций пока нет.')),
            ]);
        }

        $html = '';
        foreach ($posts as $post) {
            $id = intval($post['id']);
            $html .= cpanel_tpl('feeds/post', [
                '{id}' => $id,
                '{title}' => cpanel_e($post['title']),
                '{category}' => cpanel_e($post['category']),
                '{date}' => cpanel_date($post['date']),
            ]);
        }

        return $html;
    }
}

if (!function_exists('cpanel_projects_rows')) {
    function cpanel_projects_rows($projects) {
        if (!$projects) {
            return cpanel_empty_row(6, (tr('Проектов пока нет.')));
        }

        $selected = array_fill_keys(site_home_project_ids($projects), true);
        $html = '';
        foreach ($projects as $project) {
            $id = intval($project['id']);
            $html .= cpanel_tpl('rows/project', [
                '{id}' => $id,
                '{title}' => cpanel_e($project['title']),
                '{category}' => cpanel_e($project['category']),
                '{tech}' => cpanel_e(cpanel_short($project['tech'], 72)),
                '{home-checked}' => isset($selected[$id]) ? 'checked' : '',
            ]);
        }

        return $html;
    }
}

if (!function_exists('cpanel_users_rows')) {
    function cpanel_users_rows($users, $current_user_id) {
        if (!$users) {
            return cpanel_empty_row(6, (tr('Пользователей пока нет.')));
        }

        $html = '';
        foreach ($users as $user) {
            $id = intval($user['user_id']);
            $is_admin = intval($user['groups']) === 7;
            $is_banned = intval($user['banned']) === 1;
            $full_name = trim($user['name'] . ' ' . $user['lastname']);
            $role_label = $id === 1 ? (tr('Владелец')) : ($is_admin ? (tr('Админ')) : (tr('Пользователь')));
            $status_label = $is_banned ? (tr('Заблокирован')) : (tr('Активен'));
            $status_class = $is_banned ? 'danger' : 'success';

            if ($id === intval($current_user_id)) {
                $actions = ('<span class="cpanel-muted">' . tr_html('Текущий аккаунт') . '</span>');
            } elseif ($id === 1) {
                $actions = '';
            } else {
                $next_group = $is_admin ? 1 : 7;
                $role_title = $is_admin ? (tr('Снять админку')) : (tr('Сделать админом'));
                $ban_title = $is_banned ? (tr('Разблокировать')) : (tr('Заблокировать'));
                $actions = '
                    <button type="button" class="cpanel-small-btn" data-cpanel-action="change-role" data-cpanel-id="' . $id . '" data-cpanel-group-id="' . $next_group . '"><i class="fas fa-user-shield"></i><span>' . $role_title . '</span></button>
                    <button type="button" class="cpanel-small-btn ' . ($is_banned ? 'success' : 'danger') . '" id="ban-btn-' . $id . '" data-cpanel-action="toggle-ban" data-cpanel-id="' . $id . '"><i class="fas fa-ban"></i><span>' . $ban_title . '</span></button>';
            }

            $html .= cpanel_tpl('rows/user', [
                '{id}' => $id,
                '{name}' => cpanel_e($full_name !== '' ? $full_name : (tr('Без имени'))),
                '{alias}' => cpanel_e($user['alias']),
                '{email}' => cpanel_e($user['email']),
                '{role}' => cpanel_e($role_label),
                '{status}' => cpanel_e($status_label),
                '{status_class}' => cpanel_e($status_class),
                '{actions}' => $actions,
            ]);
        }

        return $html;
    }
}

if (!function_exists('cpanel_users_feed')) {
    function cpanel_users_feed($users) {
        if (!$users) {
            return cpanel_tpl('empty_state', [
                '{text}' => (tr('Пользователей пока нет.')),
            ]);
        }

        $html = '';
        foreach ($users as $user) {
            $id = intval($user['user_id']);
            $is_banned = intval($user['banned']) === 1;
            $full_name = trim($user['name'] . ' ' . $user['lastname']);
            $status_label = $is_banned ? (tr('Заблокирован')) : (tr('Активен'));
            $status_class = $is_banned ? 'danger' : 'success';

            $html .= cpanel_tpl('feeds/user', [
                '{id}' => $id,
                '{name}' => cpanel_e($full_name !== '' ? $full_name : (tr('Без имени'))),
                '{alias}' => cpanel_e($user['alias']),
                '{email}' => cpanel_e($user['email']),
                '{status}' => cpanel_e($status_label),
                '{status_class}' => cpanel_e($status_class),
            ]);
        }

        return $html;
    }
}

if (!function_exists('cpanel_messages_cards')) {
    function cpanel_messages_cards($messages) {
        if (!$messages) {
            return cpanel_tpl('empty_state', [
                '{text}' => (tr('Сообщений из контактной формы пока нет.')),
            ]);
        }

        $items = '';
        foreach ($messages as $message) {
            $id = intval($message['id']);
            $items .= cpanel_tpl('rows/message_card', [
                '{id}' => $id,
                '{name}' => cpanel_e($message['name']),
                '{email}' => cpanel_e($message['email']),
                '{date}' => cpanel_date($message['date']),
                '{message}' => nl2br(cpanel_e($message['message'])),
            ]);
        }

        return cpanel_tpl('message_list', [
            '{items}' => $items,
        ]);
    }
}

if (!function_exists('cpanel_comments_rows')) {
    function cpanel_comments_rows($comments, $compact = false) {
        if (!$comments) {
            return cpanel_empty_row($compact ? 5 : 7, (tr('Комментариев пока нет.')));
        }

        $html = '';
        foreach ($comments as $comment) {
            $id = intval($comment['id']);
            $post_id = intval($comment['post_id']);
            $author = trim($comment['name'] . ' ' . $comment['lastname']);
            $is_deleted = intval($comment['deleted_at'] ?? 0) > 0;
            $row_class = $is_deleted ? ' class="is-muted"' : '';
            $status = $is_deleted
                ? ('<span class="cpanel-pill danger">' . tr_html('Скрыт') . '</span>')
                : ('<span class="cpanel-pill success">' . tr_html('Активен') . '</span>');
            $actions = $is_deleted
                ? '<button type="button" class="cpanel-small-btn success" data-cpanel-action="moderate-comment" data-cpanel-id="' . $id . '" data-cpanel-post-id="' . $post_id . ('" data-cpanel-moderation-action="restore_comment"><i class="fas fa-undo"></i><span>' . tr_html('Восстановить') . '</span></button>')
                : '<button type="button" class="cpanel-small-btn danger" data-cpanel-action="moderate-comment" data-cpanel-id="' . $id . '" data-cpanel-post-id="' . $post_id . ('" data-cpanel-moderation-action="delete_comment"><i class="fas fa-eye-slash"></i><span>' . tr_html('Скрыть') . '</span></button>');
            $text = $is_deleted ? (tr('Комментарий скрыт')) : cpanel_short($comment['text'], $compact ? 96 : 150);

            $row = [
                '{row_class}' => $row_class,
                '{id}' => $id,
                '{author}' => cpanel_e($author !== '' ? $author : (tr('Пользователь'))),
                '{alias}' => cpanel_e($comment['alias']),
                '{post_id}' => $post_id,
                '{post_title}' => cpanel_e(cpanel_short($comment['title'], 64)),
                '{text}' => cpanel_e($text),
                '{date}' => cpanel_date($comment['date']),
            ];

            if ($compact) {
                $html .= cpanel_tpl('rows/comment_compact', $row);
                continue;
            }

            $row['{status}'] = $status;
            $row['{actions}'] = $actions;
            $html .= cpanel_tpl('rows/comment', $row);
        }

        return $html;
    }
}

if (!function_exists('cpanel_comments_feed')) {
    function cpanel_comments_feed($comments) {
        if (!$comments) {
            return cpanel_tpl('empty_state', [
                '{text}' => (tr('Комментариев пока нет.')),
            ]);
        }

        $html = '';
        foreach ($comments as $comment) {
            $id = intval($comment['id']);
            $post_id = intval($comment['post_id']);
            $author = trim($comment['name'] . ' ' . $comment['lastname']);
            $is_deleted = intval($comment['deleted_at'] ?? 0) > 0;
            $status = $is_deleted
                ? ('<span class="cpanel-pill danger">' . tr_html('Скрыт') . '</span>')
                : ('<span class="cpanel-pill success">' . tr_html('Активен') . '</span>');

            $html .= cpanel_tpl('feeds/comment', [
                '{id}' => $id,
                '{post_id}' => $post_id,
                '{post_title}' => cpanel_e(cpanel_short($comment['title'], 64)),
                '{author}' => cpanel_e($author !== '' ? $author : (tr('Пользователь'))),
                '{date}' => cpanel_date($comment['date']),
                '{text}' => cpanel_e($is_deleted ? (tr('Комментарий скрыт')) : cpanel_short($comment['text'], 132)),
                '{status}' => $status,
                '{state_class}' => $is_deleted ? ' is-muted' : '',
            ]);
        }

        return $html;
    }
}

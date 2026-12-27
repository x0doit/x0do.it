<?php
/**
 * Author: github x0doit
 */

defined('Just') OR die('Hacking!');

$act = isset($_GET['act']) ? htmlspecialchars($_GET['act'], ENT_QUOTES, 'UTF-8') : '';

if (!function_exists('blog_tpl_fragment')) {
    function blog_tpl_fragment($name, $data) {
        global $config;

        static $cache = [];
        $file = ROOT_DIR . '/design/' . $config['theme'] . '/' . $name . '.tpl';
        if (!isset($cache[$file])) {
            $cache[$file] = file_exists($file) ? file_get_contents($file) : '';
        }

        return strtr($cache[$file], $data);
    }
}

if (!function_exists('blog_comment_can_edit')) {
    function blog_comment_can_edit($comment) {
        global $_LOGIN, $_USER, $_TIME;

        return $_LOGIN
            && intval($comment['deleted_at'] ?? 0) === 0
            && intval($comment['user_id']) === intval($_USER['user_id'])
            && ($_TIME - intval($comment['date'])) <= 7200;
    }
}

if (!function_exists('blog_comment_can_delete')) {
    function blog_comment_can_delete($comment) {
        global $_LOGIN, $_USER;

        return $_LOGIN
            && intval($comment['deleted_at'] ?? 0) === 0
            && (intval($comment['user_id']) === intval($_USER['user_id']) || intval($_USER['groups']) === 7);
    }
}

if (!function_exists('blog_comment_actions')) {
    function blog_comment_actions($comment) {
        global $_LOGIN;

        if (intval($comment['deleted_at'] ?? 0) > 0) {
            return '';
        }

        $id = intval($comment['id']);
        $actions = '';
        if ($_LOGIN) {
            $actions .= '<button type="button" class="comment-action-btn" data-comment-action="reply" data-comment-id="' . $id . ('"><i class="fas fa-reply"></i><span>' . tr_html('Ответить') . '</span></button>');
        }
        if (blog_comment_can_edit($comment)) {
            $actions .= '<button type="button" class="comment-action-btn" data-comment-action="edit" data-comment-id="' . $id . ('"><i class="fas fa-pen"></i><span>' . tr_html('Изменить') . '</span></button>');
        }
        if (blog_comment_can_delete($comment)) {
            $actions .= '<button type="button" class="comment-action-btn danger" data-comment-action="delete" data-comment-id="' . $id . ('"><i class="fas fa-trash-alt"></i><span>' . tr_html('Удалить') . '</span></button>');
        }

        return $actions;
    }
}

if (!function_exists('blog_render_comment_tree')) {
    function blog_render_comment_tree($comment, $children_by_parent, $comments_by_id, $depth = 0, $hidden = false) {
        global $config, $_LOGIN;

        $id = intval($comment['id']);
        $is_deleted = intval($comment['deleted_at'] ?? 0) > 0;
        $is_reply = $depth > 0;
        $parent_id = intval($comment['parent_id'] ?? 0);
        $avatar = user_avatar_url($comment['user_id'] ?? 0, $comment['photo'] ?? '', 50);
        $name = trim(($comment['name'] ?? '') . ' ' . ($comment['lastname'] ?? ''));
        if ($name === '') {
            $name = (tr('Пользователь'));
        }

        $reply_context = '';
        if ($is_reply && $parent_id > 0 && isset($comments_by_id[$parent_id])) {
            $parent = $comments_by_id[$parent_id];
            $parent_name = trim(($parent['name'] ?? '') . ' ' . ($parent['lastname'] ?? ''));
            if ($parent_name === '') {
                $parent_name = (tr('Пользователь'));
            }

            $parent_text = intval($parent['deleted_at'] ?? 0) > 0
                ? (tr('Комментарий удален'))
                : trim(strip_tags((string)($parent['text'] ?? '')));
            if (mb_strlen($parent_text, 'UTF-8') > 140) {
                $parent_text = mb_substr($parent_text, 0, 139, 'UTF-8') . '…';
            }

            $parent_avatar = user_avatar_url($parent['user_id'] ?? 0, $parent['photo'] ?? '', 50);

            $reply_context = blog_tpl_fragment('comments/reply_context', [
                '{parent-id}' => intval($parent['id']),
                '{parent-name}' => htmlspecialchars($parent_name, ENT_QUOTES, 'UTF-8'),
                '{parent-alias}' => htmlspecialchars($parent['alias'] ?? '', ENT_QUOTES, 'UTF-8'),
                '{parent-avatar}' => htmlspecialchars($parent_avatar, ENT_QUOTES, 'UTF-8'),
                '{parent-text}' => htmlspecialchars($parent_text, ENT_QUOTES, 'UTF-8'),
            ]);
        }

        $reply_form = '';
        if ($_LOGIN && !$is_deleted) {
            $reply_form = blog_tpl_fragment('comments/reply_form', [
                '{comment-id}' => $id,
            ]);
        }

        $children = $children_by_parent[$id] ?? [];
        $reply_html = '';
        $hidden_count = 0;
        foreach ($children as $index => $child) {
            $child_hidden = $index >= 3;
            if ($child_hidden) {
                $hidden_count++;
            }
            $reply_html .= blog_render_comment_tree($child, $children_by_parent, $comments_by_id, $depth + 1, $child_hidden);
        }

        $show_more = '';
        if ($hidden_count > 0) {
            $show_more = '<button type="button" class="comment-show-more" data-comment-action="show-replies" data-comment-id="' . $id . '" data-replies-toggle="' . $id . ('">' . tr_html('Показать еще') . ' ') . $hidden_count . '</button>';
        }

        $replies = $reply_html !== ''
            ? blog_tpl_fragment('comments/replies', [
                '{comment-id}' => $id,
                '{replies}' => $reply_html,
                '{show-more}' => $show_more,
            ])
            : '';

        $edited = intval($comment['edited_at'] ?? 0) > 0 && !$is_deleted
            ? ('<span class="comment-edited">' . tr_html('изменено') . ' ') . realTime(intval($comment['edited_at'])) . '</span>'
            : '';

        return blog_tpl_fragment('comments/item', [
            '{thread-class}' => ($is_reply ? 'is-reply' : '') . ($hidden ? ' is-hidden-reply' : ''),
            '{comment-class}' => $is_deleted ? 'is-deleted' : '',
            '{comment-id}' => $id,
            '{parent-id}' => intval($comment['parent_id'] ?? 0),
            '{avatar}' => htmlspecialchars($avatar, ENT_QUOTES, 'UTF-8'),
            '{name}' => htmlspecialchars($name, ENT_QUOTES, 'UTF-8'),
            '{alias}' => htmlspecialchars($comment['alias'] ?? '', ENT_QUOTES, 'UTF-8'),
            '{date}' => realTime(intval($comment['date'])),
            '{reply-context}' => $reply_context,
            '{edited}' => $edited,
            '{text}' => $is_deleted ? (tr('Комментарий удален')) : nl2br(htmlspecialchars($comment['text'], ENT_QUOTES, 'UTF-8')),
            '{actions}' => blog_comment_actions($comment),
            '{reply-form}' => $reply_form,
            '{replies}' => $replies,
        ]);
    }
}

if (!function_exists('blog_render_comments')) {
    function blog_render_comments($comments) {
        if (!is_array($comments) || count($comments) === 0) {
            return ('<p class="no-comments-msg">' . tr_html('Комментариев пока нет. Станьте первым, кто оставит свой отзыв!') . '</p>');
        }

        $children_by_parent = [];
        $comments_by_id = [];
        foreach ($comments as $comment) {
            $comments_by_id[intval($comment['id'])] = $comment;
            $parent_id = intval($comment['parent_id'] ?? 0);
            if (!isset($children_by_parent[$parent_id])) {
                $children_by_parent[$parent_id] = [];
            }
            $children_by_parent[$parent_id][] = $comment;
        }

        $html = '';
        foreach ($children_by_parent[0] ?? [] as $comment) {
            $html .= blog_render_comment_tree($comment, $children_by_parent, $comments_by_id, 0, false);
        }

        return $html !== '' ? $html : ('<p class="no-comments-msg">' . tr_html('Комментариев пока нет. Станьте первым, кто оставит свой отзыв!') . '</p>');
    }
}

// 1. СТРАНИЦА ОТДЕЛЬНОГО ПОСТА
if ($app === 'post') {
    $post_id = intval($_GET['id']);
    if ($post_id <= 0) {
        header('Location: /blog');
        exit;
    }

    // Запрос статьи
    $post = $db->super_query("SELECT p.*, a.name, a.lastname, a.alias FROM `" . DBPREFIX . "_posts` p 
        LEFT JOIN `" . DBPREFIX . "_accounts` a ON p.author_id = a.user_id 
        WHERE p.id = '{$post_id}'");

    if (!$post) {
        header('Location: /blog');
        exit;
    }

    site_detail_page('posts', $post);
    $post = site_content_row('posts', $post, single: true);
    $summary = trim(preg_replace('/\s+/u', ' ', $post['text'] ?? '') ?? '');
    if ($summary !== '') $config['descr'] = mb_strimwidth($summary, 0, 180, '…', 'UTF-8');
    $_TITLE = $post['title'] . (' ' . tr('| Блог') . ' ') . site_name();

    // Форматирование технологий (тегов) в бейджи
    $tech_badges = '';
    if (!empty($post['tech'])) {
        $techs = array_map('trim', explode(',', $post['tech']));
        foreach ($techs as $t) {
            $tech_badges .= '<span class="badge-secondary">' . htmlspecialchars($t, ENT_QUOTES, 'UTF-8') . '</span>';
        }
    }

    // Запрос комментариев к статье
    $comments_html = '';
    $db_comments = $db->super_query("SELECT c.*, a.name, a.lastname, a.alias, a.photo 
        FROM `" . DBPREFIX . "_comments` c 
        LEFT JOIN `" . DBPREFIX . "_accounts` a ON c.user_id = a.user_id 
        WHERE c.post_id = '{$post_id}' 
        ORDER BY c.date ASC", true);

    if (is_array($db_comments) && count($db_comments) > 0) {
        foreach ($db_comments as $c) {
            $c_avatar = user_avatar_url($c['user_id'] ?? 0, $c['photo'] ?? '', 50);
            $c_name = htmlspecialchars($c['name'] . ' ' . $c['lastname'], ENT_QUOTES, 'UTF-8');
            $c_alias = htmlspecialchars($c['alias'], ENT_QUOTES, 'UTF-8');
            $c_text = nl2br(htmlspecialchars($c['text'], ENT_QUOTES, 'UTF-8'));
            $c_date = realTime($c['date']);

            $comments_html .= '
            <div class="comment-item" data-comment-id="' . intval($c['id']) . '">
                <a href="/' . $c_alias . '" class="comment-avatar-link">
                    <img src="' . $c_avatar . '" alt="' . $c_name . '" class="comment-avatar">
                </a>
                <div class="comment-body">
                    <div class="comment-header">
                        <a href="/' . $c_alias . '" class="comment-author">' . $c_name . '</a>
                        <span class="comment-date">' . $c_date . '</span>
                    </div>
                    <div class="comment-text">' . $c_text . '</div>
                </div>
            </div>';
        }
    } else {
        $comments_html = ('<p class="no-comments-msg">' . tr_html('Комментариев пока нет. Станьте первым, кто оставит свой отзыв!') . '</p>');
    }

    // Вывод шаблона post.tpl
    $comments_html = blog_render_comments($db_comments);

    $tpl->set('post', [
        '{post-id}' => $post['id'],
        '{title}' => htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8'),
        '{text}' => nl2br(htmlspecialchars($post['text'], ENT_QUOTES, 'UTF-8')),
        '{date}' => realTime($post['date']),
        '{category}' => htmlspecialchars($post['category'], ENT_QUOTES, 'UTF-8'),
        '{tech}' => $tech_badges,
        '{image}' => htmlspecialchars($post['image'], ENT_QUOTES, 'UTF-8'),
        '{comments}' => $comments_html
    ], [
        'login' => $_LOGIN
    ], 'content');

// 2. СТАРЫЙ ПУБЛИЧНЫЙ URL ДОБАВЛЕНИЯ ВЕДЕТ В CPANEL
} elseif ($app === 'blog' && $act === 'add') {
    if (!$_LOGIN || intval($_USER['groups']) !== 7) {
        header('Location: /blog');
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $_GET['act'] = 'save_post';
        include ROOT_DIR . '/core/modules/admin.php';
        exit;
    }

    header('Location: /cpanel/blog');
    exit;

// 3. СПИСОК СТАТЕЙ БЛОГА
} else {
    $_TITLE = (tr('Блог | Полезные статьи и кейсы') . ' ') . site_name();

    $search_query = site_content_query();
    $db_posts = [];
    $page_list = [];
    foreach ($db->super_query("SELECT * FROM `" . DBPREFIX . "_posts` ORDER BY date DESC", true) as $row) {
        $page_list[] = $row;
        $post = site_content_row('posts', $row);
        if (site_content_matches($search_query, $row, $post)) $db_posts[] = $post;
    }

    $GLOBALS['page_locales'] = site_list_locales('posts', $page_list);
    $posts_html = '';
    if (is_array($db_posts) && count($db_posts) > 0) {
        $idx = 0;
        $gradients = ['gradient-1', 'gradient-2', 'gradient-3'];
        $layouts = ['square', 'tall', 'square'];

        foreach ($db_posts as $post) {
            $g_class = $gradients[$idx % 3];
            $l_class = $layouts[$idx % 3];
            $p_item_class = 'post-item-' . (($idx % 3) + 1);

            $tech_badges = '';
            if (!empty($post['tech'])) {
                $tech_arr = explode(',', $post['tech']);
                foreach ($tech_arr as $t) {
                    $tech_badges .= '<span class="badge-secondary">' . htmlspecialchars(trim($t), ENT_QUOTES, 'UTF-8') . '</span>';
                }
            }

            $posts_html .= '<li class="' . $p_item_class . ' ' . $l_class . '">';
            $posts_html .= '  <a href="/' . site_locale() . '/post/' . $post['id'] . '" class="' . $g_class . '">';
            $posts_html .= '    <div class="post-item-container" style="background-image: linear-gradient(rgba(0,0,0,0.15), rgba(0,0,0,0.55)), url(' . htmlspecialchars($post['image'], ENT_QUOTES, 'UTF-8') . '); background-size: cover; background-position: center;">';
            $posts_html .= '      <span class="post-item-icon">';
            $posts_html .= '        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" stroke="currentColor"><path d="M7 17L17 7M7 7h10v10"/></svg>';
            $posts_html .= '      </span>';
            $posts_html .= '      <span class="post-item-date">' . realTime($post['date']) . ' | ' . htmlspecialchars($post['category'], ENT_QUOTES, 'UTF-8') . '</span>';
            $posts_html .= '      <div class="post-item-wrapper">';
            $posts_html .= '        <h3 class="post-item-title">' . htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8') . '</h3>';
            // Ограничение превью текста статьи до 180 символов
            $preview_text = mb_strlen($post['text']) > 180 ? mb_substr($post['text'], 0, 180, 'UTF-8') . '...' : $post['text'];
            $posts_html .= '        <p class="post-item-description">' . htmlspecialchars($preview_text, ENT_QUOTES, 'UTF-8') . '</p>';
            $posts_html .= '      </div>';
            $posts_html .= '      <div class="post-item-categories">' . $tech_badges . '</div>';
            $posts_html .= '    </div>';
            $posts_html .= '  </a>';
            $posts_html .= '</li>';

            $idx++;
        }
    } else {
        $posts_html = ('<div class="empty-blog-message"><p>' . tr_html('В блоге пока нет публикаций.') . '</p></div>');
    }

    // Отдаем только контент при AJAX запросе для SPA поиска
    if (ajaxCheck() && isset($_GET['search_ajax'])) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'status' => 'success',
            'html' => $posts_html
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $is_admin = ($_LOGIN && intval($_USER['groups']) === 7);

    $tpl->set('blog', [
        '{posts}' => $posts_html,
        '{query}' => htmlspecialchars($search_query, ENT_QUOTES, 'UTF-8')
    ], [
        'admin' => $is_admin
    ], 'content');
}
?>

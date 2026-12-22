<?php
/**
 * Author: github x0doit
 */

defined('Just') OR die('Hacking!');

function site_account_alias_allowed($alias) {
    $reserved = ['admin', 'cpanel', 'root', 'api', 'support', 'news', 'talk', 'dialogs', 'friends', 'profile', 'group', 'groups', 'photo', 'photos', 'audio', 'video', 'videos', 'music', 'images', 'story', 'apps', 'settings', 'notify', 'search', 'balance', 'gifts', 'bugs', 'report', 'widget', 'share', 'register', 'login', 'auth', 'main', 'index', 'home', 'blog', 'post', 'logout', 'comments', 'portfolio', 'projects', 'project', 'contact', 'install', 'uploads', 'design', 'core'];
    return preg_match('/^[a-z0-9_]{3,20}$/D', $alias) === 1 && !in_array($alias, $reserved, true);
}

function site_db_host_parts($host, $port = 3306) {
    $host = trim((string)$host);
    if (preg_match('/^(?:\[([^\]]+)\]|([^:]+)):([0-9]{1,5})$/D', $host, $match)) {
        return [$match[1] !== '' ? $match[1] : $match[2], (int)$match[3]];
    }
    return [trim($host, '[]') ?: 'localhost', (int)$port];
}

// Проверка на AJAX запрос
function ajaxCheck() {
    return (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest');
}

// Получение IP
function getUserHostAddress() {
    $address = $_SERVER['REMOTE_ADDR'] ?? '';
    return filter_var($address, FILTER_VALIDATE_IP) ? $address : '';
}

// Фильтрация ввода
function textFilter($text, $substr = null, $str_tags = null) {
    $filtered = trim(isset($str_tags) ? strip_tags($text, $str_tags) : $text);
    if ($substr) {
        $filtered = mb_substr($filtered, 0, $substr, 'UTF-8');
    }
    return htmlspecialchars($filtered, ENT_QUOTES, 'UTF-8');
}

// Относительное время
function site_name() {
    global $config;

    $name = trim((string)($config['sname'] ?? 'x0doit.dev'));
    return $name !== '' ? $name : 'x0doit.dev';
}

function site_short_name() {
    return preg_replace('/\.[^.]+$/', '', site_name());
}

function site_developer_name() {
    global $config;

    $developer_name = trim((string)($config['developer_name'] ?? ''));
    return $developer_name !== '' ? $developer_name : site_short_name();
}

function site_social_definitions() {
    return [
        'github' => ['label' => 'GitHub', 'icon' => 'fab fa-github'],
        'telegram' => ['label' => 'Telegram', 'icon' => 'fab fa-telegram'],
        'vk' => ['label' => 'VK', 'icon' => 'fab fa-vk'],
        'linkedin' => ['label' => 'LinkedIn', 'icon' => 'fab fa-linkedin-in'],
        'x' => ['label' => 'X', 'icon' => 'fab fa-x-twitter'],
        'instagram' => ['label' => 'Instagram', 'icon' => 'fab fa-instagram'],
        'facebook' => ['label' => 'Facebook', 'icon' => 'fab fa-facebook-f'],
        'youtube' => ['label' => 'YouTube', 'icon' => 'fab fa-youtube'],
        'tiktok' => ['label' => 'TikTok', 'icon' => 'fab fa-tiktok'],
        'discord' => ['label' => 'Discord', 'icon' => 'fab fa-discord'],
        'threads' => ['label' => 'Threads', 'icon' => 'fab fa-threads'],
        'behance' => ['label' => 'Behance', 'icon' => 'fab fa-behance'],
        'dribbble' => ['label' => 'Dribbble', 'icon' => 'fab fa-dribbble'],
        'medium' => ['label' => 'Medium', 'icon' => 'fab fa-medium'],
        'habr' => ['label' => 'Habr', 'icon' => 'fas fa-heading'],
        'stackoverflow' => ['label' => 'Stack Overflow', 'icon' => 'fab fa-stack-overflow'],
        'codepen' => ['label' => 'CodePen', 'icon' => 'fab fa-codepen'],
        'gitlab' => ['label' => 'GitLab', 'icon' => 'fab fa-gitlab'],
        'reddit' => ['label' => 'Reddit', 'icon' => 'fab fa-reddit-alien'],
        'pinterest' => ['label' => 'Pinterest', 'icon' => 'fab fa-pinterest-p'],
        'twitch' => ['label' => 'Twitch', 'icon' => 'fab fa-twitch'],
    ];
}

function site_config_text_pattern($key) {
    global $config;

    return (string)($config['_text_patterns'][$key] ?? $config[$key] ?? '');
}

function site_contact_email() {
    global $config;

    return trim((string)($config['contacts']['email'] ?? ''));
}

function site_contact_location() {
    global $config;

    return trim((string)($config['contacts']['location'] ?? ''));
}

function site_contact_slogan_title() {
    global $config;

    return trim((string)($config['contacts']['slogan_title'] ?? site_runtime_setting('contact_slogan_title')));
}

function site_contact_slogan_text() {
    global $config;

    return trim((string)($config['contacts']['slogan_text'] ?? site_runtime_setting('contact_slogan_text')));
}

function site_inline_accent_html($text) {
    $text = (string)$text;
    $parts = preg_split('/(\\[accent\\].*?\\[\\/accent\\])/us', $text, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
    if (!is_array($parts) || count($parts) === 0) {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }

    $html = '';
    foreach ($parts as $part) {
        if (preg_match('/^\\[accent\\](.*?)\\[\\/accent\\]$/us', $part, $match)) {
            $accent = trim((string)$match[1]);
            if ($accent !== '') {
                $html .= '<span class="info-card-slogan__accent">' . htmlspecialchars($accent, ENT_QUOTES, 'UTF-8') . '</span>';
            }
            continue;
        }

        $html .= htmlspecialchars($part, ENT_QUOTES, 'UTF-8');
    }

    return $html;
}

function site_social_links() {
    global $config;

    $links = [];
    if (is_array($config['owner_socials'] ?? null) && count($config['owner_socials']) > 0) {
        foreach ($config['owner_socials'] as $row) {
            $url = trim((string)($row['url'] ?? ''));
            if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL)) {
                continue;
            }

            $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
            if ($scheme !== 'http' && $scheme !== 'https') {
                continue;
            }

            $key = trim((string)($row['social_key'] ?? ''));
            $label = trim((string)($row['label'] ?? ''));
            $icon = trim((string)($row['icon'] ?? ''));
            if ($key === '') {
                $key = 'social_' . count($links);
            }

            $links[$key] = [
                'label' => $label !== '' ? $label : $key,
                'icon' => $icon !== '' ? $icon : 'fas fa-link',
                'url' => $url,
            ];
        }

        return $links;
    }

    $configured = is_array($config['socials'] ?? null) ? $config['socials'] : [];

    foreach (site_social_definitions() as $key => $definition) {
        $url = trim((string)($configured[$key] ?? ''));
        if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL)) {
            continue;
        }

        $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
        if ($scheme !== 'http' && $scheme !== 'https') {
            continue;
        }

        $links[$key] = [
            'label' => $definition['label'],
            'icon' => $definition['icon'],
            'url' => $url,
        ];
    }

    return $links;
}

function site_footer_social_nav_html() {
    global $config;

    if (($config['footer']['show_socials'] ?? '1') !== '1') {
        return '';
    }

    $items = '';

    foreach (site_social_links() as $link) {
        $items .= '<a class="footer-link-btn" href="' . htmlspecialchars($link['url'], ENT_QUOTES, 'UTF-8') . '" target="_blank" rel="noopener noreferrer" title="' . htmlspecialchars($link['label'], ENT_QUOTES, 'UTF-8') . '"><i class="' . htmlspecialchars($link['icon'], ENT_QUOTES, 'UTF-8') . '"></i></a>';
    }

    $email = site_contact_email();
    if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $items .= '<a class="footer-link-btn" href="mailto:' . htmlspecialchars($email, ENT_QUOTES, 'UTF-8') . '" title="Email"><i class="fas fa-envelope"></i></a>';
    }

    return $items !== '' ? '<nav class="footer-nav">' . $items . '</nav>' : '';
}

function site_contact_card_html($icon, $title, $body_html, $class = '') {
    $classes = trim('info-card ' . (string)$class);

    return '<div class="' . htmlspecialchars($classes, ENT_QUOTES, 'UTF-8') . '">'
        . '<div class="info-card-icon"><i class="' . htmlspecialchars($icon, ENT_QUOTES, 'UTF-8') . '"></i></div>'
        . '<div class="info-card-text"><span class="info-card-title">' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</span>'
        . $body_html
        . '</div></div>';
}

function site_contact_slogan_card_html($title, $body_html) {
    return '<div class="info-card info-card--slogan">'
        . '<div class="info-card-text"><span class="info-card-title">' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</span>'
        . $body_html
        . '</div></div>';
}

function site_contact_info_grid_html() {
    $cards = '';

    $location = site_contact_location();
    if ($location !== '') {
        $cards .= site_contact_card_html('fas fa-map-marker-alt', (tr('Локация')), '<span class="info-card-value">' . htmlspecialchars($location, ENT_QUOTES, 'UTF-8') . '</span>');
    }

    $slogan = site_contact_slogan_text();
    if ($slogan !== '') {
        $slogan_html = site_inline_accent_html($slogan);
        $title = site_contact_slogan_title() !== '' ? site_contact_slogan_title() : 'G8 mindset';
        $cards .= site_contact_slogan_card_html($title, '<span class="info-card-slogan">' . $slogan_html . '</span>');
    }

    return $cards !== '' ? '<div class="m3-contact-info-grid">' . $cards . '</div>' : '';
}

function realTime($date) {
    $diff = time() - $date;
    if ($diff < 60) {
        return (tr('только что'));
    }
    $minutes = round($diff / 60);
    if ($minutes < 60) {
        return $minutes . (' ' . tr('мин. назад'));
    }
    $hours = round($diff / 3600);
    if ($hours < 24) {
        return $hours . (' ' . tr('ч. назад'));
    }
    return date('d.m.Y H:i', $date);
}

// COOKIE helper
function set_cookie($name, $value, $expires) {
    if ($expires) {
        $expires = time() + $expires;
    } else {
        $expires = 0;
    }
    setcookie($name, $value, [
        'expires' => $expires,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

// Информация про пользователя
function user_info($id) {
    global $db;
    $id = intval($id);
    if ($id <= 0) return [];
    return $db->super_query("SELECT * FROM `" . DBPREFIX . "_accounts` WHERE user_id = '{$id}'");
}

function user_avatar_url($user_id, $photo, $size = 50) {
    global $config;

    $user_id = intval($user_id);
    $size = intval($size) > 0 ? intval($size) : 50;
    $photo = basename(str_replace('\\', '/', trim((string)$photo)));
    $fallback = '/design/' . ($config['theme'] ?? 'x0doit') . '/img/noava.svg';

    if ($user_id <= 0 || $photo === '') {
        return $fallback;
    }

    $base_relative = '/uploads/accounts/' . $user_id . '/photo/';
    $candidates = [];
    $add_candidate = function($filename) use (&$candidates) {
        if ($filename !== '' && !in_array($filename, $candidates, true)) {
            $candidates[] = $filename;
        }
    };

    $add_candidate($size . '_' . $photo);
    if ($size !== 50) {
        $add_candidate('50_' . $photo);
    }
    if ($size !== 100) {
        $add_candidate('100_' . $photo);
    }
    $add_candidate($photo);

    foreach ($candidates as $candidate) {
        $relative = $base_relative . $candidate;
        if (is_file(ROOT_DIR . $relative)) {
            return $relative;
        }
    }

    return $fallback;
}
?>

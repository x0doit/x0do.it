<?php
/**
 * Cpanel shared helpers.
 */

defined('Just') OR die('Hacking!');

if (!function_exists('cpanel_e')) {
    function cpanel_e($value) {
        $value = html_entity_decode((string)$value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('cpanel_list')) {
    function cpanel_list($rows) {
        return is_array($rows) ? $rows : [];
    }
}

if (!function_exists('cpanel_design_dir')) {
    function cpanel_design_dir() {
        return ROOT_DIR . '/design/cpanel/';
    }
}

if (!function_exists('cpanel_design_url')) {
    function cpanel_design_url() {
        return '/design/cpanel';
    }
}

if (!function_exists('cpanel_asset_version')) {
    function cpanel_asset_version($relative_path, $fallback = null) {
        $relative_path = ltrim(str_replace('\\', '/', (string)$relative_path), '/');
        $path = cpanel_design_dir() . $relative_path;

        if (file_exists($path)) {
            return filemtime($path);
        }

        return $fallback !== null ? $fallback : time();
    }
}

if (!function_exists('cpanel_set_template')) {
    function cpanel_set_template($template, $data, $block, $res) {
        global $tpl;

        $previous_dir = $tpl->dir;
        $tpl->dir = cpanel_design_dir();

        try {
            $tpl->set($template, $data, $block, $res);
        } finally {
            $tpl->dir = $previous_dir;
        }
    }
}

if (!function_exists('cpanel_date')) {
    function cpanel_date($timestamp, $format = 'd.m.Y H:i') {
        $timestamp = intval($timestamp);
        return $timestamp > 0 ? date($format, $timestamp) : '&mdash;';
    }
}

if (!function_exists('cpanel_short')) {
    function cpanel_short($value, $limit = 140) {
        $value = trim((string)$value);
        if (mb_strlen($value, 'UTF-8') <= $limit) {
            return $value;
        }

        return mb_substr($value, 0, $limit - 1, 'UTF-8') . '…';
    }
}

if (!function_exists('cpanel_tpl')) {
    function cpanel_tpl($template, $data = [], $block = false) {
        global $tpl;

        foreach ($data as $key => $value) {
            $data[$key] = (string)$value;
        }

        $slot = '__cpanel_' . md5($template . microtime(true) . mt_rand());
        cpanel_set_template($template, $data, $block, $slot);
        $html = $tpl->get[$slot] ?? '';
        unset($tpl->get[$slot]);

        return $html;
    }
}

if (!function_exists('cpanel_empty_row')) {
    function cpanel_empty_row($cols, $text) {
        return cpanel_tpl('rows/empty', [
            '{cols}' => intval($cols),
            '{text}' => cpanel_e($text),
        ]);
    }
}

if (!function_exists('cpanel_page_number')) {
    function cpanel_page_number($value) {
        return max(1, intval($value));
    }
}

if (!function_exists('cpanel_paginate')) {
    function cpanel_paginate($items, $page = 1, $per_page = 10) {
        $items = cpanel_list($items);
        $total = count($items);
        $meta = cpanel_pagination_meta($total, $page, $per_page);
        $offset = intval($meta['offset']);
        $slice = array_slice($items, $offset, intval($meta['per_page']));

        return [
            'items' => $slice,
            'total' => $meta['total'],
            'page' => $meta['page'],
            'pages' => $meta['pages'],
            'per_page' => $meta['per_page'],
            'offset' => $meta['offset'],
            'from' => $meta['from'],
            'to' => $meta['to'],
        ];
    }
}

if (!function_exists('cpanel_pagination_meta')) {
    function cpanel_pagination_meta($total, $page = 1, $per_page = 10) {
        $total = max(0, intval($total));
        $per_page = max(1, intval($per_page));
        $pages = max(1, (int)ceil($total / $per_page));
        $page = min(max(1, intval($page)), $pages);
        $offset = ($page - 1) * $per_page;

        return [
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'per_page' => $per_page,
            'offset' => $offset,
            'from' => $total > 0 ? $offset + 1 : 0,
            'to' => $total > 0 ? min($offset + $per_page, $total) : 0,
        ];
    }
}

if (!function_exists('cpanel_pagination')) {
    function cpanel_pagination($base_path, $pagination) {
        $total = intval($pagination['total'] ?? 0);
        $pages = intval($pagination['pages'] ?? 1);
        $page = intval($pagination['page'] ?? 1);

        if ($total <= 0 || $pages <= 1) {
            return '';
        }

        $items = '';
        for ($i = 1; $i <= $pages; $i++) {
            $href = $base_path . ($i > 1 ? '?page=' . $i : '');
            $is_active = $i === $page;
            $items .= cpanel_tpl('pagination_item', [
                '{href}' => cpanel_e($href),
                '{text}' => $i,
                '{label}' => cpanel_e((tr('Страница') . ' ') . $i),
                '{active}' => $is_active ? 'active' : '',
                '{aria_current}' => $is_active ? 'aria-current="page"' : '',
            ]);
        }

        $summary = (tr('Показано') . ' ') . intval($pagination['from']) . '-' . intval($pagination['to']) . (' ' . tr('из') . ' ') . $total;
        return cpanel_tpl('pagination', [
            '{summary}' => cpanel_e($summary),
            '{items}' => $items,
        ]);
    }
}

if (!function_exists('cpanel_stat_card')) {
    function cpanel_stat_card($icon, $value, $label, $href) {
        return cpanel_tpl('stat_card', [
            '{icon}' => cpanel_e($icon),
            '{value}' => intval($value),
            '{label}' => cpanel_e($label),
            '{href}' => cpanel_e($href),
        ]);
    }
}

if (!function_exists('cpanel_percent')) {
    function cpanel_percent($value, $total) {
        $value = max(0, floatval($value));
        $total = max(0, floatval($total));

        if ($total <= 0) {
            return 0;
        }

        return max(0, min(100, (int)round(($value / $total) * 100)));
    }
}

if (!function_exists('cpanel_format_bytes')) {
    function cpanel_format_bytes($bytes) {
        $bytes = max(0, (float)$bytes);
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $unit = 0;

        while ($bytes >= 1024 && $unit < count($units) - 1) {
            $bytes /= 1024;
            $unit++;
        }

        $precision = $bytes >= 10 || $unit === 0 ? 0 : 1;
        return number_format($bytes, $precision, '.', ' ') . ' ' . $units[$unit];
    }
}

if (!function_exists('cpanel_dir_size')) {
    function cpanel_dir_size($path) {
        if (!is_dir($path)) {
            return 0;
        }

        $size = 0;
        try {
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS),
                RecursiveIteratorIterator::LEAVES_ONLY
            );

            foreach ($iterator as $file) {
                if ($file->isFile()) {
                    $size += $file->getSize();
                }
            }
        } catch (Throwable $e) {
            return 0;
        }

        return $size;
    }
}

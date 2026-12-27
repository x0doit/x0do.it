<?php
/**
 * Author: github x0doit
 */

defined('Just') OR die('Hacking!');

class tpl {
    public $dir = '.';
    public $data = null;
    public $data_replace = null;
    public $get = [
        'main' => '',
        'content' => ''
    ];
    private $block_replace = null;

    // Условные блоки [tag]...[/tag]
    private function set_block($block) {
        foreach ($block as $name => $replace) {
            $this->block_replace = $replace;
            $this->data_replace = preg_replace_callback("#\\[" . $name . "\\](.*?)\\[/" . $name . "\\]#is", function($m) use ($name) {
                if (strpos($m[1], "[else-{$name}]") !== false) {
                    $exp = explode("[else-{$name}]", $m[1]);
                } else {
                    $exp = [$m[1], ''];
                }
                return $this->block_replace ? $exp[0] : $exp[1];
            }, $this->data_replace);
        }
    }

    // Замена тегов и рендеринг
    public function set($tpl, $data, $block, $res) {
        global $config;
        
        $tpl_file = $this->dir . $tpl . '.tpl';
        if (!$tpl || !file_exists($tpl_file)) {
            die((tr('Шаблон отсутствует:') . ' ') . $tpl_file);
            return false;
        }

        if ($res && empty($this->get[$res])) {
            $this->data = site_translate_template(file_get_contents($tpl_file));
        }

        // Замена тегов
        $site_name = function_exists('site_name') ? site_name() : ($config['sname'] ?? 'x0doit.dev');
        $site_short_name = function_exists('site_short_name') ? site_short_name() : preg_replace('/\.[^.]+$/', '', $site_name);
        $developer_name = function_exists('site_developer_name') ? site_developer_name() : $site_short_name;
        $data = array_merge([
            ...site_locale_tokens(),
            '{locale-root}' => '/' . site_locale(),
            '{page-head}' => $tpl === 'index' && function_exists('site_page_head') ? site_page_head() : '',
            '{site-name}' => htmlspecialchars($site_name, ENT_QUOTES, 'UTF-8'),
            '{site-short-name}' => htmlspecialchars($site_short_name, ENT_QUOTES, 'UTF-8'),
            '{developer-name}' => htmlspecialchars($developer_name, ENT_QUOTES, 'UTF-8'),
            '{favicon-url}' => function_exists('site_favicon_url') ? htmlspecialchars(site_favicon_url(), ENT_QUOTES, 'UTF-8') : '/design/' . ($config['theme'] ?? 'x0doit') . '/img/favicon.png',
            '{site-logo-mark}' => function_exists('site_logo_mark_html') ? site_logo_mark_html() : '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 2 7 12 12 22 7 12 2"/></svg>',
            '{head-assets}' => function_exists('site_head_assets_html') ? site_head_assets_html() : '',
            '{footer-title}' => function_exists('site_footer_title_html') ? site_footer_title_html() : '',
            '{footer-social-nav}' => function_exists('site_footer_social_nav_html') ? site_footer_social_nav_html() : '',
            '{footer-made}' => function_exists('site_footer_made_html') ? site_footer_made_html() : '',
            '{footer-copyright}' => function_exists('site_footer_copyright_html') ? site_footer_copyright_html() : '',
        ], $data);

        if ($tpl === 'index') {
            foreach (['{title}', '{description}', '{keywords}'] as $token) {
                if (isset($data[$token])) $data[$token] = htmlspecialchars($data[$token], ENT_QUOTES, 'UTF-8');
            }
        }
        $this->data_replace = strtr($this->data, $data);

        // Тема оформления
        if (!empty($config['theme']) && strpos($this->data_replace, "{theme}") !== false) {
            $this->data_replace = str_replace("{theme}", '/design/' . $config['theme'], $this->data_replace);
        }

        // Обработка блоков
        if ($block) {
            $this->set_block($block);
        }

        // Накопление результата
        if (isset($this->get[$res]) && $this->get[$res]) {
            $this->get[$res] .= $this->data_replace;
        } else {
            $this->get[$res] = $this->data_replace;
        }
    }

    // Очистка
    public function clear() {
        $this->data_replace = null;
        $this->get = ['main' => '', 'content' => ''];
        $this->data = null;
    }
}
?>

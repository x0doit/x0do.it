<?php
defined('Just') OR exit;

// Called only after the owner, request token, document and revision were checked.
// Use the public templates with guest controls, but never enable drafts on a public URL.
function translation_preview($db, string $locale, string $section, int $id, array $fields): never {
    global $config, $_TITLE;
    $_LOGIN = false;
    $_USER = [];
    $_GET = ['id' => $id];
    $GLOBALS['route_locale'] = $locale;
    $GLOBALS['translation_preview'] = [];
    foreach ($fields as $key => $field) {
        if (!$field['has_draft'] || $field['status'] === 'stale') continue;
        $GLOBALS['translation_preview'][$locale][$section][$id][$key] = [
            'hash' => site_source_hash($field['source']), 'text' => $field['value'],
        ];
    }
    site_hydrate_runtime_config($db);
    unset($GLOBALS['page_path']);
    $tpl = new tpl;
    $theme = '/design/' . $config['theme'];
    $tpl->dir = ROOT_DIR . $theme . '/';
    $app = match ($section) {
        'posts' => 'post',
        'projects', 'gallery' => 'project',
        default => 'portfolio',
    };
    if ($app === 'project' && ($_POST['surface'] ?? '') === 'catalog' && $section === 'projects') {
        $app = 'projects';
    }
    require CORE_DIR . '/modules/' . ($app === 'post' ? 'blog' : $app) . '.php';

    $tokens = [
        '{title}' => tr('Предпросмотр'), '{description}' => '', '{keywords}' => '',
        '{theme}' => $theme, '{content}' => $tpl->get['content'], '{head-assets}' => '',
        '{locale-head}' => '<meta name="referrer" content="no-referrer"><link rel="stylesheet" href="/design/i18n/i18n.css">',
    ];
    foreach (['portfolio','layout','post','project','auth','profile'] as $sheet) {
        $tokens["{{$sheet}-css-version}"] = (string)@filemtime($tpl->dir . "css/$sheet.css");
    }
    $tpl->set('index', $tokens, ['admin' => false, 'login' => false], 'main');
    $html = preg_replace('#<script\b[^>]*>.*?</script\s*>#is', '', $tpl->get['main']);
    echo json_encode(['status' => 'success', 'html' => $html], JSON_THROW_ON_ERROR | JSON_HEX_TAG);
    exit;
}

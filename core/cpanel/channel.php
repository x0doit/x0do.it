<?php
defined('Just') OR exit;

const CPANEL_CHANNELS = [
    'stable' => 'https://updates.x0do.it/stable',
    'preview' => 'https://updates.x0do.it/preview',
];

function cpanel_channel_screen(): string {
    $channel = update_json(ROOT_DIR . '/core/update/channel.json');
    $active = array_search($channel['feed'] ?? '', CPANEL_CHANNELS, true);
    if ($active === false) return '';
    $options = '';
    foreach (['stable' => 'Стабильные версии', 'preview' => 'Стабильные версии и пре-релизы'] as $value => $label) {
        $options .= '<option value="' . $value . '"' . ($value === $active ? ' selected' : '') . '>' . tr_html($label) . '</option>';
    }
    return '<div class="cpanel-field translation-channel"><label for="release-channel">' . tr_html('Канал обновлений') . '</label>'
        . '<select id="release-channel" data-update-channel="' . $active . '">' . $options . '</select>'
        . '<small>' . tr_html('Смена канала не устанавливает обновление и не возвращает предыдущую версию.') . '</small></div>';
}

function cpanel_change_channel(): never {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    $choice = $_POST['channel'] ?? null;
    $token = $_POST['token'] ?? null;
    if (!is_string($token) || empty($_SESSION['update_token']) || !hash_equals($_SESSION['update_token'], $token)
        || !is_string($choice) || !isset(CPANEL_CHANNELS[$choice])) {
        http_response_code(403);
        exit;
    }
    $worker = update_worker_lock();
    try {
        update_configuration();
        $path = ROOT_DIR . '/core/update/channel.json';
        $channel = update_json($path);
        if (!$worker || !in_array($channel['feed'], CPANEL_CHANNELS, true)
            || is_file(update_state_dir() . '/journal.json')) throw new RuntimeException();
        $channel['feed'] = CPANEL_CHANNELS[$choice];
        update_save($path, $channel);
        echo json_encode(['status' => 'success']);
    } catch (Throwable $error) {
        http_response_code(409);
        echo json_encode(['status' => 'error']);
    } finally {
        if ($worker) fclose($worker);
    }
    exit;
}

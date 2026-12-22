<?php

defined('Just') OR exit;

require_once __DIR__ . '/runner.php';

function update_panel_status(): array {
    $status = update_json(update_state_dir() . '/status.json');
    if (($status['status'] ?? '') === 'working') {
        $lock = update_worker_lock();
        if ($lock) {
            try {
                $status = update_json(update_state_dir() . '/status.json');
                if (($status['status'] ?? '') === 'working' && !is_file(update_state_dir() . '/journal.json')) {
                    update_report('error', 'Обновление прервано. Файлы сайта не изменены.');
                    $status = update_json(update_state_dir() . '/status.json');
                }
            } finally { fclose($lock); }
        }
    }
    if (isset($status['message'])) $status['message'] = tr($status['message']);
    return $status ?: ['status' => 'idle'];
}

function update_panel_start(string $id): never {
    if (!preg_match('/^[a-f0-9]{64}$/D', $id)) throw new RuntimeException((tr('Сначала проверьте наличие обновления.')));
    if (!is_resource($GLOBALS['update_guard'] ?? null) || !is_writable(update_state_dir()) || !is_writable(__DIR__)) {
        throw new RuntimeException((tr('Хостинг не разрешает PHP записывать файлы движка.')));
    }
    if (ini_get('opcache.enable') && !ini_get('opcache.validate_timestamps')) {
        throw new RuntimeException((tr('Хостинг должен проверять изменения PHP-файлов (opcache.validate_timestamps).')));
    }
    $cli = update_php_cli();
    $worker = update_worker_lock();
    if (!$worker) {
        echo json_encode(['status' => 'working', 'message' => (tr('Обновление уже выполняется.'))], JSON_UNESCAPED_UNICODE);
        exit;
    }
    try {
        $release = update_release();
        if (!$release || !hash_equals($release['id'], $id)) throw new RuntimeException((tr('Релиз изменился. Проверьте обновления ещё раз.')));
        update_report('working', 'Запускаем обновление.');
    } catch (Throwable $error) {
        fclose($worker);
        throw $error;
    }

    ignore_user_abort(true);
    if (is_callable('set_time_limit')) set_time_limit(180);
    update_release_traffic_guard();
    $early = false;
    if (is_callable('fastcgi_finish_request')) {
        echo json_encode(['status' => 'working', 'message' => (tr('Запускаем обновление.'))], JSON_UNESCAPED_UNICODE);
        $early = true;
        fastcgi_finish_request();
    }
    $result = update_run($release, $cli, $worker);
    if (!$early) echo json_encode($result, JSON_UNESCAPED_UNICODE);
    exit;
}

function update_panel_post(): never {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    try {
        if (empty($_SESSION['update_token']) || !hash_equals($_SESSION['update_token'], (string)($_POST['token'] ?? ''))) {
            http_response_code(403);
            echo json_encode(['status' => 'error', 'message' => (tr('Обновите страницу и попробуйте снова.'))], JSON_UNESCAPED_UNICODE);
            exit;
        }
        session_write_close();
        $action = $_POST['update_action'] ?? '';
        $status = update_panel_status();
        if ($action === 'status') {
            $result = $status;
        } elseif (in_array($action, ['check', 'apply'], true)) {
            update_configuration();
            if ($status['status'] === 'working') {
                $result = $status;
            } elseif ($action === 'check') {
                $release = update_release();
                $result = $release
                    ? ['status' => 'available', 'message' => (tr('Доступна версия') . ' ') . $release['version'] . '.', 'id' => $release['id']]
                    : ['status' => 'current', 'message' => (tr('Новых обновлений нет.'))];
            } else {
                update_panel_start((string)($_POST['release'] ?? ''));
            }
        } else {
            http_response_code(400);
            $result = ['status' => 'error', 'message' => (tr('Неизвестное действие.'))];
        }
    } catch (Throwable $error) {
        http_response_code(422);
        $result = ['status' => 'error', 'message' => get_class($error) === RuntimeException::class
            ? $error->getMessage() : (tr('Не удалось получить данные обновления.'))];
    }
    echo json_encode($result, JSON_UNESCAPED_UNICODE);
    exit;
}

function update_panel_screen(): string {
    $token = $_SESSION['update_token'] ??= bin2hex(random_bytes(32));
    $version = update_version()['version'];
    $unavailable = '';
    try { update_configuration(); }
    catch (Throwable $error) {
        $unavailable = $error instanceof RuntimeException ? $error->getMessage() : (tr('Конфигурация обновлений некорректна.'));
    }
    $status = update_panel_status();
    return cpanel_tpl('sections/updates', [
        '{token}' => cpanel_e($token),
        '{version}' => cpanel_e($version),
        '{queued}' => $status['status'] === 'working' ? 'true' : 'false',
        '{disabled}' => $unavailable ? 'disabled' : '',
        '{message}' => cpanel_e($unavailable ?: ($status['message'] ?? '')),
    ]);
}

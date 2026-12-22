<?php

defined('Just') OR exit;

require_once __DIR__ . '/common.php';
require_once __DIR__ . '/transaction.php';

function update_worker_lock() {
    $lock = @fopen(update_state_dir() . '/worker.lock', 'c');
    if ($lock && flock($lock, LOCK_EX | LOCK_NB)) return $lock;
    if ($lock) fclose($lock);
    return null;
}

function update_release_traffic_guard(): void {
    if (is_resource($GLOBALS['update_guard'] ?? null)) fclose($GLOBALS['update_guard']);
}

function update_recover(): void {
    $journal = update_state_dir() . '/journal.json';
    $worker = update_worker_lock();
    if (!$worker) return;
    $traffic = null;
    try {
        if (!is_file($journal)) return;
        $traffic = update_lock_traffic();
        update_rollback(update_json($journal));
        update_report('error', 'Прерванное обновление отменено. Предыдущая версия восстановлена.');
    } catch (Throwable $error) {
        error_log('Engine update recovery: ' . $error->getMessage());
    } finally {
        if (!is_file($journal)) update_remove_work(update_work());
        if (is_resource($traffic)) fclose($traffic);
        fclose($worker);
    }
}

function update_run(array $release, string $cli, $worker): array {
    $journal = update_state_dir() . '/journal.json';
    $traffic = null;
    $version = null;
    try {
        update_report('working', 'Загружаем и проверяем пакет.');
        update_stage($release);
        $traffic = update_lock_traffic();
        $changes = update_backup($release);
        update_save($journal, $changes);
        update_apply($changes);
        update_health($cli);
        update_save(__DIR__ . '/version.json', ['version' => $release['version'], 'schema' => $release['schema']]);
        if (!unlink($journal)) throw new RuntimeException('Cannot commit filesystem transaction');
        $status = 'done';
        $message = 'Обновление установлено.';
        $version = $release['version'];
    } catch (Throwable $error) {
        error_log('Engine update: ' . $error->getMessage());
        $status = 'error';
        $message = 'Обновление не установлено. Файлы сайта не изменены.';
        if (is_file($journal) && $traffic) {
            try {
                update_rollback(update_json($journal));
                $message = 'Обновление отменено. Предыдущая версия восстановлена.';
            } catch (Throwable $rollback_error) {
                error_log('Engine update recovery: ' . $rollback_error->getMessage());
                $message = 'Откат не завершён. Сайт временно закрыт до восстановления.';
            }
        }
    } finally {
        try { update_report($status, $message, $version); }
        finally {
            if (!is_file($journal)) update_remove_work(update_work());
            if (is_resource($traffic)) fclose($traffic);
            fclose($worker);
        }
    }
    return ['status' => $status, 'message' => tr($message), 'version' => $version];
}

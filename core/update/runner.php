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

function update_recover(bool $force = false): void {
    $journal = update_state_dir() . '/journal.json';
    $worker = update_worker_lock();
    if (!$worker) return;
    $traffic = null;
    try {
        if (!is_file($journal)) return;
        $changes = update_json($journal);
        if (!$force && ($changes['phase'] ?? '') === 'awaiting-probe' && ($changes['deadline'] ?? 0) > time()) return;
        $traffic = update_lock_traffic();
        update_rollback($changes);
        update_report('error', 'Прерванное обновление отменено. Предыдущая версия восстановлена.');
    } catch (Throwable $error) {
        error_log('Engine update recovery: ' . $error->getMessage());
    } finally {
        if (!is_file($journal)) update_remove_work(update_work());
        if (is_resource($traffic)) fclose($traffic);
        fclose($worker);
    }
}

function update_run(array $release, $worker): array {
    $journal = update_state_dir() . '/journal.json';
    $traffic = null;
    $version = null;
    $probe = null;
    try {
        update_report('working', 'Загружаем и проверяем пакет.');
        update_stage($release);
        $traffic = update_lock_traffic();
        $changes = update_backup($release);
        update_save($journal, $changes);
        update_apply($changes);
        $probe = bin2hex(random_bytes(32));
        $changes['phase'] = 'awaiting-probe';
        $changes['deadline'] = time() + 90;
        $changes['probe_hash'] = hash('sha256', $probe);
        $changes['target'] = ['version' => $release['version'], 'schema' => $release['schema']];
        update_save($journal, $changes);
        $status = 'working';
        $message = 'Применяем обновление.';
    } catch (Throwable $error) {
        $probe = null;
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
    return ['status' => $status === 'working' && $probe ? 'probe' : $status,
        'message' => tr($message), 'version' => $version, 'probe' => $status === 'working' ? $probe : null];
}

function update_begin_probe(string $token): void {
    $worker = update_worker_lock();
    if (!$worker) update_probe_unavailable();
    $traffic = null;
    try {
        $changes = update_json(update_state_dir() . '/journal.json');
        if (($changes['phase'] ?? '') !== 'awaiting-probe' || ($changes['deadline'] ?? 0) <= time() ||
            !hash_equals($changes['probe_hash'] ?? '', hash('sha256', $token))) {
            fclose($worker);
            update_probe_unavailable();
        }
        // Consume the capability before bootstrapping the candidate. If PHP is
        // terminated mid-probe, the next request immediately restores the journal.
        $changes['phase'] = 'probing';
        update_save(update_state_dir() . '/journal.json', $changes);
        ignore_user_abort(true);
        $traffic = update_lock_traffic();
        $GLOBALS['update_probe'] = ['changes' => $changes, 'worker' => $worker, 'traffic' => $traffic,
            'locale' => is_string($_POST['locale'] ?? null) ? $_POST['locale'] : ''];
        // Reserve a small amount of memory so shutdown can report and recover
        // when the candidate exhausts its PHP memory limit.
        $GLOBALS['update_probe_reserve'] = str_repeat(' ', 262144);
        register_shutdown_function(static function (): void {
            unset($GLOBALS['update_probe_reserve']);
            if (isset($GLOBALS['update_probe'])) update_finish_probe(false);
        });
        foreach ($changes['files'] as $path => $hashes) {
            $target = update_target($path);
            clearstatcache(true, $target);
            $actual = is_file($target) ? hash_file('sha256', $target) : null;
            if ($actual !== $hashes['new']) throw new RuntimeException('Probe file checksum mismatch');
            if ($hashes['new'] !== null && str_ends_with($path, '.php')) {
                // Parse even modules not used by the home-page health probe.
                token_get_all(file_get_contents($target), TOKEN_PARSE);
            }
        }
    } catch (Throwable $error) {
        error_log('Engine update probe: ' . $error->getMessage());
        if (isset($GLOBALS['update_probe'])) update_finish_probe(false);
        if (is_resource($traffic)) fclose($traffic);
        if (is_resource($worker)) fclose($worker);
        update_probe_unavailable();
    }
}

function update_probe_unavailable(): never {
    http_response_code(503);
    header('Cache-Control: no-store');
    header('Retry-After: 5');
    exit;
}

function update_finish_probe(bool $healthy): never {
    $probe = $GLOBALS['update_probe'];
    unset($GLOBALS['update_probe']);
    unset($GLOBALS['update_probe_reserve']);
    $journal = update_state_dir() . '/journal.json';
    $changes = $probe['changes'];
    $version = null;
    $status = 'error';
    $message = 'Обновление отменено. Предыдущая версия восстановлена.';
    try {
        if (!$healthy || $changes['deadline'] <= time()) throw new RuntimeException('Updated engine did not pass its launch check');
        update_save(__DIR__ . '/version.json', $changes['target']);
        if (!unlink($journal)) throw new RuntimeException('Cannot commit filesystem transaction');
        $status = 'done';
        $message = 'Обновление установлено.';
        $version = $changes['target']['version'];
    } catch (Throwable $error) {
        error_log('Engine update probe: ' . $error->getMessage());
        try {
            if (is_file($journal)) update_rollback($changes);
        } catch (Throwable $rollback) {
            error_log('Engine update rollback: ' . $rollback->getMessage());
            $message = 'Откат не завершён. Сайт временно закрыт до восстановления.';
        }
    } finally {
        try { update_report($status, $message, $version); }
        catch (Throwable $error) { error_log('Engine update status: ' . $error->getMessage()); }
        if (!is_file($journal)) update_remove_work(update_work());
        fclose($probe['traffic']);
        fclose($probe['worker']);
    }
    while (ob_get_level()) {
        if (!ob_end_clean()) break;
    }
    // Translation must use the restored installation on a rollback, not a
    // potentially broken candidate dictionary or the scrubbed probe cookies.
    $translations = [];
    $locale = $probe['locale'];
    if (!in_array($locale, ['en','ru','uk','es','de','fr','zh-CN'], true)) $locale = 'en';
    if (in_array($locale, ['en','uk','es','de','fr','zh-CN'], true)) {
        $translations = json_decode(@file_get_contents(ROOT_DIR . '/design/i18n/' . $locale . '.json') ?: '{}', true) ?: [];
    }
    if (!headers_sent()) {
        header_remove('Location');
        header_remove('Set-Cookie');
        http_response_code($status === 'done' ? 200 : 422);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
    }
    echo json_encode(['status' => $status, 'message' => $translations[$message] ?? $message,
        'version' => $version], JSON_UNESCAPED_UNICODE);
    exit;
}

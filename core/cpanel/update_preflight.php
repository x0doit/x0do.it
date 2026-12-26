<?php

defined('Just') OR exit;

require_once __DIR__ . '/migration_preflight.php';

function cpanel_update_preflight(?array $release = null): void {
    $issues = update_host_issues();
    if ($issues) {
        throw new RuntimeException(tr('Для автоматических обновлений проверьте хостинг:') . ' ' . implode(', ', $issues));
    }
    if (!is_resource($GLOBALS['update_guard'] ?? null) ||
        !is_writable(update_state_dir()) || !is_writable(ROOT_DIR . '/core/update') ||
        !is_writable(ROOT_DIR . '/core/update/version.json')) {
        throw new RuntimeException(tr('Хостинг не разрешает PHP записывать файлы движка.'));
    }
    foreach ($release['files'] ?? [] as $path => $hashes) {
        $target = update_target($path);
        $parent = dirname($target);
        while (!is_dir($parent) && $parent !== ROOT_DIR) $parent = dirname($parent);
        if (!is_writable($parent) || (is_file($target) && !is_writable($target))) {
            throw new RuntimeException(tr('Хостинг не разрешает PHP записывать файлы движка.') . ' ' . $path);
        }
        $actual = is_file($target) ? hash_file('sha256', $target) : null;
        if ($actual !== $hashes['old']) {
            throw new RuntimeException(tr('Файл движка изменён локально:') . ' ' . $path);
        }
    }
    if ($release !== null) migration_preflight($GLOBALS['db'], $release);
}

function cpanel_update_request_preflight(): void {
    if (!in_array($_POST['update_action'] ?? '', ['check', 'apply'], true)) return;
    if (empty($_SESSION['update_token']) || !hash_equals($_SESSION['update_token'], (string)($_POST['token'] ?? ''))) return;
    try {
        if ((update_panel_status()['status'] ?? '') === 'working') return;
        update_configuration();
        if (($_POST['update_action'] ?? '') === 'check') {
            // Use the same verified release for the response; avoid a second fetch
            // that could expose a new release without a successful preflight.
            $release = update_release();
            if ($release !== null) cpanel_update_preflight($release);
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store');
            echo json_encode($release
                ? ['status' => 'available', 'message' => tr('Доступна версия') . ' ' . $release['version'] . '.', 'id' => $release['id']]
                : ['status' => 'current', 'message' => tr('Новых обновлений нет.')], JSON_UNESCAPED_UNICODE);
            exit;
        }
        // Apply repeats preflight against the exact signed release after taking
        // the worker lock in update_panel_start().
    } catch (Throwable $error) {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        http_response_code(422);
        echo json_encode(['status' => 'error', 'message' => $error instanceof RuntimeException
            ? $error->getMessage() : tr('Не удалось выполнить предварительную проверку обновления.')], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

<?php

defined('Just') OR exit;
require_once __DIR__ . '/migration_db.php';
require_once ROOT_DIR . '/core/update/runner.php';

function migration_probe($db, array $changes, string $journal): void {
    $file = $changes['files'][MIGRATION_PATH];
    $oldRoot = update_work() . '/old';
    // The first installation of the bridge only adds an empty plan.
    if ($file['old'] === null) {
        migration_check(migration_read(ROOT_DIR) === []);
        return;
    }
    migration_check(!file_exists($journal) && $file['old'] === hash_file('sha256', $oldRoot . '/' . MIGRATION_PATH));
    $old = migration_read($oldRoot);
    $steps = migration_pending($old, migration_read(ROOT_DIR));
    migration_check((bool)$steps);
    $snapshot = migration_snapshot($db, $steps, 1 + count($old));
    update_save($journal, ['file' => $file, 'old' => $changes['version'], 'new' => $changes['target'],
        'database' => hash('sha256', DBNAME . ':' . DBPREFIX), 'snapshot' => $snapshot]);
    // Normal probe completion releases the worker and commits or restores the
    // files. A killed process leaves this same job to the next request.
    register_shutdown_function(static function () use ($journal): void {
        if (!is_file($journal) || is_file(update_state_dir() . '/journal.json')) return;
        $guard = @fopen(update_state_dir() . '/traffic.lock', 'c');
        if (!$guard) return;
        try {
            if (!flock($guard, LOCK_SH | LOCK_NB)) return;
            $GLOBALS['update_guard'] = $guard;
            migration_recover($journal);
        } catch (Throwable $error) {
            error_log('Database recovery deferred: ' . $error->getMessage());
        } finally {
            fclose($guard);
        }
    });
    migration_execute($db, $snapshot, false);
}

function migration_recover(string $journal): void {
    // The bootstrap has already decided whether the files committed or rolled
    // back. No request may use the DB until it matches that decision.
    $worker = update_worker_lock();
    migration_check((bool)$worker);
    try {
        clearstatcache(true, $journal);
        if (!is_file($journal)) return;
        migration_check(is_resource($GLOBALS['update_guard'] ?? null) && !is_file(update_state_dir() . '/journal.json'));
        $state = update_json($journal);
        $current = update_version();
        $undo = $current === $state['old'];
        migration_check(($undo || $current === $state['new']) &&
            $state['file'][$undo ? 'old' : 'new'] === hash_file('sha256', ROOT_DIR . '/' . MIGRATION_PATH));
        $db = $GLOBALS['db'] ?? null;
        if (!$db) {
            // /install enters through the same gate but does not load db.php.
            require_once ROOT_DIR . '/core/classes/db.class.php';
            require ROOT_DIR . '/core/config/db.php';
        }
        migration_check(hash('sha256', DBNAME . ':' . DBPREFIX) === $state['database']);
        if ($undo) migration_execute($db, $state['snapshot'], true);
        $marker = migration_setting($db, MIGRATION_MARKER);
        migration_check($marker === $state['snapshot'][$undo ? 'before' : 'after'][MIGRATION_MARKER]);
        migration_check(unlink($journal));
    } finally {
        fclose($worker);
    }
}

function migration_boot(string $journal): void {
    try {
        if (isset($GLOBALS['update_probe'])) {
            migration_check(!file_exists($journal));
            $changes = $GLOBALS['update_probe']['changes'];
            if (isset($changes['files'][MIGRATION_PATH])) migration_probe($GLOBALS['db'], $changes, $journal);
        } elseif (is_file($journal)) {
            migration_recover($journal);
        }
    } catch (Throwable $error) {
        error_log('Database migration: ' . $error->getMessage());
        if (isset($GLOBALS['update_probe'])) update_finish_probe(false);
        http_response_code(503);
        header('Retry-After: 5');
        exit(tr('Сайт временно недоступен.'));
    }
}

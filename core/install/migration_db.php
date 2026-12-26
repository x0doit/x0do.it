<?php

defined('Just') OR exit;
require_once __DIR__ . '/migration_plan.php';

function migration_table(string $suffix): string {
    $name = DBPREFIX . '_' . $suffix;
    migration_check(preg_match('/^[a-zA-Z0-9_]{1,64}$/D', $name) === 1);
    return $name;
}

function migration_table_info($db, string $name): ?array {
    $row = $db->super_query("SELECT TABLE_COMMENT AS tag, ENGINE AS engine FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '$name'");
    return $row ?: null;
}

function migration_setting($db, string $key, bool $lock = false): ?array {
    migration_check($key === MIGRATION_MARKER || migration_identifier($key));
    $row = $db->super_query('SELECT setting_key, setting_value, updated_at FROM `' . migration_table('site_settings') .
        "` WHERE setting_key = '$key'" . ($lock ? ' FOR UPDATE' : ''));
    if (!$row) return null;
    migration_check($row['setting_key'] === $key);
    return ['value' => $row['setting_value'], 'time' => $row['updated_at'] === null ? null : (int)$row['updated_at']];
}

function migration_snapshot($db, array $steps, int $revision, bool $fresh = false): array {
    $before = $after = [];
    $tables = [];
    $now = time();
    foreach ($steps as $step) {
        foreach ($step['tables'] ?? [] as $suffix => $table) {
            $name = migration_table($suffix);
            if (!$fresh) migration_check(!migration_table_info($db, $name));
            $tables[$name] = $table;
        }
        foreach ($step['settings'] ?? [] as $key => $change) {
            if (!array_key_exists($key, $before)) $before[$key] = migration_setting($db, $key);
            $current = $after[$key] ?? $before[$key];
            if ($change['from'] === null ? $current === null : ($current['value'] ?? null) === $change['from']) {
                $after[$key] = ['value' => $change['to'], 'time' => $now];
            }
        }
    }
    $marker = migration_setting($db, MIGRATION_MARKER);
    migration_check($revision === 1 ? $marker === null : ($marker['value'] ?? null) === (string)$revision);
    $before[MIGRATION_MARKER] = $marker;
    $after[MIGRATION_MARKER] = ['value' => (string)($revision + count($steps)), 'time' => $now];
    $before = array_intersect_key($before, $after);
    migration_check(strlen(json_encode($before, JSON_THROW_ON_ERROR)) <= 1048576);
    return ['tag' => 'x0do-migration-' . bin2hex(random_bytes(16)), 'tables' => $tables,
        'before' => $before, 'after' => $after];
}

function migration_create_tables($db, array $snapshot): void {
    foreach ($snapshot['tables'] as $name => $table) {
        $db->query(migration_create_sql($name, $table, $snapshot['tag']));
        migration_check((migration_table_info($db, $name)['tag'] ?? null) === $snapshot['tag']);
    }
}

function migration_drop_created($db, array $snapshot): void {
    foreach (array_reverse(array_keys($snapshot['tables'])) as $name) {
        migration_check(preg_match('/^[a-zA-Z0-9_]{1,64}$/D', $name) === 1 && str_starts_with($name, DBPREFIX . '_'));
        $info = migration_table_info($db, $name);
        if (!$info) continue;
        // A crash can occur between CREATE and the next write. Never drop a
        // table just because its name appeared in the plan.
        migration_check($info['tag'] === $snapshot['tag'] && !$db->super_query("SELECT 1 FROM `$name` LIMIT 1"));
        $db->query("DROP TABLE `$name`");
    }
}

function migration_write_settings($db, array $snapshot, bool $undo = false): void {
    $table = migration_table('site_settings');
    $source = $snapshot[$undo ? 'after' : 'before'];
    $target = $snapshot[$undo ? 'before' : 'after'];
    foreach ($target as $key => $row) {
        $current = migration_setting($db, $key, true);
        if ($current === $row) continue;
        migration_check($current === $source[$key]);
        if (!$row) {
            $db->query("DELETE FROM `$table` WHERE setting_key = '$key'");
        } else {
            $value = $row['value'] === null ? 'NULL' : "X'" . bin2hex($row['value']) . "'";
            $time = $row['time'] === null ? 'NULL' : (int)$row['time'];
            $db->query("INSERT INTO `$table` (setting_key, setting_value, updated_at)
                VALUES ('$key', $value, $time) ON DUPLICATE KEY UPDATE setting_value = $value, updated_at = $time");
        }
        migration_check(migration_setting($db, $key) === $row);
    }
}

function migration_execute($db, array $snapshot, bool $undo): void {
    // MySQL commits DDL independently. Only new, empty, tagged tables are
    // reversible; existing rows use a separate InnoDB transaction.
    $db->query('SET SESSION lock_wait_timeout = 5');
    $db->query('SET SESSION innodb_lock_wait_timeout = 5');
    if (!$undo) migration_create_tables($db, $snapshot);
    $db->query('START TRANSACTION');
    try {
        migration_write_settings($db, $snapshot, $undo);
        $db->query('COMMIT');
    } catch (Throwable $error) {
        $db->query('ROLLBACK');
        throw $error;
    }
    if ($undo) migration_drop_created($db, $snapshot);
}

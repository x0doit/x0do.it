<?php

defined('Just') OR exit;

// The immutable updater speaks format 1. Each entry after base schema 1
// advances the database by one revision without changing that wire format.
const MIGRATION_PATH = 'core/install/migrations.json';
const MIGRATION_MARKER = '__engine_schema';

function migration_identifier(string $name): bool {
    return preg_match('/^[a-z][a-z0-9_]{0,62}$/D', $name) === 1;
}

function migration_check(bool $valid): void {
    if (!$valid) throw new LogicException('Invalid or incompatible database migration');
}

function migration_validate(array $plan): void {
    migration_check(array_is_list($plan) && strlen(json_encode($plan, JSON_THROW_ON_ERROR)) <= 131072);
    $seen = array_fill_keys(['accounts', 'messages', 'projects', 'posts', 'comments', 'site_settings',
        'owner_profile', 'owner_stats', 'owner_services', 'owner_socials'], true);
    foreach ($plan as $index => $step) {
        migration_check(is_array($step) && ($step['version'] ?? null) === $index + 2 &&
            !array_diff_key($step, array_flip(['version', 'tables', 'settings'])));
        $tables = array_key_exists('tables', $step) ? $step['tables'] : [];
        $settings = array_key_exists('settings', $step) ? $step['settings'] : [];
        migration_check(is_array($tables) && is_array($settings) && ($tables || $settings));
        foreach ($tables as $name => $table) {
            migration_check(migration_identifier($name) && strlen($name) <= 13 && !isset($seen[$name]) && is_array($table)
                && !array_diff_key($table, array_flip(['columns', 'primary']))
                && is_array($table['columns'] ?? null) && is_array($table['primary'] ?? null)
                && array_is_list($table['primary']) && count($table['primary']) > 0
                && count($table['primary']) <= 16 && count($table['columns']) <= 64);
            $seen[$name] = true;
            foreach ($table['columns'] as $column => $type) {
                migration_check(migration_identifier($column) && is_string($type) &&
                    preg_match('/^(?:INT|BIGINT|INT UNSIGNED|BIGINT UNSIGNED|TEXT|MEDIUMTEXT|LONGTEXT|VARCHAR\([1-9][0-9]{0,2}\))(?: NULL)?$/D', $type) === 1);
            }
            $length = 0;
            $keys = [];
            foreach ($table['primary'] as $column) {
                migration_check(is_string($column) && isset($table['columns'][$column]) && !isset($keys[$column]));
                $keys[$column] = true;
                $type = $table['columns'][$column];
                migration_check(!str_contains($type, 'TEXT') && !str_contains($type, ' NULL'));
                $length += sscanf($type, 'VARCHAR(%d)', $width) === 1 ? $width * 4 : 8;
            }
            migration_check($length <= 3072);
        }
        foreach ($settings as $key => $change) {
            // Defaults may evolve; never overwrite a customized value.
            migration_check(migration_identifier($key) && is_array($change) && count($change) === 2
                && array_key_exists('from', $change) && ($change['from'] === null || is_string($change['from']))
                && is_string($change['to'] ?? null) && strlen($change['to']) <= 65535);
        }
    }
}

function migration_read(string $root): array {
    $plan = json_decode(file_get_contents($root . '/' . MIGRATION_PATH), true, 16, JSON_THROW_ON_ERROR);
    migration_validate($plan);
    return $plan;
}

function migration_bytes(array $plan): string {
    return json_encode($plan, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n";
}

function migration_pending(array $old, array $next): array {
    migration_validate($next);
    migration_check(array_slice($next, 0, count($old)) === $old);
    return array_slice($next, count($old));
}

// Old clients must first install the bridge. Signed history is append-only.
function migration_transition(string $old, string $next): ?array {
    if (!is_file($next . '/' . MIGRATION_PATH)) {
        migration_check(!is_file($old . '/' . MIGRATION_PATH));
        return [];
    }
    $plan = migration_read($next);
    migration_check(file_get_contents($next . '/' . MIGRATION_PATH) === migration_bytes($plan));
    if (!is_file($old . '/' . MIGRATION_PATH)) return $plan ? null : [];
    return migration_pending(migration_read($old), $plan);
}

function migration_create_sql(string $name, array $table, string $tag): string {
    $columns = [];
    foreach ($table['columns'] as $key => $type) {
        $columns[] = "`$key` " . $type . (str_ends_with($type, ' NULL') ? '' : ' NOT NULL');
    }
    $columns[] = 'PRIMARY KEY (`' . implode('`,`', $table['primary']) . '`)';
    return "CREATE TABLE `$name` (" . implode(', ', $columns) .
        ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='$tag'";
}

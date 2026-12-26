<?php

defined('Just') OR exit;
require_once ROOT_DIR . '/core/install/migration_db.php';

function migration_require_grants($db, array $snapshot): void {
    $required = ['SELECT', 'INSERT', 'UPDATE', 'DELETE'];
    if ($snapshot['tables']) array_push($required, 'CREATE', 'DROP');
    foreach ($db->super_query('SHOW GRANTS', true) as $row) {
        if (!preg_match('/^GRANT (.+?) ON (.+)\.\* TO /i', reset($row), $match)) continue;
        $scope = str_replace(['\\_', '\\%'], ['_', '%'], trim($match[2], '`'));
        if ($scope !== '*' && $scope !== DBNAME) continue;
        if ($match[1] === 'ALL PRIVILEGES') return;
        $required = array_diff($required, explode(', ', $match[1]));
    }
    if ($required) throw new RuntimeException(tr('Проверьте права MySQL:') . ' ' . implode(', ', $required));
}

function migration_preflight($db, array $release): void {
    $entry = $release['files'][MIGRATION_PATH] ?? null;
    if (!$entry && !array_key_exists('migrations', $release)) return;
    try {
        $plan = migration_read(ROOT_DIR);
        $steps = $release['migrations'] ?? [];
        migration_check($entry && $entry['old'] && is_array($steps) && array_is_list($steps) && $steps);
        $next = array_merge($plan, $steps);
        migration_validate($next);
        migration_check(hash('sha256', migration_bytes($next)) === $entry['new']);
        $state = update_state_dir();
        migration_check(!is_file($state . '/database.json') && is_writable($state));
        migration_check((migration_table_info($db, migration_table('site_settings'))['engine'] ?? '') === 'InnoDB');
        $snapshot = migration_snapshot($db, $steps, count($plan) + 1);
    } catch (Throwable $error) {
        error_log('Database migration preflight: ' . $error->getMessage());
        throw new RuntimeException(tr('Не удалось проверить план обновления базы данных.'));
    }
    migration_require_grants($db, $snapshot);
}

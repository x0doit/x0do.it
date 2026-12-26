<?php
// Integration test. Only ever use a disposable local database and a random prefix.
if (PHP_SAPI !== 'cli') exit;
define('Just', true);
define('ROOT_DIR', dirname(__DIR__));
define('DBPREFIX', 'lab_' . bin2hex(random_bytes(8)));
require ROOT_DIR . '/core/install/helpers.php';
require ROOT_DIR . '/core/install/migration_db.php';

if (!preg_match('/^test_[a-z0-9_]{1,40}$/D', $argv[1] ?? '')) {
    throw new RuntimeException('Usage: php tools/test-migrations.php test_database [port]');
}
$conn = new mysqli('127.0.0.1', getenv('MYSQL_USER') ?: 'root', getenv('MYSQL_PASSWORD') ?: '', $argv[1], (int)($argv[2] ?? 3306));
$conn->set_charset('utf8mb4');
$db = new LaunchInstallerDb($conn);
$table = migration_table('site_settings');
$name = migration_table('translations');
$steps = [
    ['version' => 2, 'tables' => ['translations' => ['columns' => ['id' => 'INT', 'body' => 'TEXT NULL'], 'primary' => ['id']]],
        'settings' => ['headline' => ['from' => 'Hello', 'to' => 'Hi'], 'author' => ['from' => 'Admin', 'to' => 'Owner']]],
    ['version' => 3, 'settings' => ['headline' => ['from' => 'Hi', 'to' => 'Welcome'], 'lang' => ['from' => null, 'to' => 'es']]],
];
migration_validate($steps);
$db->query("CREATE TABLE $table (setting_key VARCHAR(80) PRIMARY KEY, setting_value TEXT, updated_at INT) ENGINE=InnoDB");
try {
    $db->query("INSERT INTO $table VALUES ('headline','Hello',1), ('author','Custom',2)");
    $rows = static fn() => $db->super_query("SELECT * FROM $table ORDER BY setting_key", true);
    $before = $rows();
    $change = migration_snapshot($db, $steps, 1);
    migration_create_tables($db, $change);
    migration_execute($db, $change, true);
    migration_check(!migration_table_info($db, $name) && $rows() === $before);
    migration_execute($db, $change, false);
    migration_check(migration_setting($db, MIGRATION_MARKER)['value'] === '3');
    migration_check(migration_setting($db, 'headline')['value'] === 'Welcome');
    migration_check(migration_setting($db, 'author')['value'] === 'Custom');
    migration_check(migration_setting($db, 'lang')['value'] === 'es');
    migration_check(migration_table_info($db, $name)['tag'] === $change['tag']);
    $wrong = $change;
    $wrong['tag'] = 'another-installation';
    try { migration_drop_created($db, $wrong); } catch (LogicException) {}
    migration_check((bool)migration_table_info($db, $name));
    $db->query("INSERT INTO $name VALUES (1, 'keep')");
    try { migration_drop_created($db, $change); } catch (LogicException) {}
    migration_check($db->super_query("SELECT body FROM $name")['body'] === 'keep');
    $db->query("DELETE FROM $name WHERE id = 1");
    migration_execute($db, $change, true);
    migration_execute($db, $change, true);
    migration_check($rows() === $before && !migration_table_info($db, $name));
    echo "Migration and recovery tests passed.\n";
} finally {
    if (isset($change)) migration_drop_created($db, $change);
    $db->query("DROP TABLE $table");
}

<?php

declare(strict_types=1);
require __DIR__ . '/sign.php';
require __DIR__ . '/sync.php';

function check(bool $condition, string $message): void {
    if (!$condition) release_fail($message);
}

function rejects(callable $fn, string $message): void {
    try { $fn(); } catch (Throwable) { return; }
    release_fail($message);
}

$root = realpath($argv[1] ?? '');
if (!$root || iterator_count(new FilesystemIterator($root, FilesystemIterator::SKIP_DOTS))) release_fail('Use an empty test directory');
// A preview is rendered from JSON and cannot rely on an HTML proxy to rewrite CDN links.
$design = dirname(__DIR__, 2) . '/design';
foreach (['cpanel/index.tpl', 'install/layout.tpl', 'x0doit/index.tpl'] as $template) {
    $head = file_get_contents($design . '/' . $template);
    foreach (['fonts.css', 'fontawesome.min.css'] as $css) {
        check(str_contains($head, '/design/i18n/' . $css), "Missing $css in $template");
    }
    check(!preg_match('~<link\b[^>]+href=["\'](?:https?:)?//~i', $head), "External dependency in $template");
}
foreach (['i18n/fonts.css', 'i18n/fontawesome.min.css', 'x0doit/css/portfolio.css'] as $sheet) {
    $path = $design . '/' . $sheet;
    preg_match_all('~url\([\'"]?([^\'")]+\.woff2)[\'"]?\)~i', file_get_contents($path), $urls);
    check(!empty($urls[1]), "No local fonts in $sheet");
    foreach (array_unique($urls[1]) as $url) {
        $font = realpath(dirname($path) . '/' . $url);
        check($font && dirname($font) === realpath($design . '/i18n') &&
            file_get_contents($font, false, null, 0, 4) === 'wOF2', "Missing or invalid font $url");
    }
}

$pair = sodium_crypto_sign_keypair();
$secret = sodium_crypto_sign_secretkey($pair);
$key = base64_encode(sodium_crypto_sign_publickey($pair));
$path = 'design/x0doit/css/layout.css';
$baseline = str_repeat('0', 64);
$assets = [];
$makeRelease = static function (string $from, string $to, string $content) use ($root, $secret, $path, $baseline, &$assets): array {
    $stem = $from . '--' . $to;
    $zip = new ZipArchive();
    $zip->open($root . '/' . $stem . '.zip', ZipArchive::CREATE | ZipArchive::EXCL);
    $zip->addFromString($path, $content);
    $zip->close();
    $bytes = file_get_contents($root . '/' . $stem . '.zip');
    $manifest = sign_envelope([
        'format' => 1, 'from' => $from, 'version' => $to, 'schema' => 1,
        'size' => strlen($bytes), 'sha256' => hash('sha256', $bytes),
        'files' => [$path => ['old' => $baseline, 'new' => hash('sha256', $content)]],
    ], $secret);
    $entries = [];
    foreach (['.zip' => $bytes, '.json' => $manifest] as $extension => $data) {
        $name = $stem . $extension;
        $assets[$name] = $data;
        $entries[] = ['name' => $name, 'state' => 'uploaded', 'size' => strlen($data), 'digest' => 'sha256:' . hash('sha256', $data)];
    }
    return ['tag_name' => 'v' . $to, 'assets' => $entries];
};
$fetch = static function ($release, $asset, $limit) use (&$assets) {
    $bytes = $assets[$asset['name']];
    check(strlen($bytes) <= $limit, 'Limit exceeded');
    return $bytes;
};
$from = '0.1.1-rc.3';
$first = '0.1.1-rc.4';
$second = '0.1.1-rc.5';
$r1 = $makeRelease($from, $first, 'first');
$r2 = $makeRelease($from, $second, 'second');
$base = ['tag_name' => 'v' . $from, 'assets' => []];
mkdir($root . '/stable');
$dir = $root . '/stable';
check(synchronize([$from => $base, $first => $r1], $dir, $fetch, $key) === 1, 'First sync failed');
check(synchronize([$from => $base, $first => $r1], $dir, $fetch, $key) === 0, 'Sync is not idempotent');
check(synchronize([$from => $base, $first => $r1, $second => $r2], $dir, $fetch, $key) === 1, 'Upgrade sync failed');
$latest = file_get_contents($dir . '/' . $from . '.json');
check(verify_manifest($latest, $from, $second, $key)['version'] === $second, 'Latest version not served');
check(is_file($dir . '/' . $from . '--' . $first . '.zip'), 'Older ZIP removed');
check(synchronize([$from => $base, $first => $r1], $dir, $fetch, $key) === 0, 'Downgrade allowed');
check(file_get_contents($dir . '/' . $from . '.json') === $latest, 'Downgrade modified manifest');
rejects(fn() => verify_manifest($latest, $from, $second, RELEASE_KEY), 'Wrong signing key accepted');
rejects(fn() => verify_manifest($latest, $from, $first, $key), 'Wrong target accepted');
check(!compatible_channel('0.1.0', $second), 'Stable to RC accepted');
check(compatible_channel($second, '0.1.1'), 'RC to stable rejected');
$stable = $makeRelease($from, '0.1.1', 'stable');
$versions = [$from => $base, $first => $r1, $second => $r2, '0.1.1' => $stable];
check(synchronize($versions, $dir, $fetch, $key) === 1, 'Stable did not supersede the RC');
$promoted = file_get_contents($dir . '/' . $from . '.json');
verify_manifest($promoted, $from, '0.1.1', $key);
check(synchronize($versions, $dir, $fetch, $key) === 0, 'Stable publication is not idempotent');
check(file_get_contents($dir . '/' . $from . '.json') === $promoted, 'RC replaced stable manifest');
$rc = $makeRelease('0.1.1', '0.2.0-rc.1', 'preview');
$name = '0.1.1--0.2.0-rc.1';
$assets[$name . '.preview.json'] = $assets[$name . '.json'];
$rc['assets'][1]['name'] = $name . '.preview.json';
$next = $versions + ['0.2.0-rc.1' => $rc];
$preview = $root . '/preview';
mkdir($preview);
check(synchronize($next, $dir, $fetch, $key) === 0 && !is_file($dir . '/0.1.1.json'), 'Preview leaked into stable');
check(synchronize($next, $preview, $fetch, $key, true) === 2, 'Missing opt-in transition');
check(synchronize($next, $preview, $fetch, $key, true) === 0, 'Preview not idempotent');
$envelope = file_get_contents($preview . '/0.1.1.json');
rejects(fn() => verify_manifest($envelope, '0.1.1', '0.2.0-rc.1', $key), 'Preview verified as stable');
verify_manifest($envelope, '0.1.1', '0.2.0-rc.1', $key, true);
$next['0.2.0'] = $makeRelease('0.2.0-rc.1', '0.2.0', 'final');
check(synchronize($next, $preview, $fetch, $key, true) === 1, 'Preview cannot graduate to stable');
check(synchronize($next, $dir, $fetch, $key) === 1, 'Stable cannot receive the final version from an RC');
check(expected_changes(['core/config/db.php' => 'a'], ['core/config/db.php' => 'b']) === null, 'Runtime path accepted');
check(expected_changes(['core/config/content/en.json' => 'a'], ['core/config/content/en.json' => 'b']) === null, 'Content path accepted');
check(expected_changes(['core/install/schema.php' => 'a'], ['core/install/schema.php' => 'b']) === null, 'Schema change accepted');
check(expected_changes(['core/update/runner.php' => 'a'], ['core/update/runner.php' => 'b']) === null, 'Updater bootstrap change accepted');
check(expected_changes(['index.php' => 'a', $path => 'a'], ['index.php' => 'b', $path => 'b']) === null, 'Entry point change accepted');
mkdir($root . '/broken');
$bad = $assets[$from . '--' . $second . '.zip'];
$assets[$from . '--' . $second . '.zip'] = 'tampered';
rejects(fn() => synchronize([$from => $base, $second => $r2], $root . '/broken', $fetch, $key), 'Damaged archive accepted');
check(!is_file($root . '/broken/' . $from . '.json'), 'Manifest exposed before archive verification');
$assets[$from . '--' . $second . '.zip'] = $bad;
$envelope = json_decode($latest, true);
$payload = json_decode(base64_decode($envelope['payload']), true);
$payload['files']['uploads/private.png'] = ['old' => null, 'new' => $baseline];
rejects(fn() => verify_manifest(sign_envelope($payload, $secret), $from, $second, $key), 'Signed upload path accepted');

$table = ['columns' => ['id' => 'BIGINT UNSIGNED', 'lang' => 'VARCHAR(20)', 'text' => 'TEXT NULL'],
    'primary' => ['id', 'lang']];
$two = ['version' => 2, 'tables' => ['translations' => $table]];
$three = ['version' => 3, 'settings' => ['footer_title' => ['from' => 'Old', 'to' => 'New']]];
$plan = [$two, $three];
check(migration_pending([$two], $plan) === [$three], 'Wrong migration suffix');
check(migration_pending($plan, $plan) === [], 'Repeated an applied step');
rejects(fn() => migration_pending($plan, [$two]), 'Schema downgrade accepted');
rejects(fn() => migration_pending([$two], [['version' => 2, 'settings' => $three['settings']]]), 'Rewritten history accepted');
rejects(fn() => migration_validate([$three]), 'Missing revision accepted');
rejects(fn() => migration_validate([['version' => 2, 'tables' => ['accounts' => $table]]]), 'Base table accepted');
rejects(fn() => migration_validate([['version' => 2, 'sql' => 'SELECT 1']]), 'Unknown operation accepted');
$badTable = $table;
$badTable['columns']['id'] = 'BIGINT, extra INT';
rejects(fn() => migration_validate([['version' => 2, 'tables' => ['extra' => $badTable]]]), 'Invalid type accepted');
foreach (['legacy', 'bridge', 'next'] as $dir) mkdir("$root/$dir/core/install", 0700, true);
file_put_contents("$root/bridge/" . MIGRATION_PATH, migration_bytes([]));
file_put_contents("$root/next/" . MIGRATION_PATH, migration_bytes($plan));
check(migration_transition("$root/legacy", "$root/bridge") === [], 'Bridge upgrade blocked');
check(migration_transition("$root/legacy", "$root/next") === null, 'Bridge skipped');
check(migration_transition("$root/bridge", "$root/next") === $plan, 'Migration package blocked');
$migrationZip = "$root/migrations.zip";
$archive = new ZipArchive();
$archive->open($migrationZip, ZipArchive::CREATE | ZipArchive::EXCL);
$archive->addFromString(MIGRATION_PATH, migration_bytes($plan));
$archive->close();
$payload = ['format' => 1, 'from' => $from, 'version' => $second, 'schema' => 1, 'size' => filesize($migrationZip),
    'sha256' => hash_file('sha256', $migrationZip), 'files' => [MIGRATION_PATH => [
        'old' => hash('sha256', migration_bytes([])), 'new' => hash('sha256', migration_bytes($plan))]], 'migrations' => $plan];
verify_update_zip($migrationZip, verify_manifest(sign_envelope($payload, $secret), $from, $second, $key));
$payload['migrations'][1]['settings']['footer_title']['to'] = 'Different';
rejects(fn() => verify_update_zip($migrationZip, $payload), 'Archive/manifest migration mismatch accepted');
$payload['migrations'][1]['version'] = 4;
rejects(fn() => verify_manifest(sign_envelope($payload, $secret), $from, $second, $key), 'Broken step sequence accepted');
echo "Release synchronization tests passed.\n";

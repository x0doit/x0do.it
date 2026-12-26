<?php
// Run with an empty temporary directory. No web server or database required.
if (PHP_SAPI !== 'cli') exit;
define('Just', true);
define('ROOT_DIR', realpath($argv[1] ?? ''));
if (!ROOT_DIR || iterator_count(new FilesystemIterator(ROOT_DIR, FilesystemIterator::SKIP_DOTS))) {
    throw new RuntimeException('Usage: php tools/test-content.php <empty directory>');
}
require __DIR__ . '/../core/config/i18n.php';
require __DIR__ . '/../core/classes/content.php';

function check(bool $ok, string $case): void {
    if (!$ok) throw new RuntimeException($case);
}

$dir = ROOT_DIR . '/core/config/content';
mkdir($dir, 0700, true);
$project = ['id' => 5, 'title' => 'Maps', 'category' => 'all', 'descr' => "A\r\nB", 'tech' => 'PHP'];
$ru = [
    'projects' => [5 => [
        'title' => 'Карты',
        'descr' => ['source' => "A\nB", 'translation' => 'Маршрут'],
        'tech' => ['source' => 'PHP', 'translation' => 'No'],
    ]],
    'categories' => ['projects' => ['all' => 'Сервисы']],
    'gallery' => [5 => ['/a/p.png' => 'Карта', '/b/p.png' => 'Путь']],
];
file_put_contents("$dir/ru.json", json_encode($ru, JSON_THROW_ON_ERROR));
file_put_contents("$dir/en.json", '{"projects":{"5":{"title":"Maps"}}}');
file_put_contents("$dir/fr.json", '{broken');
foreach (['en', 'fr', 'uk'] as $language) {
    $GLOBALS['site_locale'] = $language;
    check(site_content_row('projects', $project) === $project, "Fallback: $language");
}
$GLOBALS['site_locale'] = 'ru';
$view = site_content_row('projects', $project);
check($view['descr'] === 'Маршрут' && $view['title'] === 'Карты', 'Current and legacy translations');
check($view['tech'] === 'PHP' && $project['title'] === 'Maps', 'Untranslated fields and original');
check(site_content_matches('маршрут', $project, $view) && site_content_matches('maps', $project, $view), 'Search');
check($view['category'] === 'Сервисы', 'Category label');
check(str_contains(site_project_filters([$view + ['category_key' => 'all']]), 'data-filter="category:all"'), 'Filter identity');
check(site_gallery_caption(5, '/a/p.png') === 'Карта' && site_gallery_caption(5, '/b/p.png') === 'Путь' &&
    site_gallery_caption(6, '/a/p.png') === '', 'Gallery identity');
$project['descr'] = 'Edited';
$view = site_content_row('projects', $project);
check($view['descr'] === 'Edited' && $view['title'] === 'Карты', 'Only stale field falls back');
check(!site_content_matches('маршрут', $project, $view), 'Stale translations cannot match search');
echo "Content translation tests passed.\n";

require __DIR__ . '/../core/admin/actions/uploads.php';
$gallery = array_map(static fn($n) => "/uploads/projects/1/gallery/$n.png", range(1, 37));
$gallery[] = 'https://example.test/' . str_repeat('a', 256) . '.png';
check(admin_split_media_list(admin_join_media_list($gallery)) === $gallery, 'Gallery truncated on edit');
$overflow = false;
try {
    admin_join_media_list([str_repeat('я', 32768)]);
} catch (RuntimeException $error) {
    $overflow = true;
}
check($overflow, 'Gallery exceeds TEXT byte limit');
echo "Gallery storage tests passed.\n";

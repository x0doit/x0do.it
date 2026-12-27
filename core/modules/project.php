<?php
/**
 * Author: github x0doit
 */

defined('Just') OR die('Hacking!');

$project_id = intval($_GET['id']);
if ($project_id <= 0) {
    header('Location: /');
    exit;
}

$project = $db->super_query("SELECT * FROM `" . DBPREFIX . "_projects` WHERE id = '{$project_id}'");

if (!$project) {
    header('Location: /');
    exit;
}

site_detail_page('projects', $project);
$project = site_content_row('projects', $project, single: true);
if (trim($project['descr'] ?? '') !== '') $config['descr'] = $project['descr'];
$_TITLE = $project['title'] . (' ' . tr('| Проект') . ' ') . site_name();

$tech_badges = '';
if (!empty($project['tech'])) {
    $techs = array_map('trim', explode(',', $project['tech']));
    foreach ($techs as $t) {
        if ($t === '') {
            continue;
        }
        $tech_badges .= '<span class="badge-secondary">' . htmlspecialchars($t, ENT_QUOTES, 'UTF-8') . '</span>';
    }
}

$gallery_section_html = '';
if (!empty($project['gallery'])) {
    $screenshots = array_values(array_filter(array_map('trim', explode(',', $project['gallery']))));
    $gallery_items_html = '';
    $gallery_count = count($screenshots);

    foreach ($screenshots as $index => $img) {
        $safe_img = htmlspecialchars($img, ENT_QUOTES, 'UTF-8');
        $caption = site_gallery_caption($project_id, $img);
        $safe_name = htmlspecialchars($caption, ENT_QUOTES, 'UTF-8');
        $alt = $caption !== '' ? $caption : $project['title'] . ' ' . tr('скриншот') . ' ' . ($index + 1);

        $gallery_items_html .= '
                        <button class="project-gallery-item" type="button" data-project-lightbox-src="' . $safe_img . '" data-project-lightbox-index="' . $index . '" data-project-lightbox-name="' . $safe_name . ('" aria-label="' . tr_html('Открыть скриншот') . ' ') . ($index + 1) . (' ' . tr('из') . ' ') . $gallery_count . '">
                            <img src="' . $safe_img . '" alt="' . htmlspecialchars($alt, ENT_QUOTES, 'UTF-8') . '" class="project-gallery-img" loading="lazy">
                            <span class="gallery-zoom-overlay" aria-hidden="true"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line><line x1="11" y1="8" x2="11" y2="14"></line><line x1="8" y1="11" x2="14" y2="11"></line></svg></span>
                        </button>';
    }

    if ($gallery_items_html !== '') {
        $gallery_section_html = ('
            <section class="project-gallery" aria-labelledby="project-gallery-title" data-project-gallery-carousel>
                <div class="project-gallery-head">
                    <h3 class="project-gallery-title" id="project-gallery-title">' . tr_html('Галерея скриншотов') . '</h3>
                    <div class="project-gallery-controls" aria-label="' . tr_html('Навигация галереи') . '">
                        <button class="project-gallery-nav" type="button" data-project-gallery-scroll="-1" aria-label="' . tr_html('Предыдущие скриншоты') . '"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" width="18" height="18" aria-hidden="true" focusable="false"><path d="m15 18-6-6 6-6"></path></svg></button>
                        <span class="project-gallery-counter" data-project-gallery-counter>1 / ') . $gallery_count . ('</span>
                        <button class="project-gallery-nav" type="button" data-project-gallery-scroll="1" aria-label="' . tr_html('Следующие скриншоты') . '"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" width="18" height="18" aria-hidden="true" focusable="false"><path d="m9 18 6-6-6-6"></path></svg></button>
                    </div>
                </div>
                <div class="project-gallery-shell">
                    <div class="project-gallery-grid" data-project-gallery-rail data-project-lightbox-gallery>
') . $gallery_items_html . '
                    </div>
                </div>
            </section>';
    }
}

$tpl->set('project_detail', [
    '{id}' => $project['id'],
    '{title}' => htmlspecialchars($project['title'], ENT_QUOTES, 'UTF-8'),
    '{category}' => htmlspecialchars($project['category'], ENT_QUOTES, 'UTF-8'),
    '{descr}' => htmlspecialchars($project['descr'], ENT_QUOTES, 'UTF-8'),
    '{full-descr}' => nl2br(htmlspecialchars(trim($project['full_descr'] ?? '') !== '' ? $project['full_descr'] : $project['descr'], ENT_QUOTES, 'UTF-8')),
    '{tech}' => $tech_badges,
    '{image}' => htmlspecialchars($project['image'], ENT_QUOTES, 'UTF-8'),
    '{link}' => htmlspecialchars($project['link'], ENT_QUOTES, 'UTF-8'),
    '{gallery-section}' => $gallery_section_html
], false, 'content');
?>

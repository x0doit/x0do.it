<?php
/**
 * Author: github x0doit
 */

defined('Just') OR die('Hacking!');

$_TITLE = (tr('Все проекты | Портфолио') . ' ') . site_name();

$search_query = site_content_query();
$rows = $db->super_query("SELECT id, title, category, descr, full_descr, tech, image FROM `" . DBPREFIX . "_projects` ORDER BY id DESC", true);
$projects = [];
$db_projects = [];
foreach ($rows as $row) {
    $project = site_content_row('projects', $row);
    $project['category_key'] = $row['category'];
    $projects[] = $project;
    if (site_content_matches($search_query, $row, $project)) $db_projects[] = $project;
}
$GLOBALS['page_locales'] = site_list_locales('projects', $rows);
$projects_html = '';

if (is_array($db_projects) && count($db_projects) > 0) {
    $idx = 0;
    $gradients = ['gradient-2', 'gradient-3', 'gradient-1'];
    $layouts = ['square', 'square', 'square']; // All equal dimensions on catalog

    foreach ($db_projects as $project) {
        $g_class = $gradients[$idx % 3];
        $p_item_class = 'post-item-' . (($idx % 3) + 1);
        
        $tech_badges = '';
        if (!empty($project['tech'])) {
            $tech_arr = explode(',', $project['tech']);
            foreach ($tech_arr as $t) {
                $tech_badges .= '<span class="badge-secondary">' . htmlspecialchars(trim($t), ENT_QUOTES, 'UTF-8') . '</span>';
            }
        }

        $projects_html .= '<li class="' . $p_item_class . ' ' . $layouts[$idx % 3] . '" data-category="category:' . htmlspecialchars($project['category_key'], ENT_QUOTES, 'UTF-8') . '">';
        $projects_html .= '  <a href="/' . site_locale() . '/project/' . $project['id'] . '" class="' . $g_class . '">';
        $projects_html .= '    <div class="post-item-container" style="background-image: linear-gradient(rgba(0,0,0,0.15), rgba(0,0,0,0.55)), url(' . htmlspecialchars($project['image'], ENT_QUOTES, 'UTF-8') . '); background-size: cover; background-position: center;">';
        $projects_html .= '      <span class="post-item-icon">';
        $projects_html .= '        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" stroke="currentColor"><path d="M7 17L17 7M7 7h10v10"/></svg>';
        $projects_html .= '      </span>';
        $projects_html .= '      <span class="post-item-date">' . htmlspecialchars($project['category'], ENT_QUOTES, 'UTF-8') . '</span>';
        $projects_html .= '      <div class="post-item-wrapper">';
        $projects_html .= '        <h3 class="post-item-title">' . htmlspecialchars($project['title'], ENT_QUOTES, 'UTF-8') . '</h3>';
        $projects_html .= '        <p class="post-item-description">' . htmlspecialchars($project['descr'], ENT_QUOTES, 'UTF-8') . '</p>';
        $projects_html .= '      </div>';
        $projects_html .= '      <div class="post-item-categories">' . $tech_badges . '</div>';
        $projects_html .= '    </div>';
        $projects_html .= '  </a>';
        $projects_html .= '</li>';

        $idx++;
    }
} else {
    $projects_html = ('<div class="empty-blog-message"><p>' . tr_html('Проекты не найдены.') . '</p></div>');
}

// Отдаем только контент при AJAX запросе для SPA поиска
if (ajaxCheck() && isset($_GET['search_ajax'])) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'status' => 'success',
        'html' => $projects_html
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$tpl->set('projects_list', [
    '{projects}' => $projects_html,
    '{project_filters}' => site_project_filters($projects),
    '{query}' => htmlspecialchars($search_query, ENT_QUOTES, 'UTF-8')
], false, 'content');
?>

<?php
/**
 * Author: github x0doit
 */

defined('Just') OR die('Hacking!');

$_TITLE = $config['title'];

$owner = site_owner_profile();
foreach ([
    'hero_greeting' => 'Привет,',
    'hero_intro_prefix' => 'Я',
    'intro_text' => 'Я проектирую и разрабатываю интерактивные веб-экосистемы, в которых код и дизайн дополняют друг друга. Базируясь на концептах Google Material Design 3 и Material You, я создаю интуитивно понятные интерфейсы и оптимизированную серверную архитектуру на PHP/Node.js.',
    'about_link_text' => 'Обо мне',
    'scroll_hint' => 'Листайте ниже',
    'services_title' => 'Мои навыки & Услуги',
    'theme_chips_label' => 'Акцент темы:',
    'portfolio_title' => 'Моё портфолио',
    'portfolio_button_text' => 'Смотреть все проекты',
    'contact_title' => 'Обсудить проект',
    'contact_subtitle' => 'Заполните форму ниже, чтобы запустить процесс проектирования вашей идеи',
    'contact_name_label' => 'Ваше имя',
    'contact_email_label' => 'Электронная почта',
    'contact_message_label' => 'Детали вашей идеи...',
    'contact_submit_text' => 'Отправить сообщение',
] as $key => $source) {
    if (isset($owner[$key])) $owner[$key] = site_stock_text((string)$owner[$key], $source);
}
$owner_defaults = site_default_owner_profile();
$owner_text = function($key) use ($owner, $owner_defaults) {
    $value = trim((string)($owner[$key] ?? ''));
    return $value !== '' ? $value : (string)($owner_defaults[$key] ?? '');
};
$owner_stats = site_owner_stats();
$owner_services = site_owner_services();
foreach ($owner_stats as &$stat) {
    foreach (['Лет коммерческого опыта', 'Реализованных проектов', 'Позитивных отзывов'] as $source) {
        $stat['label'] = site_stock_text((string)$stat['label'], $source);
    }
}
unset($stat);
foreach ($owner_services as &$service) {
    foreach ([
        'Я создаю адаптивные интерфейсы с акцентом на удобство пользователя. От проектирования вайрфреймов в Figma до построения гибких дизайн-систем с интерактивными Material-компонентами и плавными микро-анимациями.',
        'Интеграция интерактивного фронтенда с использованием современных стандартов: семантический HTML5, сложные CSS Grid/Flexbox макеты, чистый JS (ES6+), а также реактивные фреймворки (Next.js, Vite). Особое внимание уделяю скорости загрузки и оптимизации рендеринга.',
        'Разработка серверной части с использованием ООП, MVC и современных паттернов. Проектирование RESTful API, интеграция с реляционными (MySQL, PostgreSQL) и нереляционными БД, кэширование через Redis и контейнеризация в Docker.'
    ] as $source) {
        $service['descr'] = site_stock_text((string)$service['descr'], $source);
    }
}
unset($service);

$projects = [];
foreach ($db->super_query("SELECT * FROM `" . DBPREFIX . "_projects` ORDER BY id DESC", true) as $project) {
    $projects[] = [
        'id' => $project['id'],
        'title' => $project['title'],
        'category' => $project['category'],
        'descr' => $project['descr'],
        'tech' => array_map('trim', explode(',', $project['tech'])),
        'image' => $project['image'],
        'link' => '/project/' . $project['id'],
    ];
}

// Генерация разметки проектов (асимметричная сетка Théo Martin)
$projectCategoryLabels = [
    'Web App' => (tr('Приложения')),
    'Tool' => (tr('Инструменты')),
    'Backend' => (tr('Бэкенд')),
];

$projectCategoryCounts = [];
foreach ($projects as $project) {
    $categoryKey = (string)$project['category'];
    $projectCategoryCounts[$categoryKey] = ($projectCategoryCounts[$categoryKey] ?? 0) + 1;
}

$projectFiltersHtml = ('<button class="filter-btn active" data-filter="all">' . tr_html('Избранные проекты') . '</button>');
foreach ($projectCategoryLabels as $categoryKey => $categoryLabel) {
    if (($projectCategoryCounts[$categoryKey] ?? 0) < 1) {
        continue;
    }

    $projectFiltersHtml .= '<button class="filter-btn" data-filter="' . htmlspecialchars($categoryKey, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($categoryLabel, ENT_QUOTES, 'UTF-8') . '</button>';
}

foreach ($projectCategoryCounts as $categoryKey => $count) {
    if (isset($projectCategoryLabels[$categoryKey]) || $count < 1) {
        continue;
    }

    $projectFiltersHtml .= '<button class="filter-btn" data-filter="' . htmlspecialchars($categoryKey, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($categoryKey, ENT_QUOTES, 'UTF-8') . '</button>';
}

$projectsHtml = '';
$idx = 0;

$gradients = ['gradient-2', 'gradient-3', 'gradient-1'];
$homeProjectIds = array_fill_keys(site_home_project_ids($projects), true);
$featuredCount = count($homeProjectIds);
$featuredIndex = 0;

foreach ($projects as $project) {
    $categoryKey = (string)$project['category'];
    $isAllFeatured = isset($homeProjectIds[$project['id']]);

    // Циклический выбор классов для раскладки и градиентов
    $g_class = $gradients[$idx % 3];
    $layoutIndex = $isAllFeatured ? $featuredIndex++ : $idx;
    $l_class = 'square';
    if ($isAllFeatured && $featuredCount === 1) {
        $l_class = 'wide';
    } elseif ($isAllFeatured && $featuredCount % 2 === 1 && $layoutIndex === 0) {
        $l_class = 'tall';
    }
    $p_item_class = 'post-item-' . (($layoutIndex % 3) + 1);
    $hidden_class = $isAllFeatured ? '' : ' hidden';
    $hidden_attrs = $isAllFeatured ? '' : ' aria-hidden="true" inert';
    
    $projectsHtml .= '<li class="' . $p_item_class . ' ' . $l_class . $hidden_class . '" data-category="' . htmlspecialchars($project['category'], ENT_QUOTES, 'UTF-8') . '" data-all-featured="' . ($isAllFeatured ? '1' : '0') . '"' . $hidden_attrs . '>';
    $projectsHtml .= '  <a href="' . htmlspecialchars($project['link'], ENT_QUOTES, 'UTF-8') . '" class="' . $g_class . '" ' . (strpos($project['link'], 'http') === 0 ? 'target="_blank" rel="noopener noreferrer"' : '') . '>';
    $projectsHtml .= '    <div class="post-item-container" style="background-image: linear-gradient(rgba(0,0,0,0.1), rgba(0,0,0,0.4)), url(' . htmlspecialchars($project['image'], ENT_QUOTES, 'UTF-8') . '); background-size: cover; background-position: center;">';
    $projectsHtml .= '      <span class="post-item-icon">';
    $projectsHtml .= '        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" stroke="currentColor"><path d="M7 17L17 7M7 7h10v10"/></svg>';
    $projectsHtml .= '      </span>';
    $projectsHtml .= '      <span class="post-item-date">' . htmlspecialchars($project['category'], ENT_QUOTES, 'UTF-8') . '</span>';
    $projectsHtml .= '      <div class="post-item-wrapper">';
    $projectsHtml .= '        <h3 class="post-item-title">' . htmlspecialchars($project['title'], ENT_QUOTES, 'UTF-8') . '</h3>';
    $projectsHtml .= '        <p class="post-item-description">' . htmlspecialchars($project['descr'], ENT_QUOTES, 'UTF-8') . '</p>';
    $projectsHtml .= '      </div>';
    $projectsHtml .= '      <div class="post-item-categories">';
    foreach ($project['tech'] as $t) {
        $projectsHtml .= '        <span class="badge-secondary">' . htmlspecialchars($t, ENT_QUOTES, 'UTF-8') . '</span>';
    }
    $projectsHtml .= '      </div>';
    $projectsHtml .= '    </div>';
    $projectsHtml .= '  </a>';
    $projectsHtml .= '</li>';
    
    $idx++;
}

$statsHtml = '';
foreach ($owner_stats as $stat) {
    if (isset($stat['is_active']) && intval($stat['is_active']) !== 1) {
        continue;
    }

    $label = trim((string)($stat['label'] ?? ''));
    if ($label === '') {
        continue;
    }

    $target = max(0, intval($stat['value'] ?? 0));
    $suffix = trim((string)($stat['suffix'] ?? ''));
    $statsHtml .= '<div class="m3-stat-item">';
    $statsHtml .= '<span class="m3-stat-number" data-target="' . $target . '" data-suffix="' . htmlspecialchars($suffix, ENT_QUOTES, 'UTF-8') . '">0' . htmlspecialchars($suffix, ENT_QUOTES, 'UTF-8') . '</span>';
    $statsHtml .= '<span class="m3-stat-label">' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</span>';
    $statsHtml .= '</div>';
}

$servicesHtml = '';
$servicesJson = [];
$serviceIndex = 0;
foreach ($owner_services as $service) {
    if (isset($service['is_active']) && intval($service['is_active']) !== 1) {
        continue;
    }

    $title = trim((string)($service['title'] ?? ''));
    if ($title === '') {
        continue;
    }

    $serviceIndex++;
    $serviceId = intval($service['id'] ?? 0);
    $collapseId = 'owner-service-' . ($serviceId > 0 ? $serviceId : $serviceIndex);
    $number = str_pad((string)$serviceIndex, 2, '0', STR_PAD_LEFT);
    $descr = trim((string)($service['descr'] ?? ''));
    $tags = array_values(array_filter(array_map('trim', preg_split('/[,\\r\\n]+/', (string)($service['tags'] ?? '')) ?: [])));

    $servicesHtml .= '<div class="accordion">';
    $servicesHtml .= '<button type="button" class="accordion-btn" data-accordion-toggle aria-expanded="false" aria-controls="' . htmlspecialchars($collapseId, ENT_QUOTES, 'UTF-8') . '">';
    $servicesHtml .= '<span class="accordion-number">' . htmlspecialchars($number, ENT_QUOTES, 'UTF-8') . '</span><span class="accordion-title">' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</span>';
    $servicesHtml .= '<svg class="accordion-icon" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" stroke="currentColor"><path d="M7 17L17 7M7 7h10v10"/></svg>';
    $servicesHtml .= '</button>';
    $servicesHtml .= '<div class="accordion-collapse" id="' . htmlspecialchars($collapseId, ENT_QUOTES, 'UTF-8') . '"><div class="accordion-content-inner">';
    if ($descr !== '') {
        $servicesHtml .= '<p>' . nl2br(htmlspecialchars($descr, ENT_QUOTES, 'UTF-8')) . '</p>';
    }
    if ($tags) {
        $servicesHtml .= '<div class="accordion-tags">';
        foreach ($tags as $tag) {
            $servicesHtml .= '<span class="tag-badge">' . htmlspecialchars($tag, ENT_QUOTES, 'UTF-8') . '</span>';
        }
        $servicesHtml .= '</div>';
    }
    $servicesHtml .= '</div></div></div>';

    $servicesJson[$title] = $tags;
}

// Рендеринг шаблона через шаблонизатор
$tpl->set('portfolio', [
    '{theme}' => '/design/' . $config['theme'],
    '{hero-greeting}' => htmlspecialchars($owner['hero_greeting'] ?? '', ENT_QUOTES, 'UTF-8'),
    '{hero-intro-prefix}' => htmlspecialchars($owner['hero_intro_prefix'] ?? '', ENT_QUOTES, 'UTF-8'),
    '{hero-name}' => htmlspecialchars($owner['nickname'] ?? site_developer_name(), ENT_QUOTES, 'UTF-8'),
    '{hero-intro-suffix}' => htmlspecialchars($owner['hero_intro_suffix'] ?? '', ENT_QUOTES, 'UTF-8'),
    '{hero-role-line-1}' => htmlspecialchars($owner['hero_role_line_1'] ?? '', ENT_QUOTES, 'UTF-8'),
    '{hero-role-line-2}' => htmlspecialchars($owner['hero_role_line_2'] ?? '', ENT_QUOTES, 'UTF-8'),
    '{hero-intro-text}' => nl2br(htmlspecialchars($owner['intro_text'] ?? '', ENT_QUOTES, 'UTF-8')),
    '{about-link-text}' => htmlspecialchars($owner['about_link_text'] ?? (tr('Обо мне')), ENT_QUOTES, 'UTF-8'),
    '{scroll-hint}' => htmlspecialchars($owner['scroll_hint'] ?? '', ENT_QUOTES, 'UTF-8'),
    '{stats}' => $statsHtml,
    '{services-title}' => htmlspecialchars($owner['services_title'] ?? (tr('Мои навыки & Услуги')), ENT_QUOTES, 'UTF-8'),
    '{services}' => $servicesHtml,
    '{theme-chips-label}' => htmlspecialchars($owner_text('theme_chips_label'), ENT_QUOTES, 'UTF-8'),
    '{portfolio-title}' => htmlspecialchars($owner_text('portfolio_title'), ENT_QUOTES, 'UTF-8'),
    '{portfolio-button-text}' => htmlspecialchars($owner_text('portfolio_button_text'), ENT_QUOTES, 'UTF-8'),
    '{contact-title}' => htmlspecialchars($owner_text('contact_title'), ENT_QUOTES, 'UTF-8'),
    '{contact-subtitle}' => htmlspecialchars($owner_text('contact_subtitle'), ENT_QUOTES, 'UTF-8'),
    '{contact-name-label}' => htmlspecialchars($owner_text('contact_name_label'), ENT_QUOTES, 'UTF-8'),
    '{contact-email-label}' => htmlspecialchars($owner_text('contact_email_label'), ENT_QUOTES, 'UTF-8'),
    '{contact-message-label}' => htmlspecialchars($owner_text('contact_message_label'), ENT_QUOTES, 'UTF-8'),
    '{contact-submit-text}' => htmlspecialchars($owner_text('contact_submit_text'), ENT_QUOTES, 'UTF-8'),
    '{projects}' => $projectsHtml,
    '{project_filters}' => $projectFiltersHtml,
    '{featured-empty-hidden}' => $featuredCount ? 'hidden' : '',
    '{skills_json}' => htmlspecialchars(json_encode($servicesJson, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'),
    '{projects_json}' => htmlspecialchars(json_encode($projects, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'),
    '{contact-info-grid}' => site_contact_info_grid_html(),
], [
    'has-stats' => $statsHtml !== '',
    'has-services' => $servicesHtml !== '',
    'has-projects' => $projects !== [],
], 'content');
?>

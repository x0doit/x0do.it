<!-- Author: github x0doit -->
<!DOCTYPE html>
<html lang="{locale}">
<head>
    <title>{title}</title>
    <meta charset="UTF-8">
    {locale-head}
    <meta name="description" content="{description}">
    <meta name="keywords" content="{keywords}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="index, follow">
    <link rel="shortcut icon" href="{favicon-url}">
    {head-assets}
    
    <!-- Подключение FontAwesome для иконок -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" referrerpolicy="no-referrer">

    <!-- Подключение стилей портфолио -->
    <link rel="stylesheet" href="{theme}/css/portfolio.css?v={portfolio-css-version}">
    <!-- Шрифты Google Fonts для премиального гротеск-стиля -->
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@500;700;800&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{theme}/css/layout.css?v={layout-css-version}">
    <link rel="stylesheet" href="{theme}/css/post.css?v={post-css-version}">
    <link rel="stylesheet" href="{theme}/css/project.css?v={project-css-version}">
    <link rel="stylesheet" href="{theme}/css/auth.css?v={auth-css-version}">
    <link rel="stylesheet" href="{theme}/css/profile.css?v={profile-css-version}">
</head>
<body>

    <!-- Шапка сайта в стиле Théo Martin -->
    <header class="m3-app-header">
        <div class="m3-app-header__container">
            <a href="/" class="m3-logo">
                {site-logo-mark}
                <span>{site-name}</span>
            </a>
            <div class="m3-header-actions">
            <nav class="m3-nav" id="m3-header-nav">
                <a href="/" class="m3-nav__link">{i18n:d328e53dc4561e09}</a>
                <a href="/blog" class="m3-nav__link">{i18n:c31cdbd07e6cc3a2}</a>
                [login]
                [admin]
                <a href="/cpanel" class="m3-nav__link admin-btn-link" title="{i18n:06488efde0ff376f}"><i class="fas fa-cog"></i></a>
                [/admin]
                <a href="/{my-alias}" class="m3-nav__link nav-profile-chip" id="nav-profile-link">
                    <img src="{my-avatar}" alt="{my-name}" class="nav-avatar">
                    <span>{my-name}</span>
                </a>
                <a href="/logout" class="m3-nav__link logout-btn" id="nav-logout-btn" title="{i18n:5690c2e63b9da5a0}"><i class="fas fa-sign-out-alt"></i></a>
                [else-login]
                <a href="/login" class="m3-nav__link login-btn" id="nav-login-link"><i class="fas fa-user-circle"></i> {i18n:8fc9ab2eeb38ad7a}</a>
                [/login]
            </nav>
            {language-switch}
            <button class="m3-mobile-nav-toggle" id="mobile-nav-toggle" type="button" aria-label="{i18n:b2bbe9885780442c}" aria-expanded="false" aria-controls="m3-header-nav">
                <i class="fas fa-bars"></i>
            </button>
            </div>
        </div>
    </header>

    <!-- Основной контейнер контента -->
    <main class="m3-main-content">
        <div id="spa-content">
            {content}
        </div>
    </main>

    <!-- Подвал сайта -->
    <footer class="m3-app-footer">
        <div class="footer-container">
            {footer-title}
            
            {footer-social-nav}

            {footer-made}
            
            {footer-copyright}
        </div>
    </footer>

    <!-- Глобальные скрипты (SPA Router & Material You) -->
    <script src="{theme}/js/portfolio.js?v={asset-version}"></script>
    <script src="{theme}/js/auth.js?v={auth-js-version}"></script>
    <script src="{theme}/js/profile.js?v={profile-js-version}"></script>
    <script src="{theme}/js/comments.js?v={comments-js-version}"></script>
</body>
</html>

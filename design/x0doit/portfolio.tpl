<div class="m3-portfolio-container" id="m3-portfolio-root">

    <!-- HERO SECTION -->
    <section class="home-hero">
        <div class="home-main-title-wrapper">
            <h1 class="home-main-title">
                <span>{hero-greeting}</span> 
                <span>{hero-intro-prefix} <span class="highlight">{hero-name}</span>{hero-intro-suffix}</span> 
                <span>{hero-role-line-1}</span> 
                <span>{hero-role-line-2}</span>
            </h1>
            <!-- Интерактивный Blob-элемент, служащий также кнопкой кастомизации цвета -->
            <button type="button" class="hero-blob-wrapper" data-portfolio-action="random-theme" title="{i18n:7e532a672d1ea81e}" aria-label="{i18n:e329477471d96e65}">
                <svg class="hero-blob" width="120" height="120" viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
                    <path d="M15 75C5 60 20 20 50 10C80 0 95 40 85 70C75 100 25 90 15 75Z" fill="var(--md-sys-color-primary)"/>
                </svg>
                <div class="blob-inner-icon"><i class="fas fa-palette"></i></div>
            </button>
        </div>

        <div class="home-hero-about">
            <div class="home-hero-about-link">
                [has-services]
                <a href="#skills">{about-link-text} <svg width="32" height="32" viewBox="0 0 32 32" fill="none" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" stroke="currentColor" aria-hidden="true" focusable="false"><path d="M5 16h22M18 7l9 9-9 9"/></svg></a>
                [/has-services]
            </div>
            <p class="hero-intro-text">
                {hero-intro-text}
            </p>
        </div>
        
        <!-- Быстрый выбор акцентного цвета -->
        <div class="theme-color-chips">
            <span class="chips-label">{theme-chips-label}</span>
            <div class="chips-list">
                <button class="color-chip active" style="background-color: #7B5199;" data-color="#7B5199" aria-label="{i18n:f34c8ac29c824efc}"></button>
                <button class="color-chip" style="background-color: #008080;" data-color="#008080" aria-label="{i18n:94e3910b11c921ec}"></button>
                <button class="color-chip" style="background-color: #FF6B6B;" data-color="#FF6B6B" aria-label="{i18n:731c7ce358574861}"></button>
                <button class="color-chip" style="background-color: #2ECC71;" data-color="#2ECC71" aria-label="{i18n:b72c56a0eb4d11f5}"></button>
                <button class="color-chip" style="background-color: #3498DB;" data-color="#3498DB" aria-label="{i18n:3a14ef9fbd49959d}"></button>
                <input type="color" id="m3-theme-color-picker" value="#7B5199" class="m3-hex-color-picker" title="{i18n:f8d21037444a4402}">
            </div>
        </div>

        <div class="home-hero-scroll">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" stroke="currentColor"><path d="M12 5v14M5 12l7 7 7-7"/></svg> {scroll-hint}
        </div>
    </section>

    <!-- СТАТИСТИКА -->
    [has-stats]<section class="m3-stats-section">
        {stats}
    </section>[/has-stats]

    <!-- SERVICES / ACCORDIONS SECTION -->
    [has-services]<section class="home-services" id="skills">
        <h2 class="home-title">{services-title}</h2>
        <div class="services-accordion-wrapper">
            {services}
        </div>
    </section>[/has-services]

    <!-- PORTFOLIO PROJECTS SECTION -->
    [has-projects]<section class="home-last" id="projects">
        <h2 class="home-title">{portfolio-title}</h2>
        
        <!-- Минималистичные фильтры -->
        <div class="portfolio-filters" id="projects-filter-chips">
            {project_filters}
        </div>

        <ul class="post-list" id="portfolio-projects-list">
            <!-- Проекты рендерятся динамически из базы данных.
                 Ниже представлена сетка, наполняемая PHP-кодом -->
            {projects}
        </ul>
        <p id="portfolio-featured-empty" {featured-empty-hidden}>{i18n:fa3ee86773970cc5}</p>

        <div style="text-align: center; margin-top: 50px;">
            <a href="{locale-root}/projects" class="m3-button m3-button--filled" style="display: inline-flex; align-items: center; gap: 8px; text-decoration: none;">
                <span>{portfolio-button-text}</span>
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
            </a>
        </div>
    </section>[/has-projects]

    <!-- CONTACT FORM SECTION -->
    <section class="m3-section" id="contact">
        <div class="m3-section-header">
            <h2 class="home-title">{contact-title}</h2>
            <p class="contact-subtitle">{contact-subtitle}</p>
        </div>

        <div class="m3-contact-wrapper">
            <form class="m3-contact-form" id="portfolio-contact-form" data-portfolio-form="contact">
                <div class="m3-text-field">
                    <input type="text" id="contact-name" class="m3-text-field__input" required placeholder=" ">
                    <label for="contact-name" class="m3-text-field__label">{contact-name-label}</label>
                    <div class="m3-text-field__indicator"></div>
                </div>

                <div class="m3-text-field">
                    <input type="email" id="contact-email" class="m3-text-field__input" required placeholder=" ">
                    <label for="contact-email" class="m3-text-field__label">{contact-email-label}</label>
                    <div class="m3-text-field__indicator"></div>
                </div>

                <div class="m3-text-field m3-text-field--textarea">
                    <textarea id="contact-message" class="m3-text-field__input" required placeholder=" " rows="4"></textarea>
                    <label for="contact-message" class="m3-text-field__label">{contact-message-label}</label>
                    <div class="m3-text-field__indicator"></div>
                </div>

                <button type="submit" class="m3-button m3-button--filled m3-ripple" id="form-submit-btn">
                    <span class="m3-button__label">{contact-submit-text} <i class="fas fa-paper-plane" style="margin-left: 8px;"></i></span>
                </button>

                <div class="m3-form-status" id="contact-form-status"></div>
            </form>

            {contact-info-grid}
        </div>
    </section>

</div>

<!-- Скрытые JSON-данные для использования в JS -->
<div id="m3-portfolio-data" style="display:none;" 
     data-skills-json="{skills_json}"
     data-projects-json="{projects_json}">
</div>

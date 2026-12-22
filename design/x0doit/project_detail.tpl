<!-- Author: github x0doit -->
<div class="project-detail-container">
    <div class="project-detail-header">
        <div class="project-detail-hero" style="background-image: url('{image}');">
            <div class="project-detail-hero-content">
                <div class="project-detail-meta">{category}</div>
                <h1 class="project-detail-title">{title}</h1>
                <div class="project-tech-badges">{tech}</div>
            </div>
        </div>
    </div>

    <div class="project-detail-body">
        <div class="project-main-info">
            <h2>{i18n:e31b280a5c624d31}</h2>
            <p>{full-descr}</p>

            {gallery-section}
        </div>

        <div class="project-sidebar-info">
            <div class="sidebar-card">
                <h3>{i18n:cad123465b9eec0c}</h3>
                <a href="{link}" class="m3-button m3-button--filled sidebar-action-btn" target="_blank" rel="noopener noreferrer">
                    <span>{i18n:c26f6790207ab79d}</span>
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg>
                </a>
            </div>

            <div class="sidebar-card">
                <h3>{i18n:4e90074f740b0f43}</h3>
                <div class="sidebar-tech-list">
                    {tech}
                </div>
            </div>

            <div class="sidebar-card">
                <h3>{i18n:41f780fdee89f896}</h3>
                <div class="project-detail-meta" style="color: var(--md-sys-color-primary); font-size: 1rem; margin: 0;">
                    {category}
                </div>
            </div>
        </div>
    </div>
</div>

<div class="m3-lightbox" id="m3-project-lightbox" data-project-lightbox-backdrop aria-hidden="true">
    <div class="m3-lightbox__overlay" data-project-lightbox-overlay></div>
    <button class="m3-lightbox-close" type="button" data-project-lightbox-close aria-label="{i18n:1734288dfd9da933}">×</button>
    <div class="m3-lightbox__stage" aria-label="{i18n:f8c870a2b0ffbb1c}">
        <button class="m3-lightbox__peek" type="button" data-project-lightbox-prev-preview aria-label="{i18n:674eff2aea3491b4}"></button>
        <div class="m3-lightbox__main"></div>
        <button class="m3-lightbox__peek" type="button" data-project-lightbox-next-preview aria-label="{i18n:9074db0d53fcf679}"></button>
    </div>
    <button class="m3-lightbox__arrow m3-lightbox__arrow--prev" type="button" data-project-lightbox-prev aria-label="{i18n:674eff2aea3491b4}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="22" height="22" aria-hidden="true" focusable="false"><path d="m15 18-6-6 6-6"></path></svg></button>
    <button class="m3-lightbox__arrow m3-lightbox__arrow--next" type="button" data-project-lightbox-next aria-label="{i18n:9074db0d53fcf679}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="22" height="22" aria-hidden="true" focusable="false"><path d="m9 18 6-6-6-6"></path></svg></button>
    <div class="m3-lightbox__carousel">
        <span class="m3-lightbox__carousel-name"></span>
        <div class="m3-lightbox__carousel-dots" aria-hidden="true"></div>
        <span class="m3-lightbox__carousel-counter"></span>
    </div>
    <span class="m3-lightbox__hint">{i18n:39b01357362611a4}</span>
</div>

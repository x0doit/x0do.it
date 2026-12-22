<!-- Author: github x0doit -->
<div class="m3-portfolio-container" style="padding-top: 40px;">
    
    <div class="home-main-title-wrapper" style="margin-bottom: 40px;">
        <h1 class="home-main-title">
            <span>{i18n:33c1e241f649d4c8}</span>
            <span class="highlight">{i18n:bb9ec32d295c80c3}</span>
        </h1>
    </div>

    <!-- Поиск и фильтрация -->
    <div style="margin-bottom: 40px; display: flex; flex-direction: column; gap: 20px;">
        <!-- Поисковое поле MD3 -->
        <div class="m3-text-field" style="max-width: 500px; margin-bottom: 0;">
            <input type="text" id="projects-search-input" class="m3-text-field__input" placeholder=" " value="{query}" data-portfolio-search="projects">
            <label for="projects-search-input" class="m3-text-field__label">{i18n:6d6aeb9ea22e37aa}</label>
            <svg class="m3-text-field__icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
        </div>

        <!-- Фильтры категорий -->
        <div class="portfolio-filters" id="catalog-filter-chips">
            <button class="filter-btn active" data-filter="all">{i18n:05fa28088d463aed}</button>
            <button class="filter-btn" data-filter="Web App">{i18n:39c4b42c8d113072}</button>
            <button class="filter-btn" data-filter="Tool">{i18n:4e90074f740b0f43}</button>
            <button class="filter-btn" data-filter="Backend">{i18n:bbb24ed8ac575d94}</button>
        </div>
    </div>

    <!-- Сетка проектов -->
    <div class="home-last" style="border-top: none; padding-top: 0;">
        <ul class="post-list" id="catalog-projects-list">
            {projects}
        </ul>
    </div>
</div>

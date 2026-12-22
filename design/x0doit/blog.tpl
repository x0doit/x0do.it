<!-- Author: github x0doit -->
<div class="m3-portfolio-container" style="padding-top: 40px;">
    
    <div class="home-main-title-wrapper" style="margin-bottom: 40px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 20px;">
        <h1 class="home-main-title">
            <span>{i18n:f05fd4110dbe243d}</span>
            <span class="highlight">{i18n:6a7786932c04a657}</span>
        </h1>
        
        [admin]
        <div>
            <a href="/cpanel/blog" class="m3-button" style="display: inline-flex; align-items: center; gap: 8px; text-decoration: none;">
                <i class="fas fa-newspaper"></i>
                <span>{i18n:72d3d0071107f980}</span>
            </a>
        </div>
        [/admin]
    </div>

    <!-- Поиск по блогу -->
    <div style="margin-bottom: 45px; max-width: 500px;">
        <div class="m3-text-field" style="margin-bottom: 0;">
            <input type="text" id="blog-search-input" class="m3-text-field__input" placeholder=" " value="{query}" data-portfolio-search="blog">
            <label for="blog-search-input" class="m3-text-field__label">{i18n:d15b3abf99a7dfdb}</label>
            <svg class="m3-text-field__icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
        </div>
    </div>

    <!-- Асимметричная сетка статей -->
    <div class="home-last" style="border-top: none; padding-top: 0;">
        <ul class="post-list" id="blog-posts-list">
            {posts}
        </ul>
    </div>

</div>

<!-- Author: github x0doit -->
<div class="single-post-container">
    <div class="back-btn-wrapper">
        <a href="{locale-root}/blog" class="back-btn">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
            <span>{i18n:303ec4ebcc01b0dd}</span>
        </a>
    </div>

    <article class="post-detail">
        <header class="post-header">
            <div class="post-meta">{date} | {category}</div>
            <h1 class="post-title">{title}</h1>
        </header>

        <img src="{image}" alt="{title}" class="post-hero-image">

        <div class="post-content">
            <p>{text}</p>
        </div>

        <div class="post-tech-badges">
            {tech}
        </div>
    </article>

    <!-- Раздел Комментариев -->
    <section class="comments-section">
        <h2 class="comments-title">{i18n:9dcf32b428f00eb8}</h2>

        <span class="comments-live-badge connecting" id="comments-realtime-state">
            <span class="comments-live-dot"></span>
            <span id="comments-realtime-label">Sync</span>
        </span>

        <div class="comments-list" id="post-comments-container" data-post-id="{post-id}">
            {comments}
        </div>

        <!-- Форма добавления комментария -->
        [login]
        <div class="comment-form-box">
            <h3>{i18n:ffef8cad7d68b332}</h3>
            <form id="comment-add-form" data-comment-form="add">
                <textarea id="comment-textarea" name="text" placeholder="{i18n:b49139e5fa1d3a0d}" required></textarea>
                <button type="submit" class="comment-submit-btn" id="comment-submit-btn">
                    <span>{i18n:ceb68a9287da00d8}</span>
                    <i class="fas fa-paper-plane"></i>
                </button>
                <div class="comment-form-status" id="comment-form-status"></div>
            </form>
        </div>
        [else-login]
        <div class="comment-login-promo">
            {i18n:25b38219e04d7cc7} <a href="/login">{i18n:decec14335d7ece5}</a> {i18n:bcacbff7a5638016} <a href="/login?tab=register">{i18n:3ba5423d02df1911}</a>{i18n:59a3e87cba93a3f5}
        </div>
        [/login]
    </section>
</div>

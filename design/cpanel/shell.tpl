<div class="cpanel-shell">
    <aside class="cpanel-sidebar" id="cpanel-sidebar">
        <div class="cpanel-brand">
            <i class="fas fa-layer-group"></i>
            <span>{site-name} Control</span>
            <button type="button" class="cpanel-nav-close" data-cpanel-nav-close aria-label="{i18n:9f76202afe10913b}">
                <i class="fas fa-times" aria-hidden="true"></i>
            </button>
        </div>
        <nav class="cpanel-nav" aria-label="{i18n:06488efde0ff376f}">
            <a href="/cpanel" class="{active-dashboard}"><i class="fas fa-chart-line"></i><span>{i18n:bd3a5be11e2addf7}</span></a>
            <a href="/cpanel/blog" class="{active-blog}"><i class="fas fa-newspaper"></i><span>{i18n:c31cdbd07e6cc3a2}</span></a>
            <a href="/cpanel/projects" class="{active-projects}"><i class="fas fa-briefcase"></i><span>{i18n:5029f02d0a9484eb}</span></a>
            <a href="/cpanel/users" class="{active-users}"><i class="fas fa-users"></i><span>{i18n:845595d6e899ecb0}</span></a>
            <a href="/cpanel/messages" class="{active-messages}"><i class="fas fa-envelope"></i><span>{i18n:b28d2cd212f11088}</span></a>
            <a href="/cpanel/comments" class="{active-comments}"><i class="fas fa-comments"></i><span>{i18n:497d1e50001d2630}</span></a>
            {settings-nav-item}
        </nav>
        <div class="cpanel-admin">
            <img src="{admin-avatar}" alt="{admin-name}" class="cpanel-admin-avatar">
            <div>
                <strong>{admin-name}</strong>
                <span data-cpanel-admin-email data-cpanel-account-email="{admin-account-email}">{admin-email}</span>
            </div>
        </div>
    </aside>
    <button type="button" class="cpanel-nav-backdrop" data-cpanel-nav-backdrop aria-label="{i18n:980d22e392a7321d}"></button>

    <header class="cpanel-header">
        <div class="cpanel-header__left">
            <button type="button" class="cpanel-nav-toggle" data-cpanel-nav-toggle aria-label="{i18n:49109f71010448f9}" aria-controls="cpanel-sidebar" aria-expanded="false">
                <i class="fas fa-bars" aria-hidden="true"></i>
            </button>
            <strong data-cpanel-header-title>{section-title}</strong>
        </div>
        <div class="cpanel-header__right">
            {language-switch}
            <a class="cpanel-ghost-btn" href="/"><i class="fas fa-external-link-alt"></i><span>{i18n:bd2cc7e95b17d8ee}</span></a>
            <a class="cpanel-icon-btn" href="/?act=logout" title="{i18n:5690c2e63b9da5a0}" aria-label="{i18n:5690c2e63b9da5a0}"><i class="fas fa-sign-out-alt"></i></a>
        </div>
    </header>

    <section class="cpanel-workspace">
        <header class="cpanel-topbar">
            <div>
                <span class="cpanel-eyebrow"><i class="fas fa-terminal"></i> {i18n:a119b7c93419b7c4}</span>
                <h1 data-cpanel-title>{section-title}</h1>
                <p data-cpanel-note>{section-note}</p>
            </div>
        </header>

        <div data-cpanel-content>
            {section-content}
        </div>
    </section>
</div>

{post-modal}
{project-modal}

<script>
window.ZePortfolioCpanel = {
    auth: {admin_auth_json},
    assets: {
        noAvatar: '{no-avatar-url}'
    },
    posts: {posts_json_data},
    projects: {projects_json_data}
};
</script>

<section class="cpanel-system-grid" aria-label="{i18n:8c81ce9f11ea3eb1}">
    <article class="cpanel-health-card">
        <header>
            <span class="cpanel-health-card__icon"><i class="fas fa-signal"></i></span>
            <div>
                <h3>{i18n:845595d6e899ecb0}</h3>
                <p>{i18n:46beac24b179688f}</p>
            </div>
        </header>
        <div class="cpanel-health-metric">
            <div>
                <strong>{users_online}</strong>
                <span>Online</span>
            </div>
            <span>{users_online_percent}%</span>
        </div>
        <div class="cpanel-progress" aria-hidden="true">
            <span style="width: {users_online_percent}%"></span>
        </div>
        <div class="cpanel-health-metric muted">
            <div>
                <strong>{users_offline}</strong>
                <span>Offline</span>
            </div>
            <span>{users_offline_percent}%</span>
        </div>
    </article>

    <article class="cpanel-health-card">
        <header>
            <span class="cpanel-health-card__icon"><i class="fas fa-hard-drive"></i></span>
            <div>
                <h3>{i18n:f8f37144a47bf2d8}</h3>
                <p>{i18n:cec6092d8ed05e27}</p>
            </div>
        </header>
        <div class="cpanel-health-metric">
            <div>
                <strong>{uploads_size}</strong>
                <span>{i18n:f27820602c98d6a2}</span>
            </div>
            <span>{uploads_percent}%</span>
        </div>
        <div class="cpanel-progress" aria-hidden="true">
            <span style="width: {uploads_percent}%"></span>
        </div>
        <div class="cpanel-storage-line">
            <span>{i18n:2b4b809f71a15309} <b>{disk_used}</b></span>
            <span>{i18n:e12e9dbb8eef0b69} <b>{disk_free}</b></span>
            <span>{i18n:6913fa675844e766} <b>{disk_total}</b></span>
        </div>
        <div class="cpanel-progress is-disk" aria-hidden="true">
            <span style="width: {disk_used_percent}%"></span>
        </div>
    </article>
</section>

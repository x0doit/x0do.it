<section class="cpanel-settings-group" data-cpanel-update data-token="{token}" data-queued="{queued}">
    <div class="cpanel-settings-group__head">
        <h4>{i18n:06bd5283adb37171} <span data-update-version>{version}</span></h4>
    </div>
    <div class="cpanel-update-actions">
        <button type="button" class="cpanel-ghost-btn" data-update-check {disabled}>
            <i class="fas fa-arrows-rotate" aria-hidden="true"></i> {i18n:93b08f7b14651b6d}
        </button>
        <button type="button" class="cpanel-primary-btn" data-update-apply hidden>
            <i class="fas fa-download" aria-hidden="true"></i> {i18n:603e460bf59cac0f}
        </button>
    </div>
    <p class="cpanel-update-status" data-update-status role="status" aria-live="polite">{message}</p>
</section>

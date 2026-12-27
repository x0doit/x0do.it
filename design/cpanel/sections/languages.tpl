<form data-languages method="post" class="locale-settings">
    <input type="hidden" name="token" value="{token}">
    <div class="locale-options">
        <label class="cpanel-field">{default-label}<select name="language">{options}</select></label>
        <label class="cpanel-field">{fallback-label}<select name="fallback">
            <option value="inline">{inline}</option>
            <option value="redirect" {redirect-selected}>{redirect}</option>
        </select></label>
    </div>
    <label class="locale-auto"><input type="checkbox" name="auto" {auto-checked}>{auto-label}</label>
    <div class="locale-order">{rows}</div>
    <div class="translation-context">
        <a href="/cpanel/settings/translations?view=overview">{overview}</a>
        <button type="submit" class="cpanel-primary-btn"><i class="fas fa-check"></i>{save}</button>
    </div>
</form>

<form class="translation-editor" data-translations data-revision="{revision}" data-token="{token}" data-entity="{entity-id}" data-locale="{locale-code}" data-group="{group}">
    <header><h2>{item-title}</h2><span>{progress}</span></header>
    <div class="translation-head"><span>{original}</span><span>{language-name}</span></div>
    {rows}
    <div class="translation-actions">
        <button type="button" class="cpanel-icon-btn danger" data-discard-draft title="{discard}" aria-label="{discard}" {draft-hidden}><i class="fas fa-trash"></i></button>
        <button type="submit" value="draft" class="cpanel-ghost-btn" disabled>{draft}</button>
        <button type="submit" value="publish" class="cpanel-primary-btn" {publish-disabled}><i class="fas fa-check"></i>{publish}</button>
    </div>
</form>

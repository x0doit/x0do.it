<form class="translation-editor" data-translations data-revision="{revision}" data-token="{token}" data-entity="{entity-id}" data-locale="{locale-code}" data-group="{group}">
    <header><h2>{item-title}</h2><span>{progress}</span>
        <button type="button" data-preview class="cpanel-ghost-btn"><i class="fas fa-eye"></i>{preview}</button>
    </header>
    <div class="translation-head"><span>{original}</span><span>{language-name}</span></div>
    {rows}
    <div class="translation-actions">
        <output aria-live="polite"></output>
        <label><input type="checkbox" data-select-all disabled>{select}</label>
        <button type="button" class="cpanel-icon-btn danger" data-discard-draft title="{discard}" aria-label="{discard}" disabled><i class="fas fa-trash"></i></button>
        <button type="submit" value="draft" class="cpanel-icon-btn" title="{draft}" aria-label="{draft}" disabled><i class="fas fa-floppy-disk"></i></button>
        <button type="submit" value="publish" class="cpanel-primary-btn" disabled>{publish} <span data-selected-count>0</span></button>
    </div>
    <dialog class="studio-preview" aria-label="{preview}">
        <header><strong>{preview}</strong>{surfaces}
            <button type="button" data-size="wide" aria-pressed="true" title="{wide}" aria-label="{wide}"><i class="fas fa-desktop"></i></button>
            <button type="button" data-size="mobile" aria-pressed="false" title="{mobile}" aria-label="{mobile}"><i class="fas fa-mobile-screen"></i></button>
            <button type="button" data-theme-toggle title="{theme-label}" aria-label="{theme-label}"><i class="fas fa-circle-half-stroke"></i></button>
            <button type="button" data-close title="{close}" aria-label="{close}"><i class="fas fa-xmark"></i></button>
        </header>
        <iframe title="{preview}" sandbox="allow-same-origin" referrerpolicy="no-referrer"></iframe>
    </dialog>
</form>

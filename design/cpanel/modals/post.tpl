<div class="cpanel-modal" id="cpanel-post-modal" aria-hidden="true" hidden inert>
    <div class="cpanel-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="cpanel-post-modal-title">
        <div class="cpanel-modal__head">
            <h3 id="cpanel-post-modal-title">{i18n:4f0548d13284062e}</h3>
            <button type="button" class="cpanel-icon-btn" data-cpanel-action="close-modal" data-cpanel-modal="post" title="{i18n:a7a4033657e89fc9}"><i class="fas fa-times"></i></button>
        </div>
        <form class="cpanel-form" id="cpanel-post-form" data-cpanel-form="post" enctype="multipart/form-data">
            <input type="hidden" name="post_id" id="cpanel-post-id" value="0">
            <div class="cpanel-form__body">
                <div class="cpanel-form-grid">
                    <div class="cpanel-field">
                        <label for="cpanel-post-title">{i18n:0918b4ba92684eaa}</label>
                        <input type="text" id="cpanel-post-title" name="title" required>
                    </div>
                    <div class="cpanel-field">
                        <label for="cpanel-post-category">{i18n:41f780fdee89f896}</label>
                        <input type="text" id="cpanel-post-category" name="category" required>
                    </div>
                </div>
                <div class="cpanel-field">
                    <label for="cpanel-post-tech">{i18n:2ae258367294cfaf}</label>
                    <input type="text" id="cpanel-post-tech" name="tech">
                </div>
                <div class="cpanel-field">
                    <label for="cpanel-post-image-file">{i18n:e5f534734c3678af}</label>
                    <input type="hidden" id="cpanel-post-image-current" name="image_current">
                    <div class="cpanel-media-upload" data-cpanel-media="single" data-cpanel-media-input="cpanel-post-image-file" data-cpanel-media-current="cpanel-post-image-current">
                        <div class="cpanel-media-grid" data-cpanel-media-preview></div>
                        <div class="cpanel-media-dropzone" data-cpanel-media-dropzone>
                            <input class="cpanel-media-input" type="file" id="cpanel-post-image-file" name="image_file" accept="image/jpeg,image/png,image/gif,image/webp" hidden>
                            <button type="button" class="cpanel-ghost-btn" data-cpanel-media-browse><i class="fas fa-image"></i><span>{i18n:e3663341c82c9658}</span></button>
                            <span class="cpanel-media-counter" data-cpanel-media-counter>{i18n:69848927253cfb63}</span>
                        </div>
                    </div>
                </div>
                <div class="cpanel-field">
                    <label for="cpanel-post-text">{i18n:3091aca226efa497}</label>
                    <textarea id="cpanel-post-text" name="text" required></textarea>
                </div>
            </div>
            <div class="cpanel-form-actions">
                <button type="submit" class="cpanel-primary-btn" id="cpanel-post-submit"><i class="fas fa-save"></i><span>{i18n:b4d30cae52894cf0}</span></button>
            </div>
        </form>
    </div>
</div>

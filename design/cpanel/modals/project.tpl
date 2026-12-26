<div class="cpanel-modal" id="cpanel-project-modal" aria-hidden="true" hidden inert>
    <div class="cpanel-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="cpanel-project-modal-title">
        <div class="cpanel-modal__head">
            <h3 id="cpanel-project-modal-title">{i18n:f45edf0068510853}</h3>
            <button type="button" class="cpanel-icon-btn" data-cpanel-action="close-modal" data-cpanel-modal="project" title="{i18n:a7a4033657e89fc9}"><i class="fas fa-times"></i></button>
        </div>
        <form class="cpanel-form" id="cpanel-project-form" data-cpanel-form="project" enctype="multipart/form-data"
              data-max-files="{max-files}" data-max-post="{max-post}">
            <input type="hidden" name="project_id" id="cpanel-project-id" value="0">
            <div class="cpanel-form__body">
                <div class="cpanel-form-grid">
                    <div class="cpanel-field">
                        <label for="cpanel-project-title">{i18n:0918b4ba92684eaa}</label>
                        <input type="text" id="cpanel-project-title" name="title" required>
                    </div>
                    <div class="cpanel-field">
                        <label for="cpanel-project-category">{i18n:41f780fdee89f896}</label>
                        <input type="text" id="cpanel-project-category" name="category" required>
                    </div>
                </div>
                <div class="cpanel-field">
                    <label for="cpanel-project-descr">{i18n:78eedb35fc1a995d}</label>
                    <input type="text" id="cpanel-project-descr" name="descr" required>
                </div>
                <div class="cpanel-field">
                    <label for="cpanel-project-full-descr">{i18n:909f24aac85a1510}</label>
                    <textarea id="cpanel-project-full-descr" name="full_descr"></textarea>
                </div>
                <div class="cpanel-form-grid">
                    <div class="cpanel-field">
                        <label for="cpanel-project-tech">{i18n:2ae258367294cfaf}</label>
                        <input type="text" id="cpanel-project-tech" name="tech">
                    </div>
                    <div class="cpanel-field">
                        <label for="cpanel-project-link">{i18n:f4cb2c0e2410a7b7}</label>
                        <input type="url" id="cpanel-project-link" name="link">
                    </div>
                </div>
                <div class="cpanel-field">
                    <label for="cpanel-project-image-file">{i18n:e5f534734c3678af}</label>
                    <input type="hidden" id="cpanel-project-image-current" name="image_current">
                    <div class="cpanel-media-upload" data-cpanel-media="single" data-cpanel-media-input="cpanel-project-image-file" data-cpanel-media-current="cpanel-project-image-current">
                        <div class="cpanel-media-grid" data-cpanel-media-preview></div>
                        <div class="cpanel-media-dropzone" data-cpanel-media-dropzone>
                            <input class="cpanel-media-input" type="file" id="cpanel-project-image-file" name="image_file" accept="image/jpeg,image/png,image/gif,image/webp" hidden>
                            <button type="button" class="cpanel-ghost-btn" data-cpanel-media-browse><i class="fas fa-image"></i><span>{i18n:e3663341c82c9658}</span></button>
                            <span class="cpanel-media-counter" data-cpanel-media-counter>{i18n:69848927253cfb63}</span>
                        </div>
                    </div>
                </div>
                <div class="cpanel-field">
                    <label for="cpanel-project-gallery-files">{i18n:f69cb271f1e4d573}</label>
                    <input type="hidden" id="cpanel-project-gallery" name="gallery">
                    <div class="cpanel-media-upload" data-cpanel-media="gallery" data-cpanel-media-input="cpanel-project-gallery-files" data-cpanel-media-current="cpanel-project-gallery">
                        <div class="cpanel-media-grid" data-cpanel-media-preview></div>
                        <div class="cpanel-media-dropzone" data-cpanel-media-dropzone>
                            <input class="cpanel-media-input" type="file" id="cpanel-project-gallery-files" name="gallery_files[]" accept="image/jpeg,image/png,image/gif,image/webp" multiple hidden>
                            <button type="button" class="cpanel-ghost-btn" data-cpanel-media-browse><i class="fas fa-images"></i><span>{i18n:5199a68348fa9644}</span></button>
                            <span class="cpanel-media-counter" data-cpanel-media-counter>{i18n:9d672ec924e451e0}</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="cpanel-form-actions">
                <button type="submit" class="cpanel-primary-btn" id="cpanel-project-submit"><i class="fas fa-save"></i><span>{i18n:b4d30cae52894cf0}</span></button>
            </div>
        </form>
    </div>
</div>

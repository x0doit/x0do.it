/* Author: github x0doit */
(function () {
    'use strict';

    let eventsBound = false;

    function setAvatarStatus(message, type) {
        const statusText = document.getElementById('avatar-upload-status-text');
        if (!statusText) return;

        statusText.style.display = 'block';
        statusText.style.color = type === 'error'
            ? 'var(--md-sys-color-error, #b3261e)'
            : (type === 'success' ? 'green' : 'var(--md-sys-color-primary)');
        statusText.textContent = message;
    }

    function uploadUserProfileAvatar(event) {
        const input = event.target;
        const file = input && input.files ? input.files[0] : null;
        if (!file) return;

        const avatarImg = document.getElementById('user-profile-avatar-img');
        const headerAvatarImg = document.querySelector('.nav-avatar');
        setAvatarStatus((window.tr("Загрузка аватара...")), 'loading');

        const formData = new FormData();
        formData.append('avatar', file);

        fetch('/index.php?app=profile&act=upload_avatar', {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    setAvatarStatus((window.tr("Аватар успешно обновлен!")), 'success');
                    if (avatarImg) avatarImg.src = data.avatar_url;
                    if (headerAvatarImg) headerAvatarImg.src = data.avatar_url;

                    window.setTimeout(() => {
                        const statusText = document.getElementById('avatar-upload-status-text');
                        if (statusText) statusText.style.display = 'none';
                    }, 3000);
                    return;
                }

                setAvatarStatus(data.message || (window.tr("Ошибка загрузки!")), 'error');
            })
            .catch(() => {
                setAvatarStatus((window.tr("Не удалось загрузить аватар.")), 'error');
            });
    }

    function bindEvents() {
        if (eventsBound) return;
        eventsBound = true;

        document.addEventListener('change', event => {
            const input = event.target;
            if (!(input instanceof HTMLInputElement)) return;
            if (!input.matches('[data-profile-avatar-input]')) return;

            uploadUserProfileAvatar(event);
        });
    }

    function initProfileModule() {
        bindEvents();
    }

    window.uploadUserProfileAvatar = uploadUserProfileAvatar;
    window.ZePortfolioProfile = window.ZePortfolioProfile || {};
    window.ZePortfolioProfile.init = initProfileModule;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initProfileModule, { once: true });
    } else {
        initProfileModule();
    }
})();

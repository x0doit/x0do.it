/* Author: github x0doit */
(function () {
    'use strict';

    let eventsBound = false;

    function root() {
        return document.querySelector('[data-auth-root]');
    }

    function adjustFormWrapperHeight() {
        const activePane = document.querySelector('.auth-form-pane.active');
        const wrapper = document.getElementById('auth-form-wrapper');
        if (activePane && wrapper) {
            wrapper.style.height = activePane.offsetHeight + 'px';
        }
    }

    function openAuthTab(tab) {
        const tabLoginBtn = document.getElementById('tab-btn-login');
        const tabRegBtn = document.getElementById('tab-btn-register');
        const indicator = document.getElementById('tab-indicator');
        const paneLogin = document.getElementById('pane-login');
        const paneReg = document.getElementById('pane-register');
        const subtitle = document.getElementById('auth-subtitle');
        const errBlock = document.getElementById('auth-error-block');

        if (!tabLoginBtn || !tabRegBtn || !indicator || !paneLogin || !paneReg || !subtitle) return;
        if (errBlock) errBlock.style.display = 'none';

        const isLogin = tab !== 'register';
        tabLoginBtn.classList.toggle('active', isLogin);
        tabRegBtn.classList.toggle('active', !isLogin);
        tabLoginBtn.setAttribute('aria-selected', isLogin ? 'true' : 'false');
        tabRegBtn.setAttribute('aria-selected', isLogin ? 'false' : 'true');
        indicator.style.transform = isLogin ? 'translateX(0)' : 'translateX(100%)';
        subtitle.textContent = isLogin
            ? (window.tr("Войдите, чтобы писать комментарии и отзывы"))
            : (window.tr("Создайте профиль за несколько секунд"));

        paneLogin.classList.toggle('active', isLogin);
        paneLogin.inert = !isLogin;
        paneLogin.classList.toggle('left', !isLogin);
        paneLogin.classList.remove('right');
        paneReg.classList.toggle('active', !isLogin);
        paneReg.inert = isLogin;
        paneReg.classList.toggle('right', isLogin);
        paneReg.classList.remove('left');

        window.setTimeout(adjustFormWrapperHeight, 50);
    }

    function submitAuthForm(event, action) {
        event.preventDefault();

        const form = event.target && event.target.closest ? event.target.closest('form') : event.target;
        if (!form || !action) return;

        const submitBtn = form.querySelector('.auth-btn');
        const submitBtnText = submitBtn ? submitBtn.querySelector('span') : null;
        const errBlock = document.getElementById('auth-error-block');
        const errText = document.getElementById('auth-error-text');
        if (!submitBtn || !submitBtnText || !errBlock || !errText) return;

        submitBtn.disabled = true;
        const originalText = submitBtnText.textContent;
        submitBtnText.innerHTML = (window.trHTML("Обработка...") + " <i class=\"fas fa-spinner fa-spin\" style=\"margin-left: 5px;\"></i>");
        errBlock.style.display = 'none';

        fetch('/index.php?app=login&act=' + encodeURIComponent(action), {
            method: 'POST',
            body: new FormData(form),
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
            .then(res => res.json())
            .then(data => {
                submitBtn.disabled = false;
                submitBtnText.textContent = originalText;

                if (data.status === 'success') {
                    if (window.Router && typeof window.Router.navigate === 'function') {
                        window.Router.navigate(data.redirect);
                    } else {
                        window.location.href = data.redirect;
                    }
                    return;
                }

                errText.textContent = data.message || (window.tr("Произошла ошибка!"));
                errBlock.style.display = 'flex';
                adjustFormWrapperHeight();
            })
            .catch(() => {
                submitBtn.disabled = false;
                submitBtnText.textContent = originalText;
                errText.textContent = (window.tr("Ошибка сети. Попробуйте еще раз."));
                errBlock.style.display = 'flex';
                adjustFormWrapperHeight();
            });
    }

    function bindEvents() {
        if (eventsBound) return;
        eventsBound = true;

        document.addEventListener('click', event => {
            if (!(event.target instanceof Element)) return;

            const tabButton = event.target.closest('[data-auth-tab]');
            if (!tabButton || !root()) return;

            event.preventDefault();
            openAuthTab(tabButton.dataset.authTab);
        });

        document.addEventListener('submit', event => {
            const form = event.target;
            if (!(form instanceof HTMLFormElement)) return;
            if (!form.matches('[data-auth-action]')) return;

            submitAuthForm(event, form.dataset.authAction);
        });

        window.addEventListener('resize', adjustFormWrapperHeight);
    }

    function initAuthModule() {
        bindEvents();

        const authRoot = root();
        if (!authRoot) return;

        const initialTab = authRoot.dataset.authInitialTab === 'register' ? 'register' : 'login';
        const tabLoginBtn = document.getElementById('tab-btn-login');
        const tabRegBtn = document.getElementById('tab-btn-register');
        if (tabLoginBtn) {
            tabLoginBtn.setAttribute('role', 'tab');
            tabLoginBtn.setAttribute('aria-controls', 'pane-login');
        }
        if (tabRegBtn) {
            tabRegBtn.setAttribute('role', 'tab');
            tabRegBtn.setAttribute('aria-controls', 'pane-register');
        }

        openAuthTab(initialTab);
        adjustFormWrapperHeight();
    }

    window.openAuthTab = openAuthTab;
    window.submitAuthForm = submitAuthForm;
    window.ZePortfolioAuth = window.ZePortfolioAuth || {};
    window.ZePortfolioAuth.init = initAuthModule;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAuthModule, { once: true });
    } else {
        initAuthModule();
    }
})();

(function () {
    'use strict';
    const root = document.documentElement;
    const data = window.x0doitMessages || {};
    const media = matchMedia('(prefers-color-scheme: dark)');
    const defaultColor = '#7B5199';
    const read = (key, fallback) => { try { return localStorage.getItem(key) || fallback; } catch (_) { return fallback; } };
    const save = (key, value) => { try { localStorage.setItem(key, value); } catch (_) {} };
    let mode = read('site-appearance', 'auto');
    if (!['auto', 'light', 'dark'].includes(mode)) mode = 'auto';
    let accent = read('theme-color', defaultColor);
    window.tr = (key) => Object.prototype.hasOwnProperty.call(data, key) ? data[key] : key;
    window.trHTML = (key) => window.tr(key).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[c]);

    function hexToHsl(hex) {
        if (!/^#[0-9a-f]{6}$/i.test(hex)) hex = defaultColor;
        const [r, g, b] = [1, 3, 5].map(i => parseInt(hex.slice(i, i + 2), 16) / 255);
        const max = Math.max(r, g, b), min = Math.min(r, g, b), d = max - min, l = (max + min) / 2;
        let h = 0;
        if (d) h = max === r ? (g - b) / d + (g < b ? 6 : 0) : max === g ? (b - r) / d + 2 : (r - g) / d + 4;
        return [Math.round(h * 60), Math.round(d ? d / (1 - Math.abs(2 * l - 1)) * 100 : 0), Math.round(l * 100)];
    }

    function paletteFor(dark) {
        const [h, s, l] = hexToHsl(accent);
        const tone = (sat, light) => `hsl(${h}, ${sat}%, ${light}%)`;
        return {
            primary: tone(dark ? Math.max(18, Math.min(s, 60)) : s, dark ? 77 : Math.min(l, 46)),
            'on-primary': dark ? tone(26, 15) : '#fff',
            'primary-container': tone(Math.min(s, 50), dark ? 27 : 93),
            'on-primary-container': tone(Math.min(s, 60), dark ? 91 : 15),
            secondary: tone(Math.max(s - 30, 10), dark ? 74 : Math.min(l + 5, 56)),
            'on-secondary': dark ? '#171717' : '#fff',
            'secondary-container': tone(Math.max(s - 35, 10), dark ? 24 : 95),
            'on-secondary-container': tone(16, dark ? 88 : 20),
            background: tone(dark ? 5 : 12, dark ? 9 : 98),
            'on-background': tone(dark ? 7 : 12, dark ? 93 : 10),
            surface: dark ? tone(5, 13) : '#fff',
            'on-surface': tone(dark ? 7 : 12, dark ? 93 : 10),
            'surface-variant': tone(dark ? 7 : 16, dark ? 19 : 94),
            'on-surface-variant': tone(10, dark ? 78 : 30),
            outline: tone(10, dark ? 66 : 50),
            'outline-variant': tone(8, dark ? 30 : 86),
            error: dark ? '#ffb4ab' : '#b3261e',
            success: dark ? '#83d6b1' : '#18794e'
        };
    }

    function applyAppearance() {
        const dark = mode === 'dark' || (mode === 'auto' && media.matches);
        const palette = paletteFor(dark);
        root.dataset.appearance = dark ? 'dark' : 'light';
        root.style.colorScheme = dark ? 'dark' : 'light';
        Object.entries(palette).forEach(([key, value]) => root.style.setProperty('--md-sys-color-' + key, value));
        updateControls();
    }

    function updateControls() {
        document.querySelectorAll('[data-site-appearance]').forEach(button => button.setAttribute('aria-pressed', String(button.dataset.siteAppearance === mode)));
        document.querySelectorAll('[data-appearance-icon]').forEach(icon => {
            icon.className = 'fas fa-' + (mode === 'auto' ? 'circle-half-stroke' : mode === 'dark' ? 'moon' : 'sun');
        });
    }

    window.SiteAppearance = {
        paletteFor,
        applyColor(color) {
            if (!/^#[0-9a-f]{6}$/i.test(color)) return;
            accent = color;
            save('theme-color', color);
            applyAppearance();
        }
    };
    applyAppearance();
    media.addEventListener('change', applyAppearance);
    window.addEventListener('storage', event => {
        if (event.key === 'theme-color' || event.key === 'site-appearance') {
            accent = read('theme-color', defaultColor);
            mode = read('site-appearance', 'auto');
            applyAppearance();
        }
    });

    const restoreKey = 'site-language-scroll';
    let restore = null;
    try {
        restore = JSON.parse(sessionStorage.getItem(restoreKey) || 'null');
        sessionStorage.removeItem(restoreKey);
    } catch (_) {}
    const cleanUrl = new URL(location.href);
    cleanUrl.searchParams.delete('lang');
    if (restore && restore.url === cleanUrl.href && Date.now() - restore.time < 60000) {
        root.classList.add('site-restoring-scroll');
        history.scrollRestoration = 'manual';
    } else restore = null;

    function finishRestore() {
        if (!restore) return;
        const previous = root.style.scrollBehavior;
        root.style.scrollBehavior = 'auto';
        const anchor = restore.anchor && document.getElementById(restore.anchor);
        const top = anchor ? window.scrollY + anchor.getBoundingClientRect().top - restore.offset : restore.y;
        window.scrollTo({left: restore.x, top: Math.max(0, top), behavior: 'instant'});
        root.style.scrollBehavior = previous;
        root.classList.remove('site-restoring-scroll');
        history.scrollRestoration = 'auto';
        restore = null;
    }

    function changeLanguage(language) {
        const url = new URL(location.href);
        url.searchParams.delete('lang');
        const match = url.pathname.match(/^\/(?:(?:en|ru|uk|es|de|fr|zh-CN)\/)?(blog|projects|(?:post|project)\/[1-9]\d*|portfolio)?\/?$/i);
        if (match) {
            const path = match[1] && match[1] !== 'portfolio' ? match[1] : '';
            url.pathname = (language === 'auto' ? '' : '/' + language) + '/' + path;
        }
        const anchors = Array.from(document.querySelectorAll('main section[id], main article[id], main [id]:not(input):not(textarea):not(select), .cpanel-workspace [id]')).filter(el => {
            const rect = el.getBoundingClientRect();
            return rect.width && rect.height && rect.top <= 180 && rect.bottom > 180;
        });
        const anchor = anchors[anchors.length - 1];
        try {
            sessionStorage.setItem(restoreKey, JSON.stringify({url: url.href, time: Date.now(), x: scrollX, y: scrollY, anchor: anchor?.id, offset: anchor?.getBoundingClientRect().top}));
        } catch (_) {}
        history.scrollRestoration = 'manual';
        url.searchParams.set('lang', language);
        location.replace(url.href);
    }

    document.addEventListener('DOMContentLoaded', () => {
        updateControls();
        if (new URL(location.href).searchParams.has('lang')) history.replaceState(history.state, '', cleanUrl.href);
        if (restore) {
            Promise.race([document.fonts.ready, new Promise(resolve => setTimeout(resolve, 500))]).then(() => requestAnimationFrame(finishRestore));
            setTimeout(finishRestore, 800);
        }
    });

    // A language change reloads the translated document. Protect unsaved edits.
    let changedForm = null;
    document.addEventListener('input', event => {
        const form = event.target.closest('form');
        if (form && !form.id.startsWith('launch-') && !form.matches('[role="search"]') && !form.closest('.launch-shell')) changedForm = form;
    });
    document.addEventListener('submit', event => {
        if (changedForm === event.target) changedForm = null;
    });
    document.addEventListener('site:language-change', event => {
        if (changedForm?.isConnected && !window.confirm(window.tr('При смене языка несохранённые изменения будут потеряны. Продолжить?'))) event.preventDefault();
    });

    document.addEventListener('click', event => {
        const button = event.target.closest('[data-site-language], [data-site-appearance]');
        const preference = event.target.closest('.site-preference');
        document.querySelectorAll('.site-preference[open]').forEach(item => { if (item !== preference) item.open = false; });
        if (!button) return;
        if (button.dataset.siteAppearance) {
            mode = button.dataset.siteAppearance;
            save('site-appearance', mode);
            applyAppearance();
        } else if (button.getAttribute('aria-pressed') !== 'true') {
            const change = new CustomEvent('site:language-change', {cancelable: true});
            if (document.dispatchEvent(change)) changeLanguage(button.dataset.siteLanguage);
        }
        if (preference) {
            preference.open = false;
            preference.querySelector('summary').focus({preventScroll: true});
        }
    });
    document.addEventListener('keydown', event => {
        if (event.key !== 'Escape') return;
        document.querySelectorAll('.site-preference[open]').forEach(item => {
            item.open = false;
            item.querySelector('summary').focus({preventScroll: true});
        });
    });
})();

(function () {
    const language = window.x0doitLocale || document.documentElement.lang || 'en';
    const data = window.x0doitMessages || {};
    window.tr = (key) => Object.prototype.hasOwnProperty.call(data, key) ? data[key] : key;
    window.trHTML = (key) => window.tr(key).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[c]);
    document.addEventListener('change', event => {
        if (!event.target.matches('[data-site-language]')) return;
        const url = new URL(location.href);
        url.searchParams.set('lang', event.target.value);
        location.assign(url.href);
    });
})();

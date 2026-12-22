/**
 * Author: github x0doit
 */

(function () {
    'use strict';

    const NO_AVATAR_URL = '/design/x0doit/img/noava.svg';

    // Генератор Material You палитры на основе HSL
    class MaterialThemeGenerator {
        constructor(rootSelector = ':root') {
            this.root = document.querySelector(rootSelector);
        }

        hexToHsl(hex) {
            hex = hex.replace(/^#/, '');
            let r = parseInt(hex.substring(0, 2), 16) / 255;
            let g = parseInt(hex.substring(2, 4), 16) / 255;
            let b = parseInt(hex.substring(4, 6), 16) / 255;

            let max = Math.max(r, g, b), min = Math.min(r, g, b);
            let h, s, l = (max + min) / 2;

            if (max === min) {
                h = s = 0;
            } else {
                let d = max - min;
                s = l > 0.5 ? d / (2 - max - min) : d / (max + min);
                switch (max) {
                    case r: h = (g - b) / d + (g < b ? 6 : 0); break;
                    case g: h = (b - r) / d + 2; break;
                    case b: h = (r - g) / d + 4; break;
                }
                h /= 6;
            }

            return {
                h: Math.round(h * 360),
                s: Math.round(s * 100),
                l: Math.round(l * 100)
            };
        }

        applyTheme(hexColor) {
            const { h, s, l } = this.hexToHsl(hexColor);

            const theme = {
                '--md-sys-color-primary': `hsl(${h}, ${s}%, ${Math.min(l, 50)}%)`,
                '--md-sys-color-on-primary': '#ffffff',
                '--md-sys-color-primary-container': `hsl(${h}, ${Math.min(s, 50)}%, 93%)`,
                '--md-sys-color-on-primary-container': `hsl(${h}, ${s}%, 15%)`,
                
                '--md-sys-color-secondary': `hsl(${h}, ${Math.max(s - 30, 10)}%, ${Math.min(l + 5, 60)}%)`,
                '--md-sys-color-on-secondary': '#ffffff',
                '--md-sys-color-secondary-container': `hsl(${h}, ${Math.max(s - 35, 10)}%, 95%)`,
                '--md-sys-color-on-secondary-container': `hsl(${h}, ${Math.max(s - 20, 15)}%, 20%)`,
                
                '--md-sys-color-surface': `hsl(${h}, 12%, 98%)`,
                '--md-sys-color-on-surface': `hsl(${h}, 12%, 10%)`,
                '--md-sys-color-surface-variant': `hsl(${h}, 16%, 94%)`,
                '--md-sys-color-on-surface-variant': `hsl(${h}, 12%, 30%)`,
                
                '--md-sys-color-background': `hsl(${h}, 12%, 98%)`,
                '--md-sys-color-on-background': `hsl(${h}, 12%, 10%)`,
                
                '--md-sys-color-outline': `hsl(${h}, 10%, 50%)`,
                '--md-sys-color-outline-variant': `hsl(${h}, 10%, 86%)`
            };

            Object.entries(theme).forEach(([property, value]) => {
                this.root.style.setProperty(property, value);
            });
            try {
                localStorage.setItem('theme-color', hexColor);
            } catch (e) {}
        }
    }

    const Router = {
        initialized: false,
        shouldHardNavigate(href, link) {
            if (link && (link.classList.contains('dont-react') || link.getAttribute('target') === '_blank')) {
                return true;
            }

            if (!href || href.startsWith('http') || href.startsWith('mailto:') || href.includes('logout')) {
                return true;
            }

            try {
                const url = new URL(href, window.location.origin);
                if (url.origin !== window.location.origin) {
                    return true;
                }

                const path = url.pathname.replace(/\/+$/, '') || '/';
                return path === '/cpanel'
                    || path.startsWith('/cpanel/')
                    || path === '/admin'
                    || path.startsWith('/admin/');
            } catch (e) {
                return true;
            }
        },
        appendAjaxParams(url) {
            const separator = url.indexOf('?') !== -1 ? '&' : '?';
            return url + separator + 'ajax=1&_spa_ts=' + Date.now();
        },
        isSupersededInlineScript(code) {
            return /\b(?:blogSearchDebounceTimer|projectsSearchDebounceTimer|searchBlogOnFly|searchProjectsOnFly)\b/.test(String(code || ''));
        },
        normalizeLegacyInlineScript(code) {
            let normalized = String(code || '');

            [
                ['blogSearchDebounceTimer', '__zePortfolioBlogSearchDebounceTimer', 'searchBlogOnFly'],
                ['projectsSearchDebounceTimer', '__zePortfolioProjectsSearchDebounceTimer', 'searchProjectsOnFly']
            ].forEach(([legacyTimer, safeTimer, legacyFunction]) => {
                if (!normalized.includes(legacyTimer) && !normalized.includes(legacyFunction)) {
                    return;
                }

                const timerDeclaration = new RegExp('\\b(?:let|const|var)\\s+' + legacyTimer + '\\s*(=\\s*[^;\\n]+)?\\s*;?', 'g');
                normalized = normalized.replace(timerDeclaration, (match, initializer) => {
                    return 'window.' + safeTimer + (initializer || ' = null') + ';';
                });
                normalized = normalized.replace(new RegExp('\\b' + legacyTimer + '\\b', 'g'), 'window.' + safeTimer);
                normalized = normalized.replace(
                    new RegExp('\\bfunction\\s+' + legacyFunction + '\\s*\\(', 'g'),
                    'window.' + legacyFunction + ' = function('
                );
            });

            return normalized;
        },
        rerunTemplateScripts(container) {
            const scripts = container.querySelectorAll('script');

            scripts.forEach(oldScript => {
                if (oldScript.src) {
                    oldScript.remove();
                    return;
                }

                const code = String(oldScript.textContent || '').trim();
                oldScript.remove();

                if (!code || this.isSupersededInlineScript(code)) {
                    return;
                }

                try {
                    window.Function(this.normalizeLegacyInlineScript(code))();
                } catch (error) {
                    console.warn('SPA template script skipped:', error);
                }
            });
        },
        init() {
            if (this.initialized) return;
            this.initialized = true;

            // Перехват кликов по локальным ссылкам
            document.addEventListener('click', (e) => {
                if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) {
                    return;
                }

                const link = e.target.closest('a');
                if (!link) return;
                
                const href = link.getAttribute('href');
                if (!href) return;
                
                // Пропускаем внешние ссылки, mailto, target="_blank", logout, dont-react
                if (this.shouldHardNavigate(href, link)) {
                    return;
                }
                
                // Обработка хеш-ссылок (#skills, #projects, etc.)
                if (href.startsWith('#')) {
                    const cleanPath = window.location.pathname.replace(/\/index\.php$/, '') || '/';
                    if (cleanPath === '/' || window.location.search.includes('app=portfolio') || window.location.search === '') {
                        const target = document.querySelector(href);
                        if (target) {
                            e.preventDefault();
                            target.scrollIntoView({ behavior: 'smooth' });
                            history.replaceState(null, null, href);
                        }
                    } else {
                        e.preventDefault();
                        this.navigate('/' + href);
                    }
                    return;
                }
                
                e.preventDefault();
                this.navigate(href);
            });

            // Обработка кнопки назад/вперед в браузере
            window.addEventListener('popstate', (e) => {
                const path = window.location.pathname + window.location.search;
                this.navigate(path, false);
            });
        },

        navigate(url, push = true) {
            const contentContainer = document.getElementById('spa-content');
            if (!contentContainer) {
                window.location.href = url;
                return;
            }

            // Выделяем хэш из урла
            let [cleanUrl, hash] = url.split('#');

            // Плавно гасим контент
            contentContainer.classList.add('fade-out');

            // Подготавливаем URL для Fetch запроса
            let fetchUrl = this.appendAjaxParams(cleanUrl);

            // Выполняем Fetch параллельно с минимальной задержкой для плавности анимации
            const fetchPromise = fetch(fetchUrl, {
                cache: 'no-store',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(res => {
                if (!res.ok) throw new Error('Network error');
                return res.json();
            });

            const delayPromise = new Promise(resolve => setTimeout(resolve, 150));

            Promise.all([fetchPromise, delayPromise])
            .then(([data]) => {
                // Заменяем контент и заголовок
                document.title = data.title;
                contentContainer.innerHTML = data.content;

                // Обновляем состояние меню навигации
                const navContainer = document.getElementById('m3-header-nav');
                if (navContainer && typeof data.login !== 'undefined') {
                    let navHtml = ("<a href=\"/\" class=\"m3-nav__link\">" + window.trHTML("Главная") + "</a>");
                    navHtml += ("<a href=\"/blog\" class=\"m3-nav__link\">" + window.trHTML("Блог") + "</a>");
                    
                    if (data.login && data.user) {
                        if (data.user.is_admin) {
                            navHtml += ("<a href=\"/cpanel\" class=\"m3-nav__link admin-btn-link\" title=\"" + window.trHTML("Панель управления") + "\"><i class=\"fas fa-cog\"></i></a>");
                        }
                        navHtml += `
                        <a href="/${data.user.alias}" class="m3-nav__link nav-profile-chip" id="nav-profile-link">
                            <img src="${data.user.photo}" alt="${data.user.name}" class="nav-avatar">
                            <span>${data.user.name}</span>
                        </a>
                        <a href="/logout" class="m3-nav__link logout-btn" id="nav-logout-btn" title="${window.trHTML("Выйти")}"><i class="fas fa-sign-out-alt"></i></a>`;
                    } else {
                        navHtml += ("<a href=\"/login\" class=\"m3-nav__link login-btn\" id=\"nav-login-link\"><i class=\"fas fa-user-circle\"></i> " + window.trHTML("Войти") + "</a>");
                    }
                    navContainer.innerHTML = navHtml;
                }

                // Перезапускаем скрипты в подгруженном шаблоне
                this.rerunTemplateScripts(contentContainer);

                // Если нужно записать в историю
                if (push) {
                    history.pushState(null, null, url);
                }

                // Переинициализируем Portfolio компоненты (аккордеоны, счетчики, etc.)
                Portfolio.init();

                // Показываем контент плавно
                contentContainer.classList.remove('fade-out');

                // Если был передан хэш, проскроллим к нему
                if (hash) {
                    setTimeout(() => {
                        const target = document.getElementById(hash);
                        if (target) {
                            target.scrollIntoView({ behavior: 'smooth' });
                        }
                    }, 100);
                } else {
                    window.scrollTo({ top: 0, behavior: 'auto' });
                }
            })
            .catch(err => {
                console.error('SPA Navigation error:', err);
                window.location.href = url;
            });
        }
    };

    const SearchState = {
        blogTimer: null,
        projectsTimer: null
    };

    const Portfolio = {
        themeGenerator: null,
        routerInitialized: false,
        templateActionsInitialized: false,
        imageFallbacksInitialized: false,
        projectLightboxItems: [],
        projectLightboxIndex: 0,
        projectLightboxReturnFocus: null,
        previousBodyOverflow: '',

        init() {
            this.themeGenerator = new MaterialThemeGenerator();
            
            // Восстановление сохраненного цвета
            try {
                const savedColor = localStorage.getItem('theme-color');
                if (savedColor) {
                    this.themeGenerator.applyTheme(savedColor);
                }
            } catch (e) {}

            this.setupThemeCustomizer();
            this.setupImageFallbacks();
            this.setupAccordions();
            this.setupProjectsFilter();
            this.setupStatsAnimation();
            this.setupFloatingLabels();
            this.setupMobileNav();
            this.setupTemplateActions();
            this.setupProjectGalleryCarousel();
            this.setupProjectLightbox();
            if (window.ZePortfolioAuth && typeof window.ZePortfolioAuth.init === 'function') {
                window.ZePortfolioAuth.init();
            }
            if (window.ZePortfolioProfile && typeof window.ZePortfolioProfile.init === 'function') {
                window.ZePortfolioProfile.init();
            }
            if (window.ZePortfolioComments && typeof window.ZePortfolioComments.init === 'function') {
                window.ZePortfolioComments.init();
            }

            // Запускаем роутер один раз на старте
            if (!this.routerInitialized) {
                Router.init();
                this.routerInitialized = true;
            }
        },

        // 1. Управление цветом темы
        setupTemplateActions() {
            window.searchBlogOnFly = this.searchBlogOnFly.bind(this);
            window.searchProjectsOnFly = this.searchProjectsOnFly.bind(this);
            window.applyCatalogFilter = this.applyCatalogFilter.bind(this);
            window.initCatalogFilters = this.initCatalogFilters.bind(this);
            window.openLightbox = this.openProjectLightbox.bind(this);
            window.closeLightbox = this.closeProjectLightbox.bind(this);

            if (!this.templateActionsInitialized) {
                this.templateActionsInitialized = true;

                document.addEventListener('input', (event) => {
                    const target = event.target;
                    if (!(target instanceof HTMLInputElement)) return;

                    if (target.matches('[data-portfolio-search="blog"]')) {
                        this.searchBlogOnFly(target.value);
                    } else if (target.matches('[data-portfolio-search="projects"]')) {
                        this.searchProjectsOnFly(target.value);
                    }
                });

                document.addEventListener('submit', (event) => {
                    const form = event.target;
                    if (!(form instanceof HTMLFormElement)) return;

                    if (form.matches('[data-portfolio-form="contact"]')) {
                        this.submitForm(event);
                    }
                });

                document.addEventListener('click', (event) => {
                    if (!(event.target instanceof Element)) return;

                    const portfolioAction = event.target.closest('[data-portfolio-action]');
                    if (portfolioAction && portfolioAction.dataset.portfolioAction === 'random-theme') {
                        event.preventDefault();
                        this.randomizeTheme();
                        return;
                    }

                    const lightboxTrigger = event.target.closest('[data-project-lightbox-src]');
                    if (lightboxTrigger) {
                        event.preventDefault();
                        this.openProjectLightbox(
                            lightboxTrigger.dataset.projectLightboxSrc,
                            Number(lightboxTrigger.dataset.projectLightboxIndex),
                            lightboxTrigger
                        );
                        return;
                    }

                    if (event.target.closest('[data-project-lightbox-close]')) {
                        event.preventDefault();
                        this.closeProjectLightbox();
                        return;
                    }

                    if (event.target.closest('[data-project-lightbox-overlay]')) {
                        event.preventDefault();
                        this.closeProjectLightbox();
                        return;
                    }

                    if (event.target.closest('[data-project-lightbox-prev], [data-project-lightbox-prev-preview]')) {
                        event.preventDefault();
                        this.moveProjectLightbox(-1);
                        return;
                    }

                    if (event.target.closest('[data-project-lightbox-next], [data-project-lightbox-next-preview]')) {
                        event.preventDefault();
                        this.moveProjectLightbox(1);
                        return;
                    }

                    const lightboxBackdrop = event.target.closest('[data-project-lightbox-backdrop]');
                    if (lightboxBackdrop && event.target === lightboxBackdrop) {
                        this.closeProjectLightbox();
                    }
                });

                document.addEventListener('keydown', (event) => {
                    if (event.key === 'Escape') {
                        this.closeProjectLightbox();
                        return;
                    }

                    if (this.isProjectLightboxOpen()) {
                        if (event.key === 'ArrowLeft') {
                            event.preventDefault();
                            this.moveProjectLightbox(-1);
                            return;
                        }

                        if (event.key === 'ArrowRight') {
                            event.preventDefault();
                            this.moveProjectLightbox(1);
                            return;
                        }
                    }

                    if (!(event.target instanceof Element)) return;
                    const lightboxTrigger = event.target.closest('[data-project-lightbox-src]');
                    if (lightboxTrigger && (event.key === 'Enter' || event.key === ' ')) {
                        event.preventDefault();
                        this.openProjectLightbox(
                            lightboxTrigger.dataset.projectLightboxSrc,
                            Number(lightboxTrigger.dataset.projectLightboxIndex),
                            lightboxTrigger
                        );
                    }
                });
            }

            this.initCatalogFilters();
        },

        setupImageFallbacks() {
            if (this.imageFallbacksInitialized) return;
            this.imageFallbacksInitialized = true;

            document.addEventListener('error', (event) => {
                const target = event.target;
                if (!(target instanceof HTMLImageElement)) return;

                const isAvatar = target.matches('.nav-avatar, .comment-avatar, .comment-reply-preview__avatar, img[src*="/uploads/accounts/"]');
                if (!isAvatar || target.dataset.avatarFallbackApplied === '1') return;

                target.dataset.avatarFallbackApplied = '1';
                target.src = NO_AVATAR_URL;
            }, true);
        },

        searchBlogOnFly(query) {
            clearTimeout(SearchState.blogTimer);
            SearchState.blogTimer = setTimeout(() => {
                const listContainer = document.getElementById('blog-posts-list');
                if (!listContainer) return;

                listContainer.style.opacity = '0.5';

                fetch('/blog?search_ajax=1&q=' + encodeURIComponent(query), {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(res => res.json())
                .then(data => {
                    listContainer.style.opacity = '1';
                    if (data.status === 'success') {
                        listContainer.innerHTML = data.html;
                    }
                })
                .catch(err => {
                    listContainer.style.opacity = '1';
                    console.error('Blog search error:', err);
                });
            }, 300);
        },

        searchProjectsOnFly(query) {
            clearTimeout(SearchState.projectsTimer);
            SearchState.projectsTimer = setTimeout(() => {
                const listContainer = document.getElementById('catalog-projects-list');
                if (!listContainer) return;

                listContainer.style.opacity = '0.5';

                fetch('/projects?search_ajax=1&q=' + encodeURIComponent(query), {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(res => res.json())
                .then(data => {
                    listContainer.style.opacity = '1';
                    if (data.status === 'success') {
                        listContainer.innerHTML = data.html;
                        this.initCatalogFilters();
                    }
                })
                .catch(err => {
                    listContainer.style.opacity = '1';
                    console.error('Projects search error:', err);
                });
            }, 300);
        },

        applyCatalogFilter(filterValue) {
            const projectCards = document.querySelectorAll('#catalog-projects-list li');

            projectCards.forEach(card => {
                const cardCategory = card.getAttribute('data-category');
                const isVisible = filterValue === 'all' || cardCategory === filterValue;
                card.classList.toggle('hidden', !isVisible);
                card.toggleAttribute('aria-hidden', !isVisible);
                card.toggleAttribute('inert', !isVisible);
            });
        },

        initCatalogFilters() {
            const filterButtons = document.querySelectorAll('#catalog-filter-chips .filter-btn');
            if (!filterButtons.length) return;

            filterButtons.forEach(btn => {
                btn.onclick = () => {
                    filterButtons.forEach(b => b.classList.remove('active'));
                    btn.classList.add('active');

                    this.applyCatalogFilter(btn.getAttribute('data-filter'));
                };
            });

            const activeButton = document.querySelector('#catalog-filter-chips .filter-btn.active');
            this.applyCatalogFilter(activeButton ? activeButton.getAttribute('data-filter') : 'all');
        },

        setupThemeCustomizer() {
            const colorPicker = document.getElementById('m3-theme-color-picker');
            const presetButtons = document.querySelectorAll('.color-chip');
            
            try {
                const savedColor = localStorage.getItem('theme-color');
                if (savedColor) {
                    if (colorPicker) colorPicker.value = savedColor;
                    presetButtons.forEach(btn => {
                        if (btn.getAttribute('data-color') === savedColor) {
                            btn.classList.add('active');
                        } else {
                            btn.classList.remove('active');
                        }
                    });
                }
            } catch (e) {}

            if (colorPicker) {
                colorPicker.addEventListener('input', (e) => {
                    const color = e.target.value;
                    this.themeGenerator.applyTheme(color);
                    presetButtons.forEach(btn => btn.classList.remove('active'));
                });
            }

            presetButtons.forEach(btn => {
                btn.addEventListener('click', () => {
                    presetButtons.forEach(b => b.classList.remove('active'));
                    btn.classList.add('active');
                    
                    const color = btn.getAttribute('data-color');
                    if (colorPicker) colorPicker.value = color;
                    
                    this.themeGenerator.applyTheme(color);
                });
            });
        },

        // Генерирует случайный HEX цвет при клике на Blob
        randomizeTheme() {
            const randomColor = '#' + Math.floor(Math.random()*16777215).toString(16).padStart(6, '0');
            const colorPicker = document.getElementById('m3-theme-color-picker');
            if (colorPicker) colorPicker.value = randomColor;
            
            // Снимаем выбор с фишек-пресетов
            document.querySelectorAll('.color-chip').forEach(btn => btn.classList.remove('active'));
            
            this.themeGenerator.applyTheme(randomColor);
        },

        // 2. Раскрытие аккордеона услуг
        setupAccordions() {
            document.querySelectorAll('[data-accordion-toggle]').forEach(button => {
                const accordion = button.closest('.accordion');
                const panel = accordion ? accordion.querySelector('.accordion-collapse') : null;
                if (!accordion || !panel) return;

                button.onclick = () => this.toggleAccordion(button);
                button.setAttribute('aria-expanded', accordion.classList.contains('active') ? 'true' : 'false');
                panel.style.maxHeight = accordion.classList.contains('active') ? (panel.scrollHeight + 2) + 'px' : '0px';
            });
        },

        toggleAccordion(button) {
            const accordion = button.closest('.accordion');
            const panel = accordion ? accordion.querySelector('.accordion-collapse') : null;
            if (!accordion || !panel) return;

            const isOpen = accordion.classList.contains('active');

            document.querySelectorAll('.accordion').forEach(item => {
                const itemPanel = item.querySelector('.accordion-collapse');
                const itemButton = item.querySelector('[data-accordion-toggle]');
                item.classList.remove('active');
                if (itemPanel) itemPanel.style.maxHeight = '0px';
                if (itemButton) itemButton.setAttribute('aria-expanded', 'false');
            });

            if (!isOpen) {
                accordion.classList.add('active');
                button.setAttribute('aria-expanded', 'true');
                panel.style.maxHeight = (panel.scrollHeight + 2) + 'px';
            }
        },

        // 3. Фильтрация проектов
        setupProjectsFilter() {
            const filterButtons = document.querySelectorAll('#projects-filter-chips .filter-btn');
            const projectCards = Array.from(document.querySelectorAll('#portfolio-projects-list li'));
            const layoutClasses = ['post-item-1', 'post-item-2', 'post-item-3', 'tall', 'square', 'wide'];
            const maxCategoryCards = 3;

            const setCardLayout = (card, visibleIndex, visibleCount) => {
                card.classList.remove(...layoutClasses);
                card.classList.add('post-item-' + ((visibleIndex % 3) + 1));

                if (visibleCount === 1) {
                    card.classList.add('square');
                } else if (visibleCount === 2) {
                    card.classList.add('square');
                } else {
                    card.classList.add(visibleIndex % 3 === 0 ? 'tall' : 'square');
                }
            };

            const getCategoryRank = (card) => Number.parseInt(card.getAttribute('data-category-rank') || '0', 10);
            const isAllFeatured = (card) => card.getAttribute('data-all-featured') === '1';
            const selectVisibleCards = (filterValue) => {
                if (filterValue === 'all') {
                    return projectCards.filter(isAllFeatured);
                }

                return projectCards.filter(card => {
                    return card.getAttribute('data-category') === filterValue && getCategoryRank(card) < maxCategoryCards;
                }).slice(0, maxCategoryCards);
            };

            const applyFilter = (filterValue) => {
                const visibleCards = selectVisibleCards(filterValue);

                const list = document.getElementById('portfolio-projects-list');
                if (list) {
                    list.classList.remove('is-filtered-single');
                }

                projectCards.forEach(card => {
                    const visibleIndex = visibleCards.indexOf(card);
                    if (visibleIndex >= 0) {
                        setCardLayout(card, visibleIndex, visibleCards.length);
                        card.style.order = String(visibleIndex);
                        card.classList.remove('hidden');
                        card.removeAttribute('aria-hidden');
                        card.removeAttribute('inert');
                    } else {
                        card.style.order = '';
                        card.classList.add('hidden');
                        card.setAttribute('aria-hidden', 'true');
                        card.setAttribute('inert', '');
                    }
                });
            };

            applyFilter('all');

            filterButtons.forEach(btn => {
                btn.onclick = () => {
                    filterButtons.forEach(b => b.classList.remove('active'));
                    btn.classList.add('active');

                    const filterValue = btn.getAttribute('data-filter');
                    applyFilter(filterValue);
                };
            });
        },

        // 4. Анимация счетчиков статистики
        setupStatsAnimation() {
            const statNumbers = document.querySelectorAll('.m3-stat-number');
            
            const animateNumber = (element) => {
                const target = parseInt(element.getAttribute('data-target'), 10);
                const suffix = element.getAttribute('data-suffix') || '';
                if (!Number.isFinite(target) || target <= 0) {
                    element.textContent = '0' + suffix;
                    return;
                }
                let current = 0;
                const duration = 1200; // 1.2 секунды
                const stepTime = Math.max(16, Math.abs(Math.floor(duration / target)));
                
                const timer = setInterval(() => {
                    current++;
                    element.textContent = current + suffix;
                    if (current >= target) {
                        element.textContent = target + suffix;
                        clearInterval(timer);
                    }
                }, stepTime);
            };

            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        animateNumber(entry.target);
                        observer.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.5 });

            statNumbers.forEach(num => observer.observe(num));
        },

        // 5. Поведение плавающих лейблов инпутов
        setupFloatingLabels() {
            const inputs = document.querySelectorAll('.m3-text-field__input');
            inputs.forEach(input => {
                if (input.value.trim() !== '') {
                    input.classList.add('has-value');
                }
                input.addEventListener('blur', () => {
                    if (input.value.trim() !== '') {
                        input.classList.add('has-value');
                    } else {
                        input.classList.remove('has-value');
                    }
                });
            });
        },

        // 6. Мобильная навигация
        setupMobileNav() {
            const toggle = document.getElementById('mobile-nav-toggle');
            const nav = document.getElementById('m3-header-nav');
            if (!toggle || !nav) return;

            const closeMenu = () => {
                nav.classList.remove('is-open');
                toggle.setAttribute('aria-expanded', 'false');
                const icon = toggle.querySelector('i');
                if (icon) icon.className = 'fas fa-bars';
            };

            toggle.onclick = () => {
                const isOpen = nav.classList.toggle('is-open');
                toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
                const icon = toggle.querySelector('i');
                if (icon) icon.className = isOpen ? 'fas fa-times' : 'fas fa-bars';
            };

            nav.onclick = (event) => {
                if (event.target.closest('a')) {
                    closeMenu();
                }
            };
        },

        setupProjectGalleryCarousel() {
            document.querySelectorAll('[data-project-gallery-carousel]').forEach(carousel => {
                const rail = carousel.querySelector('[data-project-gallery-rail]');
                const buttons = Array.from(carousel.querySelectorAll('[data-project-gallery-scroll]'));
                const counter = carousel.querySelector('[data-project-gallery-counter]');
                if (!rail) return;

                const getItems = () => Array.from(rail.querySelectorAll('.project-gallery-item'));
                const getGap = () => {
                    const styles = window.getComputedStyle(rail);
                    return parseFloat(styles.columnGap || styles.gap || '0') || 0;
                };

                const updateState = () => {
                    const items = getItems();
                    const total = items.length;
                    const maxScroll = Math.max(rail.scrollWidth - rail.clientWidth, 0);
                    const isStatic = maxScroll <= 2;

                    carousel.classList.toggle('is-static', isStatic);
                    buttons.forEach(button => {
                        const direction = parseInt(button.dataset.projectGalleryScroll || '0', 10);
                        button.disabled = isStatic
                            || (direction < 0 && rail.scrollLeft <= 2)
                            || (direction > 0 && rail.scrollLeft >= maxScroll - 2);
                    });

                    if (!counter || total === 0) return;

                    const first = items[0];
                    const step = first ? first.getBoundingClientRect().width + getGap() : rail.clientWidth;
                    const visibleCount = first ? Math.max(1, Math.round((rail.clientWidth + getGap()) / step)) : 1;
                    const start = Math.min(total, Math.max(1, Math.round(rail.scrollLeft / Math.max(step, 1)) + 1));
                    const end = Math.min(total, start + visibleCount - 1);
                    counter.textContent = end > start ? (start + '-' + end + ' / ' + total) : (start + ' / ' + total);
                };

                if (carousel.dataset.projectGalleryReady !== '1') {
                    carousel.dataset.projectGalleryReady = '1';
                    let scrollTicking = false;

                    buttons.forEach(button => {
                        button.addEventListener('click', () => {
                            const direction = parseInt(button.dataset.projectGalleryScroll || '0', 10);
                            if (!direction) return;

                            rail.scrollBy({
                                left: direction * Math.max(rail.clientWidth - 24, 120),
                                behavior: 'smooth'
                            });
                        });
                    });

                    rail.addEventListener('scroll', () => {
                        if (scrollTicking) return;
                        scrollTicking = true;
                        window.requestAnimationFrame(() => {
                            scrollTicking = false;
                            updateState();
                        });
                    }, { passive: true });

                    if (typeof ResizeObserver !== 'undefined') {
                        const observer = new ResizeObserver(updateState);
                        observer.observe(rail);
                        carousel.__projectGalleryResizeObserver = observer;
                    } else {
                        window.addEventListener('resize', updateState);
                    }

                    rail.querySelectorAll('img').forEach(image => {
                        image.addEventListener('load', updateState, { once: true });
                    });
                }

                updateState();
            });
        },

        setupProjectLightbox() {
            const triggers = Array.from(document.querySelectorAll('.project-detail-container [data-project-lightbox-src]'));
            const lightboxes = Array.from(document.querySelectorAll('#m3-project-lightbox'));
            let lightbox = lightboxes.find((node) => node.closest('#spa-content')) || lightboxes[0] || null;

            lightboxes.forEach((node) => {
                if (node !== lightbox) {
                    node.remove();
                }
            });

            if (!lightbox || triggers.length === 0) {
                lightboxes.forEach((node) => node.remove());
                document.body.style.overflow = this.previousBodyOverflow || '';
                this.projectLightboxItems = [];
                this.projectLightboxIndex = 0;
                this.projectLightboxReturnFocus = null;
                return;
            }

            if (lightbox.parentElement !== document.body) {
                document.body.appendChild(lightbox);
            }

            this.projectLightboxItems = triggers
                .map((trigger) => {
                    const image = trigger.querySelector('img');
                    return {
                        src: trigger.dataset.projectLightboxSrc || '',
                        name: trigger.dataset.projectLightboxName || (image ? image.alt : ''),
                        alt: image ? image.alt : (window.tr("Детальный просмотр"))
                    };
                })
                .filter((item) => item.src);

            lightbox.classList.toggle('is-single', this.projectLightboxItems.length <= 1);
            this.setProjectLightboxSlide(Math.min(this.projectLightboxIndex, Math.max(this.projectLightboxItems.length - 1, 0)));
        },

        isProjectLightboxOpen() {
            const lightbox = document.getElementById('m3-project-lightbox');
            return !!(lightbox && lightbox.classList.contains('visible'));
        },

        openProjectLightbox(imgUrl, requestedIndex = null, trigger = null) {
            const lightbox = document.getElementById('m3-project-lightbox');
            if (!lightbox || !imgUrl) return;

            if (!this.projectLightboxItems.length) {
                this.setupProjectLightbox();
            }

            let index = Number.isFinite(requestedIndex) ? requestedIndex : -1;
            if (index < 0 || !this.projectLightboxItems[index] || this.projectLightboxItems[index].src !== imgUrl) {
                index = this.projectLightboxItems.findIndex((item) => item.src === imgUrl);
            }

            if (index < 0) {
                this.projectLightboxItems = [{ src: imgUrl, name: '', alt: (window.tr("Детальный просмотр")) }];
                index = 0;
            }

            if (!this.isProjectLightboxOpen()) {
                this.previousBodyOverflow = document.body.style.overflow || '';
            }

            this.projectLightboxReturnFocus = trigger instanceof HTMLElement ? trigger : document.activeElement;
            this.setProjectLightboxSlide(index);
            lightbox.classList.add('visible');
            lightbox.setAttribute('aria-hidden', 'false');
            lightbox.classList.toggle('is-single', this.projectLightboxItems.length <= 1);
            document.body.style.overflow = 'hidden';

            const closeButton = lightbox.querySelector('[data-project-lightbox-close]');
            if (closeButton) {
                closeButton.focus({ preventScroll: true });
            }
        },

        closeProjectLightbox() {
            const lightbox = document.getElementById('m3-project-lightbox');
            if (!lightbox) return;

            lightbox.classList.remove('visible');
            lightbox.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = this.previousBodyOverflow || '';

            const main = lightbox.querySelector('.m3-lightbox__main');
            if (main) {
                main.replaceChildren();
            }

            const previousFocus = this.projectLightboxReturnFocus;
            this.projectLightboxReturnFocus = null;
            if (previousFocus instanceof HTMLElement && document.contains(previousFocus)) {
                previousFocus.focus({ preventScroll: true });
            }
        },

        moveProjectLightbox(direction) {
            if (!this.isProjectLightboxOpen() || this.projectLightboxItems.length <= 1) return;

            const total = this.projectLightboxItems.length;
            this.setProjectLightboxSlide((this.projectLightboxIndex + direction + total) % total);
        },

        setProjectLightboxSlide(index) {
            const lightbox = document.getElementById('m3-project-lightbox');
            const total = this.projectLightboxItems.length;
            if (!lightbox || total === 0) return;

            const normalizedIndex = ((index % total) + total) % total;
            const item = this.projectLightboxItems[normalizedIndex];
            const main = lightbox.querySelector('.m3-lightbox__main');
            const peekPrev = lightbox.querySelector('[data-project-lightbox-prev-preview]');
            const peekNext = lightbox.querySelector('[data-project-lightbox-next-preview]');
            const name = lightbox.querySelector('.m3-lightbox__carousel-name');
            const dots = lightbox.querySelector('.m3-lightbox__carousel-dots');
            const counter = lightbox.querySelector('.m3-lightbox__carousel-counter');

            this.projectLightboxIndex = normalizedIndex;
            lightbox.classList.toggle('is-single', total <= 1);

            if (main) {
                main.replaceChildren(this.createProjectLightboxImage(item, true));
            }

            this.renderProjectLightboxPeek(peekPrev, normalizedIndex > 0 ? this.projectLightboxItems[normalizedIndex - 1] : null);
            this.renderProjectLightboxPeek(peekNext, normalizedIndex < total - 1 ? this.projectLightboxItems[normalizedIndex + 1] : null);

            if (name) {
                name.textContent = (window.tr("Галерея"));
            }

            if (dots) {
                const fragment = document.createDocumentFragment();
                this.projectLightboxItems.forEach((_, dotIndex) => {
                    const dot = document.createElement('span');
                    dot.className = 'm3-lightbox__carousel-dot' + (dotIndex === normalizedIndex ? ' is-active' : '');
                    fragment.appendChild(dot);
                });
                dots.replaceChildren(fragment);
            }

            if (counter) {
                counter.textContent = (normalizedIndex + 1) + '/' + total;
            }
        },

        createProjectLightboxImage(item, isMain = false) {
            const image = document.createElement('img');
            image.src = item.src;
            image.alt = isMain ? (item.alt || item.name || (window.tr("Детальный просмотр"))) : '';
            image.loading = isMain ? 'eager' : 'lazy';
            return image;
        },

        renderProjectLightboxPeek(container, item) {
            if (!container) return;

            container.replaceChildren();
            container.style.visibility = item ? 'visible' : 'hidden';
            if (item) {
                container.appendChild(this.createProjectLightboxImage(item, false));
            }
        },

        // 7. Snackbar уведомления
        showSnackbar(message, type = 'success') {
            let container = document.querySelector('.m3-snackbar-container');
            if (!container) {
                container = document.createElement('div');
                container.className = 'm3-snackbar-container';
                document.body.appendChild(container);
            }

            const snackbar = document.createElement('div');
            snackbar.className = `m3-snackbar ${type}`;
            
            const icon = type === 'success' 
                ? '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>' 
                : '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>';
            
            snackbar.innerHTML = `
                <div class="m3-snackbar__content">
                    ${icon}
                    <span>${message}</span>
                </div>
                <button class="m3-snackbar__close" type="button"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg></button>
            `;

            container.appendChild(snackbar);

            // Close button
            snackbar.querySelector('.m3-snackbar__close').addEventListener('click', () => {
                snackbar.classList.remove('visible');
                setTimeout(() => snackbar.remove(), 300);
            });

            // Trigger animation
            setTimeout(() => {
                snackbar.classList.add('visible');
            }, 10);

            // Auto dismiss
            setTimeout(() => {
                if (snackbar.parentNode) {
                    snackbar.classList.remove('visible');
                    setTimeout(() => snackbar.remove(), 350);
                }
            }, 4000);
        },

        // 8. Реальная отправка обратной связи к бэкенду
        submitForm(event) {
            event.preventDefault();
            
            const form = event.target;
            const submitBtn = document.getElementById('form-submit-btn');
            const btnLabel = submitBtn.querySelector('.m3-button__label');

            const name = document.getElementById('contact-name').value;
            const email = document.getElementById('contact-email').value;
            const message = document.getElementById('contact-message').value;

            // Блокируем кнопку, показываем лоадер
            submitBtn.disabled = true;
            btnLabel.innerHTML = (window.trHTML("Отправка сообщения...") + " <i class=\"fas fa-spinner fa-spin\" style=\"margin-left:8px;\"></i>");

            const formData = new FormData();
            formData.append('name', name);
            formData.append('email', email);
            formData.append('message', message);

            // Fetch POST запрос к контроллеру-обработчику
            fetch('/index.php?app=contact', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error((window.tr("Ошибка на стороне сервера.")));
                }
                return response.json();
            })
            .then(data => {
                submitBtn.disabled = false;
                btnLabel.innerHTML = (window.trHTML("Отправить сообщение") + " <i class=\"fas fa-paper-plane\" style=\"margin-left: 8px;\"></i>");

                if (data.status === 'success') {
                    this.showSnackbar((window.tr("Успешно! Ваша заявка сохранена. Я свяжусь с вами в ближайшее время.")), 'success');
                    form.reset();
                } else {
                    this.showSnackbar(data.message || (window.tr("Ошибка сохранения заявки.")), 'error');
                }
            })
            .catch(error => {
                submitBtn.disabled = false;
                btnLabel.innerHTML = (window.trHTML("Отправить сообщение") + " <i class=\"fas fa-paper-plane\" style=\"margin-left: 8px;\"></i>");
                this.showSnackbar((window.tr("Не удалось подключиться к серверу. Повторите попытку позже.")), 'error');
            });
        }
    };

    window.Portfolio = Portfolio;
    window.Router = Router;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => Portfolio.init());
    } else {
        Portfolio.init();
    }

})();

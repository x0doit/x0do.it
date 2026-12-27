(() => {
    const DEFAULT_NO_AVATAR_URL = '/design/x0doit/img/noava.svg';

    window.Portfolio = window.Portfolio || {};
    window.Portfolio.showSnackbar = window.Portfolio.showSnackbar || function(message, type) {
        const stack = document.getElementById('cpanel-toast');
        if (!stack) return;

        const item = document.createElement('div');
        item.className = 'cpanel-toast__item ' + (type || 'success');
        item.textContent = message;
        stack.appendChild(item);

        window.setTimeout(() => {
            item.style.opacity = '0';
            item.style.transform = 'translateY(10px)';
            item.style.transition = 'opacity 160ms ease, transform 160ms ease';
            window.setTimeout(() => item.remove(), 180);
        }, 3200);
    };

    const cpanelRuntime = window.ZePortfolioCpanel || {};
    const cpanelAuth = cpanelRuntime.auth || {};
    const NO_AVATAR_URL = cpanelRuntime.assets && cpanelRuntime.assets.noAvatar
        ? cpanelRuntime.assets.noAvatar
        : DEFAULT_NO_AVATAR_URL;
    let postsDb = cpanelRuntime.posts || {};
    let projectsDb = cpanelRuntime.projects || {};
    const shell = document.querySelector('.cpanel-shell');
    const navToggle = document.querySelector('[data-cpanel-nav-toggle]');
    const navClose = document.querySelector('[data-cpanel-nav-close]');
    const navBackdrop = document.querySelector('[data-cpanel-nav-backdrop]');
    const contentTarget = document.querySelector('[data-cpanel-content]');
    const titleTarget = document.querySelector('[data-cpanel-title]');
    const noteTarget = document.querySelector('[data-cpanel-note]');
    const headerTitleTarget = document.querySelector('[data-cpanel-header-title]');
    let cpanelNavigationRequest = 0;
    let modalFocusTimer = 0;

    function syncSidebarContactEmail(form) {
        const scope = form && form.querySelector ? form.querySelector('[name="settings_scope"]') : null;
        if (!scope || scope.value !== 'site') return;

        const source = form.querySelector('[name="contact_email"]');
        const target = document.querySelector('[data-cpanel-admin-email]');
        if (!source || !target) return;

        const nextEmail = source.value.trim() || target.dataset.cpanelAccountEmail || '';
        target.textContent = nextEmail;
    }

    document.addEventListener('error', (event) => {
        const target = event.target;
        if (!(target instanceof HTMLImageElement)) return;

        const isAvatar = target.matches('.cpanel-admin-avatar, img[src*="/uploads/accounts/"]');
        if (!isAvatar || target.dataset.avatarFallbackApplied === '1') return;

        target.dataset.avatarFallbackApplied = '1';
        target.src = NO_AVATAR_URL;
    }, true);

    function setNavOpen(isOpen) {
        if (!shell) return;
        shell.classList.toggle('is-nav-open', !!isOpen);
        if (navToggle) {
            navToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        }
    }

    if (shell && navToggle) {
        const mobileNav = window.matchMedia('(max-width: 980px)');
        mobileNav.addEventListener('change', () => setNavOpen(false));

        navToggle.addEventListener('click', () => {
            const open = !shell.classList.contains('is-nav-open');
            setNavOpen(open);
            if (open) navClose?.focus();
        });

        navClose?.addEventListener('click', () => {
            setNavOpen(false);
            navToggle.focus();
        });

        document.querySelectorAll('.cpanel-nav a').forEach((link) => {
            link.addEventListener('click', () => setNavOpen(false));
        });

        document.querySelectorAll('[data-cpanel-nav-toggle-group]').forEach((trigger) => {
            trigger.addEventListener('click', () => {
                const group = trigger.closest('[data-cpanel-nav-group]');
                if (!group) return;

                const nextOpen = !group.classList.contains('is-open');
                group.classList.toggle('is-open', nextOpen);
                trigger.setAttribute('aria-expanded', nextOpen ? 'true' : 'false');
            });
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && shell.classList.contains('is-nav-open')) {
                setNavOpen(false);
                navToggle.focus();
            }
        });
    }

    if (navBackdrop) {
        navBackdrop.addEventListener('click', () => {
            setNavOpen(false);
            navToggle?.focus();
        });
    }

    function sectionFromPath(pathname) {
        const parts = String(pathname || '').split('/').filter(Boolean);
        return parts[0] === 'cpanel' && parts[1] ? parts[1] : 'dashboard';
    }

    function settingsTabFromUrl(url) {
        const parsed = url instanceof URL ? url : new URL(String(url || window.location.href), window.location.origin);
        const parts = parsed.pathname.split('/').filter(Boolean);
        if (parts[0] === 'cpanel' && parts[1] === 'settings' && ['site', 'owner', 'languages', 'translations', 'updates'].includes(parts[2])) {
            return parts[2];
        }

        const queryTab = parsed.searchParams.get('tab');
        return queryTab === 'owner' ? 'owner' : 'site';
    }

    function pathFromHref(href) {
        const url = new URL(href, window.location.origin);
        return url.pathname + url.search;
    }

    function setActiveSection(section, settingsTab) {
        const normalized = section || sectionFromPath(window.location.pathname);
        const activeSettingsTab = settingsTab || settingsTabFromUrl(window.location.href);

        document.querySelectorAll('[data-cpanel-nav-group]').forEach(group => {
            const activeGroup = activeSettingsTab === 'translations' ? 'translations' : 'settings';
            const isActive = group.dataset.cpanelNavGroup === activeGroup && normalized === 'settings';
            group.classList.toggle('active', isActive);
            group.classList.toggle('is-open', isActive);
        });

        document.querySelectorAll('[data-cpanel-nav-toggle-group]').forEach((trigger) => {
            const isActive = trigger.closest('[data-cpanel-nav-group]').classList.contains('is-open');
            trigger.classList.toggle('active', isActive);
            trigger.setAttribute('aria-expanded', trigger.closest('[data-cpanel-nav-group]')?.classList.contains('is-open') ? 'true' : 'false');
        });

        document.querySelectorAll('.cpanel-nav a[href]').forEach((link) => {
            const linkUrl = new URL(link.href, window.location.origin);
            const linkSection = sectionFromPath(linkUrl.pathname);
            let isActive = linkSection === normalized;

            if (link.dataset.cpanelNavTab) {
                isActive = normalized === 'settings' && link.dataset.cpanelNavTab === activeSettingsTab;
            } else if (link.dataset.cpanelNavSection === 'settings') {
                isActive = normalized === 'settings';
            }

            if (link.dataset.studioView) {
                isActive = isActive && link.dataset.studioView === (document.querySelector('.locale-overview') ? 'overview' : 'editor');
            }
            link.classList.toggle('active', isActive);
        });
    }

    function closeOpenPanels() {
        setNavOpen(false);
        document.querySelectorAll('.cpanel-modal.visible').forEach((modal) => {
            setModalOpen(modal, false);
        });
    }

    function applyCpanelPayload(data, path, shouldPush) {
        if (!data || data.status !== 'success') {
            throw new Error('Invalid cpanel response');
        }

        document.querySelector('[data-translations]')?.studioCleanup?.();
        if (contentTarget) contentTarget.innerHTML = data.content || '';
        if (titleTarget) titleTarget.textContent = data.section_title || '';
        if (noteTarget) noteTarget.textContent = data.section_note || '';
        if (headerTitleTarget) headerTitleTarget.textContent = data.section_title || '';
        if (data.page_title) document.title = data.page_title;

        postsDb = data.posts_json_data || postsDb || {};
        projectsDb = data.projects_json_data || projectsDb || {};

        setupCpanelMediaUploads();
        setupCpanelRepeaters();
        setupCpanelChipEditors();
        setupCpanelSocialCards();
        setActiveSection(data.section, data.settings_tab);
        initializeUpdates();
        closeOpenPanels();
        window.scrollTo(0, 0);

        if (shouldPush && path && path !== (window.location.pathname + window.location.search)) {
            window.history.pushState({ cpanel: true, path }, '', path);
        }
        initializeStudio();
    }

    function cpanelNavigate(path, shouldPush = true) {
        if (!path || !contentTarget) {
            window.location.href = path || '/cpanel';
            return Promise.resolve();
        }

        const requestId = ++cpanelNavigationRequest;
        if (shell) shell.classList.add('is-loading');

        return fetch(path, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
            .then(response => {
                if (!response.ok) throw new Error('Cpanel request failed');
                return response.json();
            })
            .then(data => {
                if (requestId !== cpanelNavigationRequest) return;
                applyCpanelPayload(data, path, shouldPush);
            })
            .catch(() => {
                notify((window.tr("Не удалось загрузить раздел панели.")), 'error');
                window.location.href = path;
            })
            .finally(() => {
                if (requestId === cpanelNavigationRequest && shell) {
                    shell.classList.remove('is-loading');
                }
            });
    }

    function field(id) {
        return document.getElementById(id);
    }

    function focusFirstModalControl(modal) {
        if (!modal) return;
        window.clearTimeout(modalFocusTimer);
        modalFocusTimer = window.setTimeout(() => {
            if (modal.hidden || modal.getAttribute('aria-hidden') === 'true') return;
            const control = modal.querySelector('.cpanel-form input:not([type="hidden"]):not([disabled]), .cpanel-form textarea:not([disabled]), .cpanel-form select:not([disabled])')
                || modal.querySelector('button:not([disabled]), a[href], [tabindex]:not([tabindex="-1"])');
            if (control && typeof control.focus === 'function') {
                control.focus({ preventScroll: true });
            }
        }, 0);
    }

    function restoreModalFocus(modal) {
        const target = modal && modal.__cpanelReturnFocus;
        if (target && document.contains(target) && typeof target.focus === 'function') {
            target.focus({ preventScroll: true });
        }
        if (modal) {
            modal.__cpanelReturnFocus = null;
        }
    }

    function setModalOpen(modal, open) {
        if (!modal || (!open && modal.querySelector('form[aria-busy="true"]'))) return;
        modal.classList.toggle('visible', open);
        modal.setAttribute('aria-hidden', open ? 'false' : 'true');
        modal.hidden = !open;
        modal.toggleAttribute('inert', !open);
        if (open) {
            focusFirstModalControl(modal);
        } else {
            restoreModalFocus(modal);
        }
    }

    function setValue(id, value) {
        const node = field(id);
        if (node) node.value = value || '';
    }

    function splitMediaValue(value) {
        return String(value || '')
            .split(/[\r\n,]+/)
            .map(item => item.trim())
            .filter(Boolean);
    }

    function joinMediaValue(items) {
        return items
            .map(item => String(item || '').trim())
            .filter(Boolean)
            .filter((item, index, list) => list.indexOf(item) === index)
            .join(',');
    }

    function isCpanelImageFile(file) {
        if (!file) return false;
        const type = String(file.type || '').toLowerCase();
        const name = String(file.name || '').toLowerCase();
        return type.indexOf('image/') === 0 || /\.(ico|jpe?g|png|gif|webp)$/.test(name);
    }

    function mediaFileNameFromUrl(url) {
        try {
            const parsed = new URL(url, window.location.origin);
            const name = parsed.pathname.split('/').filter(Boolean).pop();
            return name ? decodeURIComponent(name) : (window.tr("Изображение"));
        } catch (error) {
            const name = String(url || '').split('/').filter(Boolean).pop();
            return name || (window.tr("Изображение"));
        }
    }

    function revokeMediaUrls(widget) {
        (widget.__cpanelObjectUrls || []).forEach(url => URL.revokeObjectURL(url));
        widget.__cpanelObjectUrls = [];
    }

    function syncMediaInputFiles(widget, input) {
        const files = widget.__cpanelSelectedFiles || [];
        if (typeof DataTransfer === 'undefined') return;

        const transfer = new DataTransfer();
        files.forEach(file => transfer.items.add(file));
        input.files = transfer.files;
    }

    function getMediaWidgetParts(widget) {
        const input = field(widget.dataset.cpanelMediaInput);
        const current = field(widget.dataset.cpanelMediaCurrent);
        return {
            input,
            current,
            preview: widget.querySelector('[data-cpanel-media-preview]'),
            counter: widget.querySelector('[data-cpanel-media-counter]'),
            mode: widget.dataset.cpanelMedia || 'single'
        };
    }

    function createMediaTile(src, label, badge, onRemove) {
        const tile = document.createElement('div');
        tile.className = 'cpanel-media-tile';

        const image = document.createElement('img');
        image.src = src;
        image.alt = label || (window.tr("Изображение"));
        image.loading = 'lazy';
        tile.appendChild(image);

        if (badge) {
            const badgeNode = document.createElement('span');
            badgeNode.className = 'cpanel-media-badge';
            badgeNode.textContent = badge;
            tile.appendChild(badgeNode);
        }

        const remove = document.createElement('button');
        remove.type = 'button';
        remove.className = 'cpanel-media-remove';
        remove.title = (window.tr("Убрать изображение"));
        remove.innerHTML = '<i class="fas fa-times"></i>';
        remove.addEventListener('click', onRemove);
        tile.appendChild(remove);

        return tile;
    }

    function renderMediaWidget(widget) {
        const { input, current, preview, counter, mode } = getMediaWidgetParts(widget);
        if (!input || !current || !preview) return;

        revokeMediaUrls(widget);
        preview.innerHTML = '';

        const selectedFiles = widget.__cpanelSelectedFiles || [];
        const currentItems = mode === 'gallery'
            ? splitMediaValue(current.value)
            : (current.value ? [current.value] : []);

        currentItems.forEach((url, index) => {
            preview.appendChild(createMediaTile(url, mediaFileNameFromUrl(url), mode === 'gallery' ? null : (window.tr("Текущее")), () => {
                const next = currentItems.filter((_, itemIndex) => itemIndex !== index);
                current.value = mode === 'gallery' ? joinMediaValue(next) : '';
                renderMediaWidget(widget);
            }));
        });

        selectedFiles.forEach((file, index) => {
            const objectUrl = URL.createObjectURL(file);
            widget.__cpanelObjectUrls.push(objectUrl);
            preview.appendChild(createMediaTile(objectUrl, file.name, (window.tr("Новое")), () => {
                widget.__cpanelSelectedFiles = selectedFiles.filter((_, itemIndex) => itemIndex !== index);
                syncMediaInputFiles(widget, input);
                renderMediaWidget(widget);
            }));
        });

        if (counter) {
            const total = currentItems.length + selectedFiles.length;
            if (mode === 'gallery') {
                counter.textContent = total + (" " + window.tr("изображений"));
            } else if (selectedFiles.length > 0) {
                counter.textContent = selectedFiles[0].name;
            } else {
                counter.textContent = currentItems.length > 0 ? (window.tr("Текущее изображение")) : (window.tr("Файл не выбран"));
            }
        }
    }

    function setMediaWidgetValue(hiddenId, value) {
        const widget = document.querySelector('[data-cpanel-media-current="' + hiddenId + '"]');
        const hidden = field(hiddenId);
        if (!widget || !hidden) return;

        const { input } = getMediaWidgetParts(widget);
        hidden.value = value || '';
        widget.__cpanelSelectedFiles = [];
        if (input) {
            input.value = '';
            syncMediaInputFiles(widget, input);
        }
        renderMediaWidget(widget);
    }

    function setupCpanelMediaUploads(root = document) {
        root.querySelectorAll('[data-cpanel-media]').forEach(widget => {
            if (widget.dataset.cpanelMediaReady === '1') return;
            widget.dataset.cpanelMediaReady = '1';
            widget.__cpanelSelectedFiles = [];
            widget.__cpanelObjectUrls = [];

            const { input, mode } = getMediaWidgetParts(widget);
            const browse = widget.querySelector('[data-cpanel-media-browse]');
            const dropzone = widget.querySelector('[data-cpanel-media-dropzone]');
            if (!input || !dropzone) return;

            if (browse) {
                browse.addEventListener('click', () => input.click());
            }

            input.addEventListener('change', () => {
                const picked = Array.from(input.files || []).filter(isCpanelImageFile);
                const current = mode === 'gallery' ? (widget.__cpanelSelectedFiles || []) : [];
                widget.__cpanelSelectedFiles = mode === 'gallery'
                    ? current.concat(picked)
                    : picked.slice(0, 1);
                syncMediaInputFiles(widget, input);
                renderMediaWidget(widget);
            });

            ['dragenter', 'dragover'].forEach(eventName => {
                dropzone.addEventListener(eventName, event => {
                    event.preventDefault();
                    widget.classList.add('is-dragover');
                });
            });

            ['dragleave', 'drop'].forEach(eventName => {
                dropzone.addEventListener(eventName, event => {
                    event.preventDefault();
                    widget.classList.remove('is-dragover');
                });
            });

            dropzone.addEventListener('drop', event => {
                const dropped = Array.from(event.dataTransfer.files || []).filter(isCpanelImageFile);
                const current = mode === 'gallery' ? (widget.__cpanelSelectedFiles || []) : [];
                widget.__cpanelSelectedFiles = mode === 'gallery'
                    ? current.concat(dropped)
                    : dropped.slice(0, 1);
                syncMediaInputFiles(widget, input);
                renderMediaWidget(widget);
            });

            renderMediaWidget(widget);
        });
    }

    function setupCpanelRepeaters(root = document) {
        root.querySelectorAll('[data-cpanel-repeat]').forEach(repeater => {
            if (repeater.dataset.cpanelRepeatReady === '1') return;
            repeater.dataset.cpanelRepeatReady = '1';

            const rows = Array.from(repeater.querySelectorAll('[data-cpanel-repeat-row]'));
            const indexes = rows
                .map(row => parseInt(row.dataset.repeatIndex || '0', 10))
                .filter(Number.isFinite);
            repeater.__cpanelRepeatIndex = indexes.length ? Math.max(...indexes) + 1 : rows.length;
        });
    }

    function chipValuesFromEditor(editor) {
        return Array.from(editor.querySelectorAll('[data-cpanel-chip-remove] span'))
            .map(node => String(node.textContent || '').trim())
            .filter(Boolean);
    }

    function syncChipEditor(editor) {
        const hidden = editor.querySelector('[data-cpanel-chip-value]');
        if (!hidden) return;
        const values = chipValuesFromEditor(editor).filter((value, index, list) => list.indexOf(value) === index);
        hidden.value = values.join(', ');
    }

    function createChip(value) {
        const chip = document.createElement('button');
        chip.type = 'button';
        chip.className = 'cpanel-chip';
        chip.dataset.cpanelChipRemove = '';
        chip.title = (window.tr("Удалить"));

        const label = document.createElement('span');
        label.textContent = value;
        chip.appendChild(label);

        const icon = document.createElement('i');
        icon.className = 'fas fa-times';
        chip.appendChild(icon);

        return chip;
    }

    function addChip(editor, rawValue) {
        const value = String(rawValue || '').trim();
        if (!value) return;

        const list = editor.querySelector('[data-cpanel-chip-list]');
        const input = editor.querySelector('[data-cpanel-chip-input]');
        if (!list) return;

        const exists = chipValuesFromEditor(editor).some(item => item.toLowerCase() === value.toLowerCase());
        if (!exists) {
            list.appendChild(createChip(value));
            syncChipEditor(editor);
        }

        if (input) input.value = '';
    }

    function setupCpanelChipEditors(root = document) {
        root.querySelectorAll('[data-cpanel-chip-editor]').forEach(editor => {
            if (editor.dataset.cpanelChipReady === '1') return;
            editor.dataset.cpanelChipReady = '1';

            const input = editor.querySelector('[data-cpanel-chip-input]');
            const add = editor.querySelector('[data-cpanel-chip-add]');
            const list = editor.querySelector('[data-cpanel-chip-list]');

            if (add) {
                add.addEventListener('click', () => addChip(editor, input ? input.value : ''));
            }

            if (input) {
                input.addEventListener('keydown', event => {
                    if (event.key === 'Enter' || event.key === ',') {
                        event.preventDefault();
                        addChip(editor, input.value);
                    }
                });
            }

            if (list) {
                list.addEventListener('click', event => {
                    if (!(event.target instanceof Element)) return;
                    const remove = event.target.closest('[data-cpanel-chip-remove]');
                    if (!remove) return;
                    event.preventDefault();
                    remove.remove();
                    syncChipEditor(editor);
                });
            }

            syncChipEditor(editor);
        });
    }

    function socialSummaryUrl(value) {
        const url = String(value || '').trim();
        if (!url) return (window.tr("Добавьте ссылку"));
        return url.replace(/^https?:\/\//i, '').replace(/\/$/, '');
    }

    function syncSocialCardSummary(card) {
        if (!card) return;

        const checkbox = card.querySelector('input[name^="social_active"]');
        const url = card.querySelector('input[name^="social_url"]');
        const state = card.querySelector('[data-cpanel-social-state]');
        const note = card.querySelector('.cpanel-social-summary__text small');
        const enabled = card.classList.contains('is-enabled');

        if (checkbox) checkbox.checked = enabled;
        if (state) state.innerHTML = enabled ? (window.tr("Включено")) : '<i class="fas fa-plus"></i>';
        if (note) note.textContent = enabled ? socialSummaryUrl(url ? url.value : '') : (window.tr("Не подключено"));
    }

    function syncSocialManager(manager) {
        if (!manager) return;

        const cards = Array.from(manager.querySelectorAll('[data-cpanel-social-card]'));
        const activeCards = cards.filter(card => card.classList.contains('is-enabled'));
        const empty = manager.querySelector('[data-cpanel-social-empty]');
        const picker = manager.querySelector('[data-cpanel-social-picker]');
        const pickerEmpty = manager.querySelector('[data-cpanel-social-picker-empty]');
        const search = manager.querySelector('[data-cpanel-social-picker-search]');
        const query = search ? search.value.trim().toLowerCase() : '';
        let available = 0;

        if (empty) empty.hidden = activeCards.length > 0;

        manager.querySelectorAll('[data-cpanel-social-pick]').forEach(button => {
            const key = button.dataset.socialKey || '';
            const card = cards.find(item => (item.dataset.socialKey || '') === key);
            const matches = !query || (button.dataset.socialSearch || '').toLowerCase().includes(query);
            const visible = !!card && !card.classList.contains('is-enabled') && matches;
            button.hidden = !visible;
            if (visible) available += 1;
        });

        if (pickerEmpty) pickerEmpty.hidden = available > 0;
        if (picker) {
            picker.dataset.allSelected = !query && activeCards.length === cards.length ? '1' : '0';
        }
    }

    function setSocialCardEnabled(card, enabled, clearUrl = false) {
        if (!card) return;

        const manager = card.closest('[data-cpanel-social-manager]');
        const url = card.querySelector('input[name^="social_url"]');

        card.classList.toggle('is-enabled', !!enabled);
        card.open = !!enabled;
        if (!enabled && clearUrl && url) url.value = '';

        syncSocialCardSummary(card);
        syncSocialManager(manager);

        if (enabled && url) {
            window.setTimeout(() => url.focus({ preventScroll: true }), 0);
        }
    }

    function setupCpanelSocialCards(root = document) {
        root.querySelectorAll('[data-cpanel-social-manager]').forEach(manager => {
            if (manager.dataset.cpanelSocialManagerReady === '1') {
                syncSocialManager(manager);
                return;
            }
            manager.dataset.cpanelSocialManagerReady = '1';

            const toggle = manager.querySelector('[data-cpanel-social-picker-toggle]');
            const picker = manager.querySelector('[data-cpanel-social-picker]');
            const close = manager.querySelector('[data-cpanel-social-picker-close]');
            const search = manager.querySelector('[data-cpanel-social-picker-search]');

            if (toggle && picker) {
                toggle.addEventListener('click', event => {
                    event.preventDefault();
                    picker.hidden = !picker.hidden;
                    if (!picker.hidden && search) {
                        window.setTimeout(() => search.focus({ preventScroll: true }), 0);
                    }
                    syncSocialManager(manager);
                });
            }

            if (close && picker) {
                close.addEventListener('click', event => {
                    event.preventDefault();
                    picker.hidden = true;
                });
            }

            if (search) {
                search.addEventListener('input', () => syncSocialManager(manager));
            }

            manager.addEventListener('click', event => {
                if (!(event.target instanceof Element)) return;
                const pick = event.target.closest('[data-cpanel-social-pick]');
                if (!pick) return;
                event.preventDefault();

                const key = pick.dataset.socialKey || '';
                const card = Array.from(manager.querySelectorAll('[data-cpanel-social-card]')).find(item => (item.dataset.socialKey || '') === key);
                if (!card) return;

                setSocialCardEnabled(card, true);
                if (picker) picker.hidden = true;
                if (search) search.value = '';
                card.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
            });

            syncSocialManager(manager);
        });

        root.querySelectorAll('[data-cpanel-social-card]').forEach(card => {
            if (card.dataset.cpanelSocialReady === '1') return;
            card.dataset.cpanelSocialReady = '1';

            const summary = card.querySelector('[data-cpanel-social-summary]');
            const checkbox = card.querySelector('input[name^="social_active"]');
            const disable = card.querySelector('[data-cpanel-social-disable]');
            const url = card.querySelector('input[name^="social_url"]');

            if (summary) {
                summary.addEventListener('click', event => {
                    if (!card.classList.contains('is-enabled')) {
                        event.preventDefault();
                        setSocialCardEnabled(card, true);
                    }
                });
            }

            if (checkbox) {
                checkbox.addEventListener('change', () => setSocialCardEnabled(card, checkbox.checked));
            }

            if (url) {
                url.addEventListener('input', () => syncSocialCardSummary(card));
            }

            if (disable) {
                disable.addEventListener('click', event => {
                    event.preventDefault();
                    setSocialCardEnabled(card, false, true);
                });
            }

            syncSocialCardSummary(card);
        });
    }

    function addCpanelRepeatRow(type, trigger) {
        const repeater = trigger.closest('[data-cpanel-repeat]');
        if (!repeater) return;

        const template = repeater.querySelector('template[data-cpanel-repeat-template="' + type + '"]');
        const target = repeater.querySelector('[data-cpanel-repeat-items]');
        if (!template || !target) return;

        const index = repeater.__cpanelRepeatIndex || target.querySelectorAll('[data-cpanel-repeat-row]').length;
        repeater.__cpanelRepeatIndex = index + 1;
        const html = template.innerHTML.replace(/__INDEX__/g, String(index));
        target.insertAdjacentHTML('beforeend', html);
        const added = target.lastElementChild;
        if (added && 'open' in added) {
            added.open = true;
        }
        setupCpanelChipEditors(added || target);
        setupCpanelSocialCards(added || target);
    }

    function setModalMode(type, isEdit) {
        const title = field('cpanel-' + type + '-modal-title');
        const submit = field('cpanel-' + type + '-submit');
        const labels = {
            post: {
                title: isEdit ? (window.tr("Редактирование статьи")) : (window.tr("Новая статья")),
                submit: isEdit ? (window.tr("Сохранить")) : (window.tr("Создать")),
                icon: isEdit ? 'fas fa-save' : 'fas fa-plus'
            },
            project: {
                title: isEdit ? (window.tr("Редактирование проекта")) : (window.tr("Новый проект")),
                submit: isEdit ? (window.tr("Сохранить")) : (window.tr("Создать")),
                icon: isEdit ? 'fas fa-save' : 'fas fa-plus'
            }
        };
        const next = labels[type];
        if (!next) return;

        if (title) title.textContent = next.title;
        if (submit) {
            const icon = submit.querySelector('i');
            const text = submit.querySelector('span');
            if (icon) icon.className = next.icon;
            if (text) text.textContent = next.submit;
            submit.setAttribute('aria-label', next.submit);
        }
    }

    function notify(message, type) {
        if (window.Portfolio && typeof window.Portfolio.showSnackbar === 'function') {
            window.Portfolio.showSnackbar(message, type || 'success');
            return;
        }
        window.alert(message);
    }

    function reload(path) {
        return cpanelNavigate(path);
    }

    function adminRequest(action, formData) {
        return fetch('/admin?act=' + encodeURIComponent(action), {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: formData
        }).then(response => response.json());
    }

    function refreshHomeProjectSelection(panel) {
        const inputs = Array.from(panel.querySelectorAll('[data-home-project]'));
        const busy = panel.dataset.saving === 'true';
        const dirty = inputs.some(input => input.checked !== input.defaultChecked);
        panel.querySelector('[data-home-count]').textContent = inputs.filter(input => input.checked).length + ' / ' + inputs.length;
        panel.querySelector('[data-save-home-projects]').disabled = busy || !dirty;
        panel.querySelector('[data-reset-home-projects]').disabled = busy || !dirty;
        inputs.forEach(input => { input.disabled = busy; });
        panel.querySelectorAll('[data-cpanel-action]').forEach(button => { button.disabled = busy; });
    }

    document.addEventListener('change', event => {
        if (!(event.target instanceof Element) || !event.target.matches('[data-home-project]')) return;
        const panel = event.target.closest('[data-home-projects]');
        if (panel) refreshHomeProjectSelection(panel);
    });

    document.addEventListener('click', async event => {
        const button = event.target instanceof Element && event.target.closest('[data-save-home-projects], [data-reset-home-projects]');
        if (!button || button.disabled) return;
        const panel = button.closest('[data-home-projects]');
        const inputs = Array.from(panel.querySelectorAll('[data-home-project]'));
        if (button.hasAttribute('data-reset-home-projects')) {
            inputs.forEach(input => { input.checked = input.defaultChecked; });
            refreshHomeProjectSelection(panel);
            return;
        }
        const formData = new FormData();
        formData.append('token', panel.dataset.token);
        formData.append('project_ids', JSON.stringify(inputs.filter(input => input.checked).map(input => Number(input.value))));
        panel.dataset.saving = 'true';
        refreshHomeProjectSelection(panel);
        try {
            const data = await adminRequest('save_home_projects', formData);
            if (data.status !== 'success') throw new Error(data.message || window.tr('Не удалось сохранить настройки.'));
            const saved = new Set(data.ids.map(Number));
            inputs.forEach(input => { input.checked = input.defaultChecked = saved.has(Number(input.value)); });
            notify(data.message, 'success');
        } catch (error) {
            notify(window.tr('Не удалось сохранить настройки.'), 'error');
        } finally {
            delete panel.dataset.saving;
            refreshHomeProjectSelection(panel);
        }
    });

    function getZePortfolioRealtimeUrlCandidates() {
        if (window.ZEPORTFOLIO_REALTIME_URL) {
            return [String(window.ZEPORTFOLIO_REALTIME_URL).replace(/\/$/, '')];
        }

        const host = window.location.hostname || 'zeportfolio.local';
        const isLoopback = ['localhost', '127.0.0.1', '[::1]', '::1'].includes(host);
        const isLocalDomain = isLoopback || host.endsWith('.local') || host.endsWith('.localhost') || host.endsWith('.test');
        const pageProtocol = window.location.protocol === 'https:' ? 'https:' : 'http:';
        const protocols = [];
        const addProtocol = (protocol) => {
            if (protocol && !protocols.includes(protocol)) {
                protocols.push(protocol);
            }
        };

        if (window.ZEPORTFOLIO_REALTIME_PROTOCOL) {
            addProtocol(window.ZEPORTFOLIO_REALTIME_PROTOCOL);
        } else if (isLoopback) {
            addProtocol('http:');
            addProtocol('https:');
        } else if (isLocalDomain) {
            addProtocol('https:');
            addProtocol('http:');
        } else {
            addProtocol(pageProtocol);
        }

        return protocols.map(protocol => protocol + '//' + host + ':8101');
    }

    function getZePortfolioRealtimeUrl() {
        return window.__zePortfolioRealtimeUrl || getZePortfolioRealtimeUrlCandidates()[0];
    }

    function loadCpanelSocketClient() {
        if (window.io) return Promise.resolve();
        if (window.__cpanelSocketClientPromise) return window.__cpanelSocketClientPromise;

        window.__cpanelSocketClientPromise = new Promise((resolve, reject) => {
            const urls = getZePortfolioRealtimeUrlCandidates();
            let index = 0;

            const finishLoad = (url, script, resolveLoad, rejectLoad, error) => {
                if (typeof window.io === 'function') {
                    script.dataset.loaded = '1';
                    window.__zePortfolioRealtimeUrl = url;
                    resolveLoad();
                    return;
                }

                script.dataset.failed = '1';
                script.remove();
                rejectLoad(error || new Error('Socket.IO client did not expose window.io'));
            };

            const loadNext = () => {
                const url = urls[index];
                const existing = document.querySelector('script[data-socketio-client="zeportfolio-cpanel"][data-realtime-url="' + url + '"]');
                if (existing) {
                    if (existing.dataset.loaded === '1' && typeof window.io === 'function') {
                        window.__zePortfolioRealtimeUrl = url;
                        resolve();
                        return;
                    }
                    if (existing.dataset.failed === '1' || existing.dataset.loaded === '1') {
                        existing.remove();
                    } else {
                        existing.addEventListener('load', () => {
                            finishLoad(url, existing, resolve, (error) => {
                                index += 1;
                                if (index < urls.length) {
                                    loadNext();
                                } else {
                                    window.__cpanelSocketClientPromise = null;
                                    reject(error);
                                }
                            });
                        }, { once: true });
                        existing.addEventListener('error', (error) => {
                            existing.remove();
                            index += 1;
                            if (index < urls.length) {
                                loadNext();
                            } else {
                                window.__cpanelSocketClientPromise = null;
                                reject(error);
                            }
                        }, { once: true });
                        return;
                    }
                }

                if (typeof window.io === 'function') {
                    window.__zePortfolioRealtimeUrl = url;
                    resolve();
                    return;
                }

                const script = document.createElement('script');
                script.src = url + '/socket.io/socket.io.js';
                script.async = true;
                script.dataset.socketioClient = 'zeportfolio-cpanel';
                script.dataset.realtimeUrl = url;
                script.onload = () => {
                    finishLoad(url, script, resolve, (error) => {
                        index += 1;
                        if (index < urls.length) {
                            loadNext();
                            return;
                        }
                        window.__cpanelSocketClientPromise = null;
                        reject(error);
                    });
                };
                script.onerror = (error) => {
                    script.remove();
                    index += 1;
                    if (index < urls.length) {
                        loadNext();
                        return;
                    }
                    window.__cpanelSocketClientPromise = null;
                    reject(error);
                };
                document.head.appendChild(script);
            };

            if (!urls.length) {
                reject(new Error('Realtime URL is not configured'));
                return;
            }

            loadNext();
        });

        return window.__cpanelSocketClientPromise;
    }

    function broadcastCommentChange(postId, commentId) {
        if (!postId || !commentId) return Promise.resolve();

        return loadCpanelSocketClient()
            .then(() => {
                const realtimeUrl = getZePortfolioRealtimeUrl();
                if (typeof window.io !== 'function') return;

                return new Promise((resolve) => {
                    let settled = false;
                    let attempts = 0;
                    let started = false;
                    const retryTimers = [];
                    const maxAttempts = 3;
                    const payload = {
                        post_id: parseInt(postId, 10),
                        comment_id: parseInt(commentId, 10)
                    };
                    const socket = window.io(realtimeUrl, {
                        withCredentials: true,
                        transports: ['websocket', 'polling'],
                        auth: {
                            source: 'cpanel',
                            user_id: cpanelAuth.user_id || 0,
                            hid: cpanelAuth.hid || ''
                        }
                    });
                    const done = () => {
                        if (settled) return;
                        settled = true;
                        window.clearTimeout(timer);
                        retryTimers.forEach((retryTimer) => window.clearTimeout(retryTimer));
                        socket.disconnect();
                        resolve();
                    };
                    const timer = window.setTimeout(done, 5200);
                    const emitChange = () => {
                        if (settled || attempts >= maxAttempts) return;
                        attempts += 1;
                        const handleAck = (error, response) => {
                            const delivered = !error && response && response.status === 'success' && Number(response.listeners || 0) > 0;
                            if (delivered || attempts >= maxAttempts) {
                                done();
                            }
                        };

                        if (typeof socket.timeout === 'function') {
                            socket.timeout(1800).emit('comment:changed', payload, handleAck);
                        } else {
                            socket.emit('comment:changed', payload, (response) => handleAck(null, response));
                        }
                    };
                    const startBroadcast = () => {
                        if (started) return;
                        started = true;
                        emitChange();
                        retryTimers.push(window.setTimeout(emitChange, 350));
                        retryTimers.push(window.setTimeout(emitChange, 900));
                    };

                    socket.once('connect', startBroadcast);
                    socket.once('realtime:ready', startBroadcast);
                    socket.once('connect_error', done);
                    socket.once('disconnect', () => {
                        if (!started) done();
                    });
                    if (socket.connected) startBroadcast();
                });
            })
            .catch(() => {});
    }

    window.cpanelCloseModal = function(type) {
        const modal = field('cpanel-' + type + '-modal');
        setModalOpen(modal, false);
    };

    function openModal(type, trigger) {
        const modal = field('cpanel-' + type + '-modal');
        if (modal && trigger instanceof HTMLElement) {
            modal.__cpanelReturnFocus = trigger;
        }
        setModalOpen(modal, true);
    }

    window.cpanelEditPost = function(id, trigger) {
        const form = field('cpanel-post-form');
        if (!form) return;
        form.reset();
        setValue('cpanel-post-id', id || 0);
        setMediaWidgetValue('cpanel-post-image-current', '');
        setModalMode('post', id > 0);

        if (id > 0 && postsDb[id]) {
            const data = postsDb[id];
            setValue('cpanel-post-title', data.title);
            setValue('cpanel-post-category', data.category);
            setValue('cpanel-post-tech', data.tech);
            setMediaWidgetValue('cpanel-post-image-current', data.image);
            setValue('cpanel-post-text', data.text);
        }

        openModal('post', trigger);
    };

    window.cpanelSavePost = function(event) {
        event.preventDefault();
        const form = event.target && event.target.closest ? event.target.closest('form') : event.currentTarget;
        adminRequest('save_post', new FormData(form))
            .then(data => {
                if (data.status === 'success') {
                    notify(data.message || (window.tr("Статья сохранена.")), 'success');
                    window.cpanelCloseModal('post');
                    reload('/cpanel/blog');
                } else {
                    notify(data.message || (window.tr("Не удалось сохранить статью.")), 'error');
                }
            })
            .catch(() => notify((window.tr("Не удалось связаться с сервером.")), 'error'));
    };

    window.cpanelDeletePost = function(id) {
        if (!window.confirm((window.tr("Удалить статью и связанные комментарии?")))) return;
        const formData = new FormData();
        formData.append('post_id', id);

        adminRequest('delete_post', formData)
            .then(data => {
                if (data.status === 'success') {
                    notify(data.message || (window.tr("Статья удалена.")), 'success');
                    const row = field('admin-post-row-' + id);
                    if (row) row.remove();
                } else {
                    notify(data.message || (window.tr("Не удалось удалить статью.")), 'error');
                }
            })
            .catch(() => notify((window.tr("Не удалось связаться с сервером.")), 'error'));
    };

    window.cpanelEditProject = function(id, trigger) {
        const form = field('cpanel-project-form');
        if (!form) return;
        form.reset();
        setValue('cpanel-project-id', id || 0);
        setMediaWidgetValue('cpanel-project-image-current', '');
        setMediaWidgetValue('cpanel-project-gallery', '');
        setModalMode('project', id > 0);

        if (id > 0 && projectsDb[id]) {
            const data = projectsDb[id];
            setValue('cpanel-project-title', data.title);
            setValue('cpanel-project-category', data.category);
            setValue('cpanel-project-descr', data.descr);
            setValue('cpanel-project-full-descr', data.full_descr);
            setValue('cpanel-project-tech', data.tech);
            setMediaWidgetValue('cpanel-project-image-current', data.image);
            setValue('cpanel-project-link', data.link === '#' ? '' : data.link);
            setMediaWidgetValue('cpanel-project-gallery', data.gallery);
        }

        openModal('project', trigger);
    };

    window.cpanelSaveProject = async function(event) {
        event.preventDefault();
        const form = event.target.closest('form');
        if (form.inert) return;
        const widget = form.querySelector('[data-cpanel-media="gallery"]');
        const { input, current } = getMediaWidgetParts(widget);
        const maxFiles = Math.min(Number(form.dataset.maxFiles) || 16, 16);
        const maxBytes = Math.min(Number(form.dataset.maxPost) || Infinity, 32 * 1024 * 1024) - 128 * 1024;
        const pending = widget.__cpanelSelectedFiles.slice();
        const creating = !Number(form.elements.project_id.value);
        form.inert = true;
        form.setAttribute('aria-busy', 'true');
        try {
            do {
                const body = new FormData(form);
                body.delete('gallery_files[]');
                const cover = body.get('image_file');
                const hasCover = Boolean(cover && cover.name);
                if (!hasCover) body.delete('image_file');
                let bytes = hasCover ? cover.size : 0;
                let count = 0;
                for (const file of pending) {
                    if (count + Number(hasCover) >= maxFiles || bytes + file.size > maxBytes) break;
                    body.append('gallery_files[]', file);
                    bytes += file.size;
                    count++;
                }
                if (bytes > maxBytes || (pending.length && !count && !hasCover)) {
                    notify(window.tr("Сервер принял не все изображения. Попробуйте загрузить меньше файлов."), 'error');
                    return;
                }
                const original = projectsDb[body.get('project_id')];
                body.set('original_gallery', original ? original.gallery : '');
                body.set('expected_gallery_count', String(count));
                const data = await adminRequest('save_project', body);
                if (data.status !== 'success' || data.accepted !== count || !data.project_id) {
                    notify(data.message || window.tr("Не удалось сохранить проект."), 'error');
                    return;
                }

                // A retry must start with the first unconfirmed file, even on a new project.
                form.elements.project_id.value = data.project_id;
                current.value = data.gallery;
                projectsDb[data.project_id] = {
                    id: data.project_id, gallery: data.gallery, image: data.image,
                    title: body.get('title'), category: body.get('category'), descr: body.get('descr'),
                    full_descr: body.get('full_descr'), tech: body.get('tech'), link: body.get('link')
                };
                if (hasCover) setMediaWidgetValue('cpanel-project-image-current', data.image);
                pending.splice(0, count);
                widget.__cpanelSelectedFiles = pending;
                syncMediaInputFiles(widget, input);
            } while (pending.length);
        } catch {
            notify(window.tr("Не удалось связаться с сервером."), 'error');
            return;
        } finally {
            form.inert = false;
            form.removeAttribute('aria-busy');
            renderMediaWidget(widget);
        }
        notify(creating ? window.tr("Проект добавлен!") : window.tr("Проект обновлен!"), 'success');
        window.cpanelCloseModal('project');
        reload('/cpanel/projects');
    };

    window.cpanelSaveSettings = function(event) {
        event.preventDefault();
        const form = event.target && event.target.closest ? event.target.closest('form') : event.currentTarget;
        adminRequest('save_settings', new FormData(form))
            .then(data => {
                if (data.status === 'success') {
                    notify(data.message || (window.tr("Настройки сохранены.")), 'success');
                    syncSidebarContactEmail(form);
                    window.setTimeout(() => {
                        window.location.href = window.location.pathname + window.location.search;
                    }, 350);
                } else {
                    notify(data.message || (window.tr("Не удалось сохранить настройки.")), 'error');
                }
            })
            .catch(() => notify((window.tr("Не удалось связаться с сервером.")), 'error'));
    };

    window.cpanelDeleteProject = function(id) {
        if (!window.confirm((window.tr("Удалить проект?")))) return;
        const formData = new FormData();
        formData.append('project_id', id);

        adminRequest('delete_project', formData)
            .then(data => {
                if (data.status === 'success') {
                    notify(data.message || (window.tr("Проект удален.")), 'success');
                    const row = field('admin-project-row-' + id);
                    if (row) row.remove();
                    const panel = document.querySelector('[data-home-projects]');
                    if (panel) {
                        if (panel.querySelectorAll('[data-home-project]').length === 0 || panel.querySelector('[data-save-home-projects]').disabled) reload('/cpanel/projects');
                        else refreshHomeProjectSelection(panel);
                    }
                } else {
                    notify(data.message || (window.tr("Не удалось удалить проект.")), 'error');
                }
            })
            .catch(() => notify((window.tr("Не удалось связаться с сервером.")), 'error'));
    };

    window.cpanelChangeRole = function(userId, groupId) {
        const formData = new FormData();
        formData.append('target_user_id', userId);
        formData.append('groups', groupId);

        adminRequest('change_role', formData)
            .then(data => {
                notify(data.message || (window.tr("Роль обновлена.")), data.status === 'success' ? 'success' : 'error');
                if (data.status === 'success') reload('/cpanel/users');
            })
            .catch(() => notify((window.tr("Не удалось связаться с сервером.")), 'error'));
    };

    window.cpanelToggleBan = function(userId) {
        const formData = new FormData();
        formData.append('target_user_id', userId);

        adminRequest('toggle_ban', formData)
            .then(data => {
                notify(data.message || (window.tr("Статус обновлен.")), data.status === 'success' ? 'success' : 'error');
                if (data.status === 'success') reload('/cpanel/users');
            })
            .catch(() => notify((window.tr("Не удалось связаться с сервером.")), 'error'));
    };

    window.cpanelDeleteMessage = function(id) {
        if (!window.confirm((window.tr("Удалить сообщение?")))) return;
        const formData = new FormData();
        formData.append('message_id', id);

        adminRequest('delete_message', formData)
            .then(data => {
                if (data.status === 'success') {
                    notify(data.message || (window.tr("Сообщение удалено.")), 'success');
                    const card = field('admin-message-card-' + id);
                    if (card) card.remove();
                } else {
                    notify(data.message || (window.tr("Не удалось удалить сообщение.")), 'error');
                }
            })
            .catch(() => notify((window.tr("Не удалось связаться с сервером.")), 'error'));
    };

    window.cpanelModerateComment = function(commentId, postId, action) {
        const isRestore = action === 'restore_comment';
        const message = isRestore ? (window.tr("Восстановить комментарий?")) : (window.tr("Скрыть комментарий?"));
        if (!window.confirm(message)) return;

        const formData = new FormData();
        formData.append('comment_id', commentId);

        adminRequest(action, formData)
            .then(data => {
                if (data.status === 'success') {
                    notify(data.message || (isRestore ? (window.tr("Комментарий восстановлен.")) : (window.tr("Комментарий скрыт."))), 'success');
                    broadcastCommentChange(data.post_id || postId, data.comment_id || commentId)
                        .finally(() => reload('/cpanel/comments'));
                } else {
                    notify(data.message || (window.tr("Не удалось обновить комментарий.")), 'error');
                }
            })
            .catch(() => notify((window.tr("Не удалось связаться с сервером.")), 'error'));
    };

    function languageDirty(form) {
        form.dataset.path = location.pathname + location.search;
        form.setAttribute('data-dirty', '');
    }

    document.addEventListener('click', event => {
        const button = event.target.closest('[data-move]');
        if (!button) return;
        const row = button.closest('.locale-row');
        if (!row) return;
        const up = button.dataset.move === 'up';
        const adjacent = up ? row.previousElementSibling : row.nextElementSibling;
        if (!adjacent) return;
        if (up) adjacent.before(row);
        else adjacent.after(row);
        button.focus({preventScroll: true});
        languageDirty(button.form);
    });

    document.addEventListener('change', event => {
        const form = event.target.form;
        if (form?.matches('[data-original-language]')) {
            form.querySelector('button').disabled = event.target.selectedOptions[0].defaultSelected;
        }
        if (!form?.matches('[data-languages]')) return;
        languageDirty(form);
        const current = form.querySelector('[data-code="' + form.elements.language.value + '"] input[type="checkbox"]');
        if (!current.checked && event.target === current) notify(window.tr('Включите основной язык сайта.'), 'error');
        current.checked = true;
    });

    document.addEventListener('submit', async event => {
        const form = event.target;
        if (!form.matches('[data-languages], [data-original-language]')) return;
        event.preventDefault();
        if (form.inert) return;
        const policy = form.hasAttribute('data-languages');
        form.inert = true;
        try {
            if (form.matches('[data-original-language]') && !await canNavigateStudio()) return;
            const response = await fetch(location.pathname, {method: 'POST', redirect: 'error', body: new FormData(form)});
            const result = await response.json();
            if (result.status !== 'success') {
                notify(result.message, 'error');
                return;
            }
            form.removeAttribute('data-dirty');
            if (policy) location.reload();
            else {
                const option = form.elements.original.selectedOptions[0];
                for (const item of form.elements.original.options) item.defaultSelected = item === option;
                form.querySelector('button').disabled = true;
                notify(result.message, 'success');
                if (!translationDirty() && form.isConnected) await cpanelNavigate(location.pathname + location.search, false);
            }
        } catch {
            notify(window.tr('Не удалось связаться с сервером.'), 'error');
        } finally {
            form.inert = false;
        }
    });

    function translationDirty() {
        return document.querySelector('[data-translations][data-dirty], [data-languages][data-dirty]');
    }

    function confirmTranslationLeave() {
        const form = translationDirty();
        return !form || (!form.inert && window.confirm(window.tr('Изменения не сохранены. Выйти без сохранения?')));
    }

    window.addEventListener('beforeunload', event => {
        if (!translationDirty()) return;
        event.preventDefault();
        event.returnValue = true;
    });

    async function canNavigateStudio() {
        const form = translationDirty();
        if (!form?.flushStudio) return confirmTranslationLeave();
        if (form.inert) return false;
        if (await form.flushStudio() && !form.hasAttribute('data-dirty')) return true;
        return confirmTranslationLeave();
    }

    document.addEventListener('change', async event => {
        const select = event.target;
        if (select.matches('[data-translation-locale]')) {
            if (!await canNavigateStudio()) {
                select.value = select.querySelector('[selected]').value;
                return;
            }
            const query = new URLSearchParams({locale: select.value, group: select.dataset.group, entity: select.dataset.entity});
            cpanelNavigate('/cpanel/settings/translations?' + query);
        }
        if (!select.matches('[data-update-channel]')) return;
        const panel = document.querySelector('[data-cpanel-update]');
        const previous = select.dataset.updateChannel;
        if (panel.dataset.queued === 'true' || (select.value === 'preview' &&
            !window.confirm(window.tr('Пре-релизы могут содержать ошибки. Включить тестовый канал?')))) {
            select.value = previous;
            return;
        }
        select.disabled = true;
        panel.querySelector('[data-update-apply]').hidden = true;
        try {
            const result = await updateRequest(panel, 'channel', '', select.value);
            if (result.status !== 'success') throw new Error();
            await cpanelNavigate('/cpanel/settings/updates', false);
        } catch {
            select.value = previous;
            notify(window.tr('Не удалось сохранить настройки.'), 'error');
        } finally {
            select.disabled = false;
        }
    });

    function initializeStudio() {
        const root = document.querySelector('.translation-workbench');
        if (!root) return;
        const list = root.querySelector('#studio-list');
        const toggle = root.querySelector('[data-list-toggle]');
        const search = list.querySelector('input');
        const filter = list.querySelector('select');
        const form = root.querySelector('[data-translations]');
        const setList = visible => {
            list.hidden = !visible;
            toggle.setAttribute('aria-expanded', String(visible));
        };
        const updateList = () => {
            const term = search.value.trim().toLocaleLowerCase();
            const links = list.querySelectorAll('a');
            for (const link of links) {
                link.hidden = !link.textContent.toLocaleLowerCase().includes(term)
                    || (!!filter.value && !link.dataset.flags.split(' ').includes(filter.value));
                const url = new URL(link.href);
                if (filter.value) url.searchParams.set('filter', filter.value);
                else url.searchParams.delete('filter');
                link.href = url.href;
            }
            list.querySelector('[data-no-results]').hidden = Array.from(links).some(link => !link.hidden);
        };
        toggle.addEventListener('click', () => setList(list.hidden));
        search.addEventListener('input', updateList);
        filter.addEventListener('change', updateList);
        updateList();
        if (!form) return;
        const narrow = matchMedia('(max-width: 800px)');
        function fitList() {
            setList(!narrow.matches && list.querySelectorAll('a').length > 1);
        }
        fitList();
        narrow.addEventListener('change', fitList);

        const fields = [...form.querySelectorAll('textarea')];
        const row = field => field.closest('[data-state]');
        const checkbox = field => row(field).querySelector('[data-select-field]');
        const changed = field => field.value !== field.defaultValue || !!row(field).querySelector('[data-review]:checked');
        const all = form.querySelector('[data-select-all]');
        const discard = form.querySelector('[data-discard-draft]');
        const save = form.querySelector('[value="draft"]');
        const publish = form.querySelector('[value="publish"]');
        const preview = form.querySelector('[data-preview]');
        const output = form.querySelector('output');
        let pending = null, timer, conflict = false, busy = false;
        let unconfirmed = null, attempt = 0;
        function status(message, error = false) {
            output.textContent = message;
            output.classList.toggle('is-error', error);
        }
        function resize(field) {
            if (!matchMedia('(max-width: 620px)').matches) row(field).querySelector('details').open = true;
            field.style.height = 'auto';
            field.style.height = (field.scrollHeight + 2) + 'px';
        }
        let previousWidth = 0;
        const observer = new ResizeObserver(entries => {
            if (!form.isConnected) return;
            const width = entries[0].contentRect.width;
            if (width === previousWidth) return;
            previousWidth = width;
            fields.forEach(resize);
        });
        observer.observe(form);
        form.studioCleanup = () => {
            clearTimeout(timer);
            observer.disconnect();
            narrow.removeEventListener('change', fitList);
            window.removeEventListener('online', reconnect);
        };
        function sync() {
            let selected = 0, eligible = 0, drafts = 0;
            for (const field of fields) {
                const box = checkbox(field);
                box.disabled = !(changed(field) || field.hasAttribute('data-draft'));
                if (box.disabled) box.checked = false;
                else eligible++;
                if (box.checked) {
                    selected++;
                    if (field.hasAttribute('data-draft')) drafts++;
                }
            }
            const dirty = !!unconfirmed || fields.some(changed);
            form.toggleAttribute('data-dirty', dirty || !!pending || busy);
            all.checked = eligible > 0 && selected === eligible;
            all.indeterminate = selected > 0 && selected < eligible;
            all.disabled = !eligible;
            form.querySelector('[data-selected-count]').textContent = selected;
            save.disabled = !dirty || !!pending || conflict;
            publish.disabled = !selected || conflict || fields.some(f => checkbox(f).checked && row(f).dataset.state === 'stale' && !changed(f));
            discard.disabled = !selected || conflict || drafts !== selected;
            preview.disabled = conflict;
        }
        async function request(mode, edits = {}, surface = '') {
            const {group, entity, locale, token, revision} = form.dataset;
            const controller = new AbortController();
            const deadline = setTimeout(() => controller.abort(), 20000);
            let response, result;
            try {
                response = await fetch('/cpanel/settings/translations', {
                    method: 'POST', redirect: 'error', signal: controller.signal,
                    body: new URLSearchParams({group, entity, locale, token, revision, mode, surface, edits: JSON.stringify(edits)})
                });
                if (response.status === 409) conflict = true;
                result = await response.json();
            } catch {
                const error = new Error(window.tr('Проверьте подключение. Сохранение не подтверждено.'));
                error.retryable = !response || response.ok || [408, 502, 503, 504].includes(response.status);
                throw error;
            } finally {
                clearTimeout(deadline);
            }
            if (!response.ok || result.status !== 'success' || (mode === 'draft' && !result.revision)) {
                const error = new Error(result.message || window.tr('Не удалось сохранить настройки.'));
                error.retryable = [408, 502, 503, 504].includes(response.status);
                throw error;
            }
            return result;
        }
        function fail(error) {
            status(error.message, true);
        }
        function schedule() {
            clearTimeout(timer);
            if (!conflict && !busy && !pending && !unconfirmed && fields.some(changed)) {
                timer = setTimeout(autosave, 1500);
            }
        }
        const delays = [2000, 5000, 15000];
        function scheduleRetry() {
            if (!form.isConnected || conflict) return;
            if (!navigator.onLine) {
                status(window.tr('Нет сети. Сохраним при подключении.'), true);
            } else if (attempt < delays.length) {
                status(window.tr('Сохранение не подтверждено. Повторяем…'), true);
                timer = setTimeout(autosave, delays[attempt++]);
            } else {
                status(window.tr('Не удалось сохранить. Повторите вручную.'), true);
            }
        }
        function reconnect() {
            if (!form.isConnected || conflict || busy || pending) return;
            if (unconfirmed || fields.some(changed)) {
                attempt = 0;
                autosave();
            }
        }
        window.addEventListener('online', reconnect);
        async function autosave() {
            clearTimeout(timer);
            if (pending) return pending;
            if (!form.isConnected || conflict) return false;
            // Retry the original snapshot first, even if the user kept typing or reverted it.
            const values = unconfirmed ?? new Map(fields.filter(changed).map(f => [f, f.value]));
            if (!values.size) return true;
            status(window.tr('Сохраняем…'));
            let saved = false;
            pending = request('draft', Object.fromEntries([...values].map(([field, value]) => [field.name, value])))
                .then(result => {
                    saved = true;
                    attempt = 0;
                    unconfirmed = null;
                    form.dataset.revision = result.revision;
                    for (const [field, value] of values) {
                        field.defaultValue = value;
                        field.setAttribute('data-draft', '');
                        row(field).dataset.state = 'draft';
                        row(field).querySelector('.translation-state').textContent = window.tr('Черновик');
                        row(field).querySelector('.translation-review')?.remove();
                    }
                    const item = list.querySelector('[aria-current=page]');
                    if (item) {
                        item.dataset.flags = [...new Set(fields.flatMap(f => [row(f).dataset.state, f.hasAttribute('data-draft') ? 'draft' : '']))].join(' ');
                        const badge = item.querySelector('small') || document.createElement('small');
                        badge.dataset.flag = item.dataset.flags.includes('stale') ? 'stale' : 'draft';
                        badge.textContent = window.tr(badge.dataset.flag === 'stale' ? 'Оригинал изменён' : 'Черновики');
                        item.querySelector('span').append(badge);
                        updateList();
                    }
                    status(fields.some(changed) ? window.tr('Сохраняем…') : window.tr('Сохранено') + ' ' +
                        new Date().toLocaleTimeString(document.documentElement.lang, {hour:'2-digit', minute:'2-digit'}));
                    return true;
                }).catch(error => {
                    if (error.retryable) {
                        unconfirmed = values;
                        scheduleRetry();
                    } else {
                        unconfirmed = null;
                        fail(error);
                    }
                    return false;
                }).finally(() => {
                    pending = null;
                    sync();
                    if (saved && form.isConnected) schedule();
                });
            sync();
            return pending;
        }
        form.addEventListener('input', event => {
            if (event.target.matches('textarea')) resize(event.target);
            if (event.target.matches('textarea, [data-review]')) {
                if (!conflict && !pending && !unconfirmed) {
                    status(fields.some(changed) ? window.tr('Не сохранено') : '');
                    schedule();
                }
            } else if (event.target === all) {
                for (const field of fields) if (!checkbox(field).disabled) checkbox(field).checked = all.checked;
            }
            sync();
        });
        async function flush() {
            if (pending && !await pending) return false;
            if (unconfirmed && !await autosave()) return false;
            return autosave();
        }
        form.flushStudio = flush;
        form.dataset.path = location.pathname + location.search;
        sync();
        async function action(mode) {
            if (busy || conflict) return;
            const selected = fields.filter(f => checkbox(f).checked);
            if (mode !== 'preview' && !selected.length) return;
            if (mode === 'discard' && !window.confirm(window.tr('Удалить черновик?'))) return;
            if (mode === 'publish' && selected.some(f => !f.value.trim()) &&
                !window.confirm(window.tr('Удалить переводы очищенных полей?'))) return;
            busy = true;
            form.inert = true;
            try {
                if (!await flush() || !form.isConnected) return;
                const edits = mode === 'preview' ? {} : Object.fromEntries(selected.map(f => [f.name, f.value]));
                const result = await request(mode, edits);
                if (mode === 'preview') {
                    showTranslationPreview(form, result.html, () => request('preview', {}, 'catalog'), fail);
                    return;
                }
                notify(result.message);
                const y = window.scrollY;
                await cpanelNavigate(form.dataset.path, false);
                window.scrollTo(0, y);
            } catch (error) {
                fail(error);
            } finally {
                form.inert = false;
                busy = false;
                sync();
            }
        }
        discard.addEventListener('click', () => action('discard'));
        preview.addEventListener('click', () => action('preview'));
        form.addEventListener('submit', event => {
            event.preventDefault();
            if (event.submitter === publish) action('publish');
            else {
                attempt = 0;
                flush();
            }
        });
    }

    function showTranslationPreview(form, html, catalog, fail) {
        const dialog = form.querySelector('dialog');
        const frame = dialog.querySelector('iframe');
        let dark = document.documentElement.dataset.appearance === 'dark';
        function render(source) {
            // Include the selected palette in the initial document, before any image or font loads.
            const css = Object.entries(window.SiteAppearance.paletteFor(dark))
                .map(([key, value]) => '--md-sys-color-' + key + ':' + value).join(';');
            const theme = dark ? 'dark' : 'light';
            frame.srcdoc = source.replace('<html ', '<html data-appearance="' + theme + '" style="color-scheme:' + theme + ';' + css + '" ');
        }
        const paint = () => {
            const root = frame.contentDocument?.documentElement;
            if (!root) return;
            root.dataset.appearance = dark ? 'dark' : 'light';
            root.style.colorScheme = root.dataset.appearance;
            for (const [key, value] of Object.entries(window.SiteAppearance.paletteFor(dark))) {
                root.style.setProperty('--md-sys-color-' + key, value);
            }
        };
        const surface = dialog.querySelector('[data-surface]');
        if (surface) {
            surface.value = 'detail';
            surface.disabled = false;
            let cards;
            const changeSurface = async () => {
                surface.disabled = true;
                try {
                    if (surface.value === 'catalog' && !cards) cards = (await catalog()).html;
                    if (dialog.open && surface.onchange === changeSurface) render(surface.value === 'catalog' ? cards : html);
                } catch (error) {
                    if (dialog.open && surface.onchange === changeSurface) {
                        dialog.close();
                        fail(error);
                    }
                } finally {
                    if (surface.onchange === changeSurface) surface.disabled = false;
                }
            };
            surface.onchange = changeSurface;
        }
        frame.onload = () => {
            paint();
            const doc = frame.contentDocument;
            doc.querySelectorAll('a, button, input, textarea, select').forEach(el => el.inert = true);
            doc.querySelectorAll('.accordion-collapse').forEach(el => {
                el.style.maxHeight = 'none';
                el.style.opacity = '1';
            });
            doc.querySelectorAll('img').forEach(el => el.loading = 'eager');
            if (surface?.value === 'catalog') {
                doc.querySelector('a[href$="/project/' + form.dataset.entity + '"]')?.scrollIntoView({block:'center'});
            }
            if (form.dataset.group === 'gallery') {
                const rail = doc.querySelector('[data-project-gallery-rail]');
                if (!rail) return;
                rail.style.flexWrap = 'wrap';
                for (const item of rail.querySelectorAll('[data-project-lightbox-name]')) {
                    const figure = doc.createElement('figure');
                    const caption = doc.createElement('figcaption');
                    caption.textContent = item.dataset.projectLightboxName;
                    caption.style.overflowWrap = 'anywhere';
                    figure.style.cssText = 'margin:0;flex:1 1 180px;min-width:0';
                    item.replaceWith(figure);
                    item.style.width = '100%';
                    figure.append(item, caption);
                }
                rail.scrollIntoView({block:'center'});
            }
        };
        dialog.onclose = () => {
            if (surface) surface.onchange = null;
            frame.onload = null;
            frame.removeAttribute('srcdoc');
        };
        dialog.querySelector('[data-close]').onclick = () => dialog.close();
        dialog.querySelector('[data-theme-toggle]').onclick = () => { dark = !dark; paint(); };
        dialog.querySelectorAll('[data-size]').forEach(button => {
            button.onclick = () => {
                frame.classList.toggle('is-mobile', button.dataset.size === 'mobile');
                dialog.querySelectorAll('[data-size]').forEach(el => el.setAttribute('aria-pressed', String(el === button)));
            };
        });
        render(html);
        dialog.showModal();
    }

    const updatePolls = new WeakSet();
    const updateCheckInterval = 5 * 60 * 1000;
    let updateRefreshTimer = null;
    const updateChecks = new WeakMap();

    async function updateRequest(panel, action, release = '', channel = '') {
        const response = await fetch('/cpanel/settings/updates', {
            method: 'POST',
            body: new URLSearchParams({ update_action: action, token: panel.dataset.token, release, channel }),
            cache: 'no-store',
            redirect: 'error'
        });
        if (response.status === 503) return { status: 'working', message: (window.tr("Применяем обновление.")) };
        return response.json();
    }

    async function finishUpdateProbe(token) {
        // The transaction is still locked against ordinary traffic until this
        // fresh request renders the updated public home page successfully.
        const response = await fetch('/index.php?engine_update_probe=1', {
            method: 'POST',
            body: new URLSearchParams({probe: token, locale: document.documentElement.lang}),
            cache: 'no-store',
            redirect: 'error'
        });
        return response.json();
    }

    async function pollUpdate(panel) {
        if (updatePolls.has(panel)) return;
        updatePolls.add(panel);
        const check = panel.querySelector('[data-update-check]');
        const apply = panel.querySelector('[data-update-apply]');
        const output = panel.querySelector('[data-update-status]');
        panel.dataset.queued = 'true';
        check.disabled = true;
        apply.hidden = true;
        apply.dataset.release = '';
        for (let attempt = 0; attempt < 100 && panel.isConnected; ++attempt) {
            await new Promise(resolve => setTimeout(resolve, 2500));
            if (!panel.isConnected) break;
            try {
                const data = await updateRequest(panel, 'status');
                output.textContent = data.message || '';
                if (data.status !== 'working') {
                    if (data.version) panel.querySelector('[data-update-version]').textContent = data.version;
                    check.disabled = false;
                    panel.dataset.queued = 'false';
                    updatePolls.delete(panel);
                    return;
                }
            } catch {
                output.textContent = (window.tr("Ожидаем ответа сайта."));
            }
        }
        if (panel.isConnected) {
            output.textContent = (window.tr("Обновление ещё не завершилось. Статус можно проверить повторно."));
            check.disabled = false;
            panel.dataset.queued = 'false';
        }
        updatePolls.delete(panel);
    }

    function initializeUpdates() {
        if (updateRefreshTimer !== null) {
            clearInterval(updateRefreshTimer);
            updateRefreshTimer = null;
        }
        const panel = document.querySelector('[data-cpanel-update]');
        if (!panel) return;
        updateRefreshTimer = setInterval(() => refreshUpdates(), updateCheckInterval);
        if (panel.dataset.queued === 'true') {
            pollUpdate(panel);
            return;
        }
        const check = panel.querySelector('[data-update-check]');
        if (!check.disabled) check.click();
    }

    function refreshUpdates() {
        const panel = document.querySelector('[data-cpanel-update]');
        if (document.hidden || !panel || panel.dataset.queued === 'true' || updatePolls.has(panel)) return;
        const check = panel.querySelector('[data-update-check]');
        if (!check.disabled && Date.now() - (updateChecks.get(panel) || 0) >= updateCheckInterval) check.click();
    }

    document.addEventListener('visibilitychange', refreshUpdates);

    document.addEventListener('click', async event => {
        const button = event.target.closest('[data-update-check], [data-update-apply]');
        const panel = button?.closest('[data-cpanel-update]');
        if (!panel) return;
        const check = panel.querySelector('[data-update-check]');
        const apply = panel.querySelector('[data-update-apply]');
        const output = panel.querySelector('[data-update-status]');
        const installing = button === apply;
        if (check.disabled || (installing && (apply.hidden || apply.disabled))) return;
        if (!installing) updateChecks.set(panel, Date.now());
        const channel = document.querySelector('[data-update-channel]');
        if (channel) channel.disabled = true;
        check.disabled = apply.disabled = true;
        output.textContent = installing ? (window.tr("Запускаем обновление…")) : (window.tr("Проверяем обновления…"));
        try {
            let data = await updateRequest(panel, installing ? 'apply' : 'check', apply.dataset.release);
            if (data.status === 'probe' && typeof data.probe === 'string') {
                output.textContent = (window.tr("Применяем обновление."));
                try {
                    data = await finishUpdateProbe(data.probe);
                } catch {
                    data = {status: 'working', message: window.tr("Ожидаем ответа сайта.")};
                }
            }
            output.textContent = data.message || '';
            if (data.version) panel.querySelector('[data-update-version]').textContent = data.version;
            apply.hidden = data.status !== 'available';
            apply.dataset.release = data.id || '';
            if (data.status === 'working') {
                panel.dataset.queued = 'true';
                pollUpdate(panel);
                return;
            }
        } catch {
            apply.hidden = true;
            apply.dataset.release = '';
            if (installing) {
                // The server may have applied files even though its response was lost.
                output.textContent = window.tr("Ожидаем ответа сайта.");
                pollUpdate(panel);
                return;
            }
            output.textContent = (window.tr("Не удалось связаться с сервером. Повторите попытку."));
        } finally {
            if (channel) channel.disabled = false;
            if (!updatePolls.has(panel)) check.disabled = false;
            apply.disabled = false;
            if (!installing && panel.isConnected) updateChecks.set(panel, Date.now());
        }
    });

    function cpanelActionId(trigger) {
        return parseInt(trigger.dataset.cpanelId || '0', 10) || 0;
    }

    document.addEventListener('click', event => {
        if (!(event.target instanceof Element)) return;

        const trigger = event.target.closest('[data-cpanel-action]');
        if (!trigger || !trigger.closest('.cpanel-shell, .cpanel-modal')) return;

        const action = trigger.dataset.cpanelAction;
        const id = cpanelActionId(trigger);
        event.preventDefault();

        if (action === 'close-modal') {
            window.cpanelCloseModal(trigger.dataset.cpanelModal);
        } else if (action === 'edit-post') {
            window.cpanelEditPost(id, trigger);
        } else if (action === 'delete-post') {
            window.cpanelDeletePost(id);
        } else if (action === 'edit-project') {
            window.cpanelEditProject(id, trigger);
        } else if (action === 'delete-project') {
            window.cpanelDeleteProject(id);
        } else if (action === 'delete-message') {
            window.cpanelDeleteMessage(id);
        } else if (action === 'change-role') {
            const groupId = parseInt(trigger.dataset.cpanelGroupId || '0', 10) || 0;
            window.cpanelChangeRole(id, groupId);
        } else if (action === 'toggle-ban') {
            window.cpanelToggleBan(id);
        } else if (action === 'moderate-comment') {
            const postId = parseInt(trigger.dataset.cpanelPostId || '0', 10) || 0;
            window.cpanelModerateComment(id, postId, trigger.dataset.cpanelModerationAction);
        }
    });

    document.addEventListener('click', event => {
        if (!(event.target instanceof Element)) return;

        const addTrigger = event.target.closest('[data-cpanel-repeat-add]');
        if (addTrigger && addTrigger.closest('.cpanel-shell')) {
            event.preventDefault();
            addCpanelRepeatRow(addTrigger.dataset.cpanelRepeatAdd, addTrigger);
            return;
        }

        const removeTrigger = event.target.closest('[data-cpanel-repeat-remove]');
        if (removeTrigger && removeTrigger.closest('.cpanel-shell')) {
            event.preventDefault();
            const row = removeTrigger.closest('[data-cpanel-repeat-row]');
            if (row) row.remove();
        }
    });

    document.addEventListener('submit', event => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;

        if (form.dataset.cpanelForm === 'post') {
            window.cpanelSavePost(event);
        } else if (form.dataset.cpanelForm === 'project') {
            window.cpanelSaveProject(event);
        } else if (form.dataset.cpanelForm === 'settings') {
            window.cpanelSaveSettings(event);
        }
    });

    setupCpanelMediaUploads();
    setupCpanelRepeaters();
    setupCpanelChipEditors();
    setupCpanelSocialCards();

    document.querySelectorAll('.cpanel-modal').forEach(modal => {
        setModalOpen(modal, modal.classList.contains('visible'));

        modal.addEventListener('click', event => {
            if (event.target === modal) {
                setModalOpen(modal, false);
            }
        });
    });

    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            document.querySelectorAll('.cpanel-modal.visible').forEach(modal => {
                setModalOpen(modal, false);
            });
        }
    });

    document.addEventListener('click', async event => {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }

        const link = event.target.closest('a[href]');
        if (!link) return;

        const url = new URL(link.getAttribute('href'), window.location.origin);
        if (url.origin !== window.location.origin || !url.pathname.startsWith('/cpanel')) {
            return;
        }

        event.preventDefault();
        if (await canNavigateStudio()) {
            cpanelNavigate(url.pathname + url.search).then(() => {
                if (url.hash === '#materials') document.getElementById('materials')?.scrollIntoView();
            });
        }
    });

    window.addEventListener('popstate', async () => {
        if (window.location.pathname.startsWith('/cpanel')) {
            if (!await canNavigateStudio()) {
                history.pushState(null, '', translationDirty().dataset.path);
                return;
            }
            cpanelNavigate(window.location.pathname + window.location.search, false);
        }
    });

    setActiveSection(sectionFromPath(window.location.pathname), settingsTabFromUrl(window.location.href));
    initializeUpdates();
    initializeStudio();
})();

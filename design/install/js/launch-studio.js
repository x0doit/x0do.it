/* Author: github x0doit */

(function () {
    const form = document.getElementById('launch-form');
    const toast = document.getElementById('launch-toast');
    if (!form || form.hidden) {
        return;
    }
    let languageDirty = false;
    form.addEventListener('input', () => { languageDirty = true; });
    form.addEventListener('change', () => { languageDirty = true; });
    document.addEventListener('site:language-change', event => {
        if (languageDirty && !window.confirm(window.tr('При смене языка несохранённые изменения будут потеряны. Продолжить?'))) {
            event.preventDefault();
        }
    });

    const panels = Array.from(document.querySelectorAll('[data-launch-panel]'));
    const steps = Array.from(document.querySelectorAll('[data-launch-go]'));
    const progress = document.querySelector('[data-launch-progress]');
    const prevBtn = document.querySelector('[data-launch-prev]');
    const nextBtn = document.querySelector('[data-launch-next]');
    const submitBtn = document.querySelector('[data-launch-submit]');
    const actions = document.querySelector('.launch-actions');
    const status = document.querySelector('[data-launch-status]');
    const checkBtn = form.querySelector('[data-launch-check]');
    const connection = form.querySelector('[data-launch-connection]');
    const dbFields = ['db_host', 'db_name', 'db_user', 'db_pass', 'db_prefix'].map((name) => form.elements.namedItem(name));
    const previews = new Map();
    let errorId = 0;
    let checking = false;
    let dbRevision = 0;
    let verifiedRevision = -1;
    let currentStep = 0;
    let mode = 'guided';
    let busy = false;
    const rowTypes = {
        service: ['[data-launch-services]', '[data-launch-service-row]'],
        project: ['[data-launch-projects]', '[data-launch-project-row]'],
        post: ['[data-launch-posts]', '[data-launch-post-row]']
    };

    if (actions && actions.parentElement !== document.body) {
        document.body.appendChild(actions);
    }

    function hideStatus() {
        if (status) {
            status.hidden = true;
            status.textContent = '';
            status.className = 'launch-action-status';
        }
        if (toast) {
            toast.hidden = true;
        }
    }

    function showToast(message, type) {
        if (status) {
            status.textContent = message;
            status.className = 'launch-action-status' + (type ? ' is-' + type : '');
            status.hidden = false;
            return;
        }
        if (!toast) {
            return;
        }
        toast.textContent = message;
        toast.className = 'launch-toast' + (type ? ' is-' + type : '');
        toast.hidden = false;
        window.clearTimeout(showToast.timer);
        showToast.timer = window.setTimeout(() => {
            toast.hidden = true;
        }, 5200);
    }

    function activeRoute() {
        return mode === 'minimal' ? [0, 1, panels.length - 1] : panels.map((_, index) => index);
    }

    function stepAfter(step, direction) {
        const route = activeRoute();
        const index = route.indexOf(step) + direction;
        return route[Math.max(0, Math.min(route.length - 1, index))];
    }

    function setStep(step, shouldScroll) {
        const route = activeRoute();
        currentStep = route.includes(step) ? step : route[0];
        const number = route.indexOf(currentStep) + 1;
        panels.forEach((panel, index) => {
            panel.classList.toggle('is-active', index === currentStep);
            panel.setAttribute('aria-hidden', index === currentStep ? 'false' : 'true');
        });
        steps.forEach((button, index) => {
            const position = route.indexOf(index);
            const label = button.querySelector('strong')?.textContent.trim();
            button.hidden = position < 0;
            if (position >= 0) {
                button.querySelector('span').textContent = String(position + 1).padStart(2, '0');
                button.setAttribute('aria-label', (window.tr("Шаг") + " ") + (position + 1) + ': ' + label);
            }
            button.classList.toggle('is-active', index === currentStep);
            if (index === currentStep) {
                button.setAttribute('aria-current', 'step');
            } else {
                button.removeAttribute('aria-current');
            }
        });
        if (progress) {
            progress.style.width = (number / route.length * 100) + '%';
            progress.parentElement.setAttribute('aria-valuemax', String(route.length));
            progress.parentElement.setAttribute('aria-valuenow', String(number));
        }
        if (prevBtn) {
            prevBtn.disabled = currentStep === 0;
        }
        if (nextBtn) {
            nextBtn.hidden = currentStep === panels.length - 1;
        }
        if (submitBtn) {
            submitBtn.hidden = !isFinalStep();
        }
        if (isFinalStep()) {
            form.querySelectorAll('[data-launch-review]').forEach((item) => {
                item.textContent = form.elements.namedItem(item.dataset.launchReview)?.value.trim() || '—';
            });
        }
        hideStatus();
        if (shouldScroll) {
            window.scrollTo({ top: 0, behavior: 'auto' });
        }
    }

    function fieldError(field, message) {
        const label = field.closest('label');
        if (!label) return;
        let hint = label.querySelector('.launch-field-error');
        if (!message) {
            field.removeAttribute('aria-invalid');
            if (hint) {
                const ids = (field.getAttribute('aria-describedby') || '').split(/\s+/).filter((id) => id && id !== hint.id);
                if (ids.length) field.setAttribute('aria-describedby', ids.join(' '));
                else field.removeAttribute('aria-describedby');
                hint.remove();
            }
            return;
        }
        if (!hint) {
            hint = document.createElement('small');
            hint.className = 'launch-field-error';
            hint.id = 'launch-error-' + ++errorId;
            label.append(hint);
            field.setAttribute('aria-describedby', [field.getAttribute('aria-describedby'), hint.id].filter(Boolean).join(' '));
        }
        hint.textContent = message;
        field.setAttribute('aria-invalid', 'true');
    }

    function revealField(field) {
        const index = panels.indexOf(field.closest('[data-launch-panel]'));
        if (!activeRoute().includes(index)) {
            mode = 'guided';
            document.querySelectorAll('[data-launch-mode]').forEach((button) => {
                const selected = button.dataset.launchMode === mode;
                button.classList.toggle('is-selected', selected);
                button.setAttribute('aria-pressed', String(selected));
            });
        }
        if (index !== currentStep) setStep(index, true);
        for (let node = field.parentElement; node && node !== form; node = node.parentElement) {
            if (node.matches('details')) node.open = true;
        }
        field.focus();
    }

    function fieldsValid(fields) {
        let first = null;
        for (const field of fields) {
            if (!field.validity.valid) {
                fieldError(field, field.validationMessage);
            }
            if (field.getAttribute('aria-invalid') === 'true') first ??= field;
        }
        if (first) revealField(first);
        return !first;
    }

    function displayErrors(errors) {
        const fields = Object.entries(errors || {}).map(([name, message]) => {
            const field = form.elements.namedItem(name) || form.elements.namedItem(name + '[]');
            if (field) fieldError(field, message);
            return field;
        }).filter(Boolean);
        if (fields[0]) revealField(fields[0]);
        return fields.length > 0;
    }

    async function verifyDatabase(force = false) {
        if (checking) return false;
        // A retry may succeed after a server-side change without any form edits.
        if (force || verifiedRevision !== dbRevision) dbFields.forEach((field) => fieldError(field, ''));
        if (!fieldsValid(dbFields)) return false;
        if (!force && verifiedRevision === dbRevision) return true;
        verifiedRevision = -1;
        const revision = dbRevision;
        const body = new URLSearchParams({ launch_action: 'check_connection', launch_token: form.elements.launch_token.value });
        dbFields.forEach((field) => body.set(field.name, field.value));
        checking = checkBtn.disabled = true;
        connection.textContent = (window.tr("Проверяем подключение…"));
        try {
            const response = await fetch(form.action, { method: 'POST', body });
            const data = await response.json();
            if (revision !== dbRevision) return false;
            if (!response.ok || data.status !== 'success') {
                connection.textContent = displayErrors(data.errors) ? '' : (data.message || (window.tr("Не удалось проверить подключение.")));
                return false;
            }
            verifiedRevision = revision;
            connection.textContent = data.message;
            return true;
        } catch {
            if (revision === dbRevision) connection.textContent = (window.tr("Не удалось проверить подключение. Повторите попытку."));
            return false;
        } finally {
            checking = checkBtn.disabled = false;
        }
    }

    function panelValid(index) {
        return fieldsValid(panels[index].querySelectorAll('input, textarea, select'));
    }

    checkBtn.addEventListener('click', () => verifyDatabase(true));
    form.addEventListener('input', (event) => {
        if (!event.target.matches('input, textarea, select')) return;
        fieldError(event.target, '');
        if (dbFields.includes(event.target)) {
            ++dbRevision;
            connection.textContent = '';
        }
    });

    async function advance(target) {
        if (busy || checking || !activeRoute().includes(target)) return false;
        let from = currentStep;
        if (target > from) {
            for (const step of activeRoute().filter((index) => index >= from && index < target)) {
                if (step === 1 && verifiedRevision !== dbRevision) {
                    if (currentStep !== step) setStep(step, true);
                    from = step;
                    if (!(await verifyDatabase())) return false;
                }
                if (currentStep !== from || !panelValid(step)) return false;
            }
        }
        setStep(target, true);
        return true;
    }

    function isFinalStep() {
        return currentStep === panels.length - 1;
    }

    steps.forEach((button) => {
        button.addEventListener('click', () => advance(Number(button.dataset.launchGo || 0)));
    });

    document.querySelectorAll('[data-launch-mode]').forEach((button) => {
        button.addEventListener('click', () => {
            mode = button.dataset.launchMode || 'guided';
            document.querySelectorAll('[data-launch-mode]').forEach((item) => {
                item.classList.toggle('is-selected', item === button);
                item.setAttribute('aria-pressed', String(item === button));
            });
            setStep(0, false);
        });
    });

    prevBtn && prevBtn.addEventListener('click', () => {
        setStep(stepAfter(currentStep, -1), true);
    });

    nextBtn && nextBtn.addEventListener('click', () => advance(stepAfter(currentStep, 1)));

    form.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter' || isFinalStep()) {
            return;
        }
        const target = event.target;
        if (!(target instanceof HTMLElement)) {
            return;
        }
        if (target.closest('textarea, button, [contenteditable="true"]')) {
            return;
        }
        if (target.matches('input, select')) {
            event.preventDefault();
        }
    });

    function releasePreview(input) {
        const previous = previews.get(input);
        if (!previous) return;
        previous.list.remove();
        previous.urls.forEach((url) => URL.revokeObjectURL(url));
        previews.delete(input);
    }

    function prepareUploads(root) {
        root.querySelectorAll('[data-launch-file]').forEach((label) => {
            const wrapper = document.createElement('div');
            wrapper.className = 'launch-upload';
            label.before(wrapper);
            wrapper.append(label);
            const target = label.querySelector('[data-launch-file-name]');
            if (target) target.dataset.emptyLabel = target.textContent;
        });
    }

    function updateFileLabel(input) {
        const label = input.closest('[data-launch-file]');
        if (!label) {
            return;
        }
        const target = label.querySelector('[data-launch-file-name]');
        const files = Array.from(input.files || []);
        const count = files.length;
        releasePreview(input);
        fieldError(input, '');
        const max = input.multiple ? 20 : 1;
        const message = count > max ? (window.tr("Максимум изображений:") + " ") + max + '.' :
            files.some((file) => file.size > 10 * 1024 * 1024) ? (window.tr("Размер одного изображения не должен превышать 10 МБ.")) :
            files.some((file) => file.type && !input.accept.split(',').includes(file.type) &&
                !(file.type === 'image/vnd.microsoft.icon' && input.accept.includes('image/x-icon'))) ? (window.tr("Выберите изображение в поддерживаемом формате.")) : '';
        input.setCustomValidity(message);
        if (message) fieldError(input, message);
        label.classList.toggle('is-filled', count > 0);
        if (!target) {
            return;
        }
        if (count === 0) {
            target.textContent = target.dataset.emptyLabel || (window.tr("Файл не выбран"));
        } else if (input.multiple) {
            target.textContent = count + (" " + window.tr("изображ."));
        } else {
            target.textContent = input.files[0].name;
        }

        if (!count) return;
        const list = document.createElement('div');
        list.className = 'launch-file-previews';
        const urls = [];
        if (!message) files.forEach((file) => {
            const image = document.createElement('img');
            image.alt = file.name;
            image.src = URL.createObjectURL(file);
            urls.push(image.src);
            image.addEventListener('error', () => {
                if (previews.get(input)?.list !== list) return;
                image.remove();
                const warning = (window.tr("Не удалось открыть изображение. Выберите другой файл."));
                input.setCustomValidity(warning);
                fieldError(input, warning);
            });
            list.append(image);
        });
        const clear = document.createElement('button');
        clear.type = 'button';
        clear.className = 'launch-file-clear';
        clear.setAttribute('aria-label', input.multiple ? (window.tr("Убрать выбранные изображения")) : (window.tr("Убрать выбранное изображение")));
        clear.title = clear.getAttribute('aria-label');
        clear.innerHTML = '<i class="fas fa-xmark" aria-hidden="true"></i>';
        clear.addEventListener('click', () => {
            input.value = '';
            updateFileLabel(input);
            input.focus();
        });
        list.append(clear);
        label.after(list);
        previews.set(input, { list, urls });
    }

    document.addEventListener('change', (event) => {
        if (event.target.matches('input[type="file"]')) {
            updateFileLabel(event.target);
        }
    });

    function reindexRow(row, type, index) {
        row.querySelectorAll('input, textarea').forEach((field) => {
            if (!field.name) {
                return;
            }
            if (type === 'service') {
                field.name = field.name.replace(/services\[\d+\]/, 'services[' + index + ']');
            }
            if (type === 'project') {
                field.name = field.name
                    .replace(/projects\[\d+\]/, 'projects[' + index + ']')
                    .replace(/project_image_\d+/, 'project_image_' + index)
                    .replace(/project_gallery_\d+/, 'project_gallery_' + index);
            }
            if (type === 'post') {
                field.name = field.name
                    .replace(/posts\[\d+\]/, 'posts[' + index + ']')
                    .replace(/post_image_\d+/, 'post_image_' + index);
            }
        });

        const number = row.querySelector('.launch-row-index');
        if (number && type === 'service') {
            number.textContent = String(index + 1).padStart(2, '0');
        }
    }

    function addRow(type) {
        const config = rowTypes[type];
        if (!config) {
            return;
        }
        const list = document.querySelector(config[0]);
        const source = document.querySelector('[data-launch-row-template="' + type + '"]')?.content.firstElementChild;
        if (!list || !source) {
            return;
        }
        const row = source.cloneNode(true);
        const index = list.querySelectorAll(config[1]).length;
        reindexRow(row, type, index);
        prepareUploads(row);
        list.appendChild(row);
        row.querySelector('input')?.focus();
    }

    document.addEventListener('click', (event) => {
        const add = event.target.closest('[data-launch-add]');
        if (add) {
            addRow(add.dataset.launchAdd);
            return;
        }

        const remove = event.target.closest('[data-launch-remove-row]');
        if (!remove) {
            return;
        }
        const row = remove.closest('.launch-list-row');
        const list = row && row.parentElement;
        if (!row || !list) {
            return;
        }
        row.querySelectorAll('input[type="file"]').forEach(releasePreview);
        row.remove();
        for (const [type, [selector, rowSelector]] of Object.entries(rowTypes)) {
            if (list.matches(selector)) {
                list.querySelectorAll(rowSelector).forEach((item, index) => reindexRow(item, type, index));
                break;
            }
        }
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!isFinalStep() || busy || checking) {
            return;
        }
        for (let step = 0; step < currentStep; step = stepAfter(step, 1)) {
            if (!panelValid(step)) {
                return;
            }
        }

        const body = new FormData(form);
        if (mode === 'minimal') {
            for (const key of Array.from(body.keys())) {
                if (/^(projects\[|posts\[|project_image_|project_gallery_|post_image_)/.test(key)) {
                    body.delete(key);
                }
            }
        }
        const buttons = Array.from(document.querySelectorAll('button:not(:disabled)'));
        busy = true;
        buttons.forEach((button) => { button.disabled = true; });
        showToast((window.tr("Создаём сайт…")), '');

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body
            });
            if (!(response.headers.get('Content-Type') || '').includes('application/json')) {
                throw new Error(response.status === 413 ? (window.tr("Файлы превышают лимит сервера.")) : (window.tr("Сервер не смог завершить установку. Проверьте журнал PHP.")));
            }
            const data = await response.json();
            if (!response.ok || data.status !== 'success') {
                if (displayErrors(data.errors)) {
                    if (Object.keys(data.errors).some((name) => dbFields.some((field) => field.name === name))) {
                        verifiedRevision = -1;
                        connection.textContent = '';
                    }
                    busy = false;
                    buttons.forEach((button) => { button.disabled = button === prevBtn && currentStep === 0; });
                    return;
                }
                throw new Error(data.message || (window.tr("Не удалось завершить запуск.")));
            }
            showToast(data.message || (window.tr("Готово.")), 'success');
            window.setTimeout(() => {
                window.location.href = data.redirect || '/cpanel';
            }, 900);
        } catch (error) {
            showToast(error.message || (window.tr("Ошибка запуска.")), 'error');
            busy = false;
            buttons.forEach((button) => { button.disabled = button === prevBtn && currentStep === 0; });
        }
    });

    prepareUploads(form);
    setStep(0, false);
})();

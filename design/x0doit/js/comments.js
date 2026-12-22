(function () {
    'use strict';

    var COMMENT_VISIBLE_REPLY_LIMIT = 3;

    function localizeRealtimeComment(comment) {
        const locale = window.x0doitLocale || 'en';
        const formatter = new Intl.RelativeTimeFormat(locale, {numeric: 'auto'});
        const format = (timestamp) => {
            const seconds = Math.max(0, Math.floor(Date.now()/1000) - Number(timestamp));
            if (seconds < 60) return window.tr('только что');
            if (seconds < 3600) return formatter.format(-Math.round(seconds/60), 'minute');
            if (seconds < 86400) return formatter.format(-Math.round(seconds/3600), 'hour');
            return new Intl.DateTimeFormat(locale, {dateStyle:'short', timeStyle:'short'}).format(new Date(timestamp*1000));
        };
        return {
            ...comment,
            date: comment.timestamp ? format(comment.timestamp) : comment.date,
            edited_label: comment.edited_at ? window.trHTML('изменено') + ' ' + format(comment.edited_at) : '',
            text: comment.deleted ? window.trHTML('Комментарий удален') : comment.text,
            reply_to: comment.reply_to && {
                ...comment.reply_to,
                text: comment.reply_to.deleted ? window.trHTML('Комментарий удален') : comment.reply_to.text
            }
        };
    }

    function getCurrentPostId() {
        const container = document.getElementById('post-comments-container');
        return parseInt(container ? container.dataset.postId : '0', 10) || 0;
    }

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

    function initRealtimeComments() {
        const postId = getCurrentPostId();
        const stateBadge = document.getElementById('comments-realtime-state');
        const stateLabel = document.getElementById('comments-realtime-label');

        if (window.zePortfolioCommentsSocket) {
            try {
                if (window.zePortfolioCommentsPostId) {
                    window.zePortfolioCommentsSocket.emit('post:leave', { post_id: window.zePortfolioCommentsPostId });
                }
                window.zePortfolioCommentsSocket.disconnect();
            } catch (e) {}
            window.zePortfolioCommentsSocket = null;
        }
        window.zePortfolioCommentsPostId = postId;

        function setRealtimeState(state) {
            if (!stateBadge || !stateLabel) return;
            stateBadge.classList.remove('connecting', 'connected', 'offline');
            stateBadge.classList.add(state);
            stateLabel.textContent = state === 'connected' ? 'Live' : (state === 'connecting' ? 'Sync' : 'Offline');
        }

        function loadSocketClient() {
            if (window.io) {
                return Promise.resolve();
            }
            if (window.__zePortfolioSocketClientPromise) {
                return window.__zePortfolioSocketClientPromise;
            }

            window.__zePortfolioSocketClientPromise = new Promise((resolve, reject) => {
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
                    const existing = document.querySelector('script[data-socketio-client="zeportfolio"][data-realtime-url="' + url + '"]');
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
                                        window.__zePortfolioSocketClientPromise = null;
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
                                    window.__zePortfolioSocketClientPromise = null;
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
                    script.dataset.socketioClient = 'zeportfolio';
                    script.dataset.realtimeUrl = url;
                    script.onload = () => {
                        finishLoad(url, script, resolve, (error) => {
                            index += 1;
                            if (index < urls.length) {
                                loadNext();
                                return;
                            }
                            window.__zePortfolioSocketClientPromise = null;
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
                        window.__zePortfolioSocketClientPromise = null;
                        reject(error);
                    };
                    document.head.appendChild(script);
                };

                if (!urls.length) {
                    window.__zePortfolioSocketClientPromise = null;
                    reject(new Error('Realtime URL is not configured'));
                    return;
                }

                loadNext();
            });

            return window.__zePortfolioSocketClientPromise;
        }

        function connectRealtime() {
            if (!postId || typeof window.io !== 'function') {
                setRealtimeState('offline');
                return;
            }

            const realtimeUrl = getZePortfolioRealtimeUrl();
            const socket = window.io(realtimeUrl, {
                withCredentials: true,
                transports: ['websocket', 'polling'],
                reconnection: true,
                reconnectionAttempts: Infinity,
                timeout: 3500
            });

            window.zePortfolioCommentsSocket = socket;
            let joinedRoom = false;

            function joinPostRoom() {
                if (joinedRoom || !socket.connected) return;
                setRealtimeState('connecting');
                socket.emit('post:join', { post_id: postId }, (ack) => {
                    if (ack && ack.status === 'success') {
                        joinedRoom = true;
                        setRealtimeState('connected');
                    } else {
                        setRealtimeState('offline');
                    }
                });
            }

            socket.on('connect', () => {
                joinedRoom = false;
                joinPostRoom();
            });
            setTimeout(joinPostRoom, 0);
            setTimeout(joinPostRoom, 300);
            setTimeout(joinPostRoom, 1000);

            socket.on('disconnect', () => {
                joinedRoom = false;
                setRealtimeState('offline');
            });
            socket.on('connect_error', () => setRealtimeState('offline'));
            socket.on('comment:new', (comment) => appendComment(localizeRealtimeComment(comment), true));
            socket.on('comment:update', (comment) => updateCommentDom(localizeRealtimeComment(comment)));
        }

        setRealtimeState('connecting');
        loadSocketClient()
            .then(connectRealtime)
            .catch(() => setRealtimeState('offline'));
    }

    function appendComment(comment, isRealtime) {
        if (!comment || !comment.id) return;

        const container = document.getElementById('post-comments-container');
        if (!container || container.querySelector('[data-comment-id="' + comment.id + '"]')) {
            return;
        }

        const noCommentsMsg = container.querySelector('.no-comments-msg');
        if (noCommentsMsg) {
            noCommentsMsg.remove();
        }

        const thread = createCommentThread(comment, isRealtime);
        placeCommentThread(comment, thread);
        initCommentTextCollapse(thread);

    }

    window.zePortfolioReplyPreviewState = window.zePortfolioReplyPreviewState || {
        active: null,
        closeTimer: null
    };

    function openReplyPreview(context) {
        if (!context) return;
        const state = window.zePortfolioReplyPreviewState;
        if (state.closeTimer) {
            clearTimeout(state.closeTimer);
            state.closeTimer = null;
        }
        if (state.active && state.active !== context) {
            state.active.classList.remove('is-preview-open');
        }
        context.classList.add('is-preview-open');
        state.active = context;
    }

    function scheduleCloseReplyPreview(context) {
        if (!context) return;
        const state = window.zePortfolioReplyPreviewState;
        if (state.closeTimer) {
            clearTimeout(state.closeTimer);
        }
        state.closeTimer = setTimeout(() => {
            if (context.matches(':hover') || context.contains(document.activeElement)) {
                return;
            }
            context.classList.remove('is-preview-open');
            if (state.active === context) {
                state.active = null;
            }
        }, 750);
    }

    if (!window.zePortfolioReplyPreviewHandlersBound) {
        window.zePortfolioReplyPreviewHandlersBound = true;

        document.addEventListener('mouseover', (event) => {
            const context = event.target.closest('.comment-reply-context');
            if (context) {
                openReplyPreview(context);
            }
        });

        document.addEventListener('mouseout', (event) => {
            const context = event.target.closest('.comment-reply-context');
            if (!context || context.contains(event.relatedTarget)) return;
            scheduleCloseReplyPreview(context);
        });

        document.addEventListener('focusin', (event) => {
            const context = event.target.closest('.comment-reply-context');
            if (context) {
                openReplyPreview(context);
            }
        });

        document.addEventListener('focusout', (event) => {
            const context = event.target.closest('.comment-reply-context');
            if (!context || context.contains(event.relatedTarget)) return;
            scheduleCloseReplyPreview(context);
        });
    }

    function publishRealtimeComment(postId, commentId) {
        const socket = window.zePortfolioCommentsSocket;
        if (!socket || !socket.connected || !commentId) return;

        socket.emit('comment:published', {
            post_id: parseInt(postId, 10),
            comment_id: parseInt(commentId, 10)
        });
    }

    function publishRealtimeCommentChange(postId, commentId) {
        const socket = window.zePortfolioCommentsSocket;
        if (!socket || !socket.connected || !commentId) return;

        socket.emit('comment:changed', {
            post_id: parseInt(postId, 10),
            comment_id: parseInt(commentId, 10)
        });
    }

    window.zePortfolioCommentsSyncInFlight = false;

    function collectVisibleCommentIds() {
        const container = document.getElementById('post-comments-container');
        if (!container) return [];

        const seen = new Set();
        return Array.from(container.querySelectorAll('.comment-item[data-comment-id]'))
            .map((item) => parseInt(item.dataset.commentId || '0', 10))
            .filter((id) => {
                if (!Number.isInteger(id) || id <= 0 || seen.has(id)) return false;
                seen.add(id);
                return true;
            });
    }

    function syncVisibleComments() {
        if (window.zePortfolioCommentsSyncInFlight || document.hidden) return;

        const container = document.getElementById('post-comments-container');
        const postId = parseInt(container?.dataset.postId || '0', 10);
        const ids = collectVisibleCommentIds();
        if (!postId) return;

        window.zePortfolioCommentsSyncInFlight = true;
        const formData = new FormData();
        formData.append('post_id', postId);
        formData.append('comment_ids', ids.join(','));
        formData.append('latest_comment_id', ids.reduce((max, id) => Math.max(max, id), 0));

        fetch('/index.php?app=comments&act=sync', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(data => {
            if (!data || data.status !== 'success' || !Array.isArray(data.comments)) return;
            data.comments.forEach((comment) => {
                if (document.querySelector('.comment-item[data-comment-id="' + comment.id + '"]')) {
                    if (shouldApplySyncedComment(comment)) {
                        updateCommentDom(comment);
                    }
                } else {
                    appendComment(comment, true);
                }
            });
        })
        .catch(() => {})
        .finally(() => {
            window.zePortfolioCommentsSyncInFlight = false;
        });
    }

    function shouldApplySyncedComment(comment) {
        if (!comment || !comment.id) return false;

        const item = document.querySelector('.comment-item[data-comment-id="' + comment.id + '"]');
        if (!item) return false;

        const isDeleted = item.classList.contains('is-deleted');
        if (isDeleted !== !!comment.deleted) return true;

        const textNode = item.querySelector('[data-comment-text]');
        if (textNode && textNode.innerHTML !== normalizeCommentHtml(comment.text)) return true;

        const meta = item.querySelector('.comment-meta-line');
        const nextMeta = comment.edited_label ? '<span class="comment-edited">' + comment.edited_label + '</span>' : '';
        return !!meta && meta.innerHTML !== nextMeta;
    }

    function normalizeCommentHtml(html) {
        const template = document.createElement('template');
        template.innerHTML = html || '';
        return template.innerHTML;
    }

    function startCommentSync() {
        if (window.zePortfolioCommentsSyncTimer) {
            clearInterval(window.zePortfolioCommentsSyncTimer);
        }
        window.zePortfolioCommentsSyncTimer = setInterval(syncVisibleComments, 2200);
        setTimeout(syncVisibleComments, 600);
    }

    startCommentSync();

    // AJAX отправка комментария
    function buildCommentActions(comment) {
        if (comment.deleted) return '';

        const parts = [];
        const canReply = !!document.getElementById('comment-add-form');
        if (canReply) {
            parts.push('<button type="button" class="comment-action-btn" data-comment-action="reply" data-comment-id="' + comment.id + ("\"><i class=\"fas fa-reply\"></i><span>" + window.trHTML("Ответить") + "</span></button>"));
        }
        if (comment.can_edit) {
            parts.push('<button type="button" class="comment-action-btn" data-comment-action="edit" data-comment-id="' + comment.id + ("\"><i class=\"fas fa-pen\"></i><span>" + window.trHTML("Изменить") + "</span></button>"));
        }
        if (comment.can_delete) {
            parts.push('<button type="button" class="comment-action-btn danger" data-comment-action="delete" data-comment-id="' + comment.id + ("\"><i class=\"fas fa-trash-alt\"></i><span>" + window.trHTML("Удалить") + "</span></button>"));
        }
        return parts.join('');
    }

    function buildReplyForm(commentId) {
        if (!document.getElementById('comment-add-form')) return '';

        return `
            <form class="comment-reply-form" data-reply-form-for="${commentId}" hidden>
                <textarea name="text" placeholder="${window.trHTML("Ответить на комментарий...")}" required></textarea>
                <div class="comment-reply-actions">
                    <button type="button" class="comment-reply-cancel" data-comment-action="close-reply" data-comment-id="${commentId}">${window.trHTML("Отмена")}</button>
                    <button type="submit" class="comment-reply-submit"><span>${window.trHTML("Ответить")}</span><i class="fas fa-paper-plane"></i></button>
                </div>
            </form>`;
    }

    function createCommentThread(comment, isRealtime) {
        const thread = document.createElement('div');
        thread.className = 'comment-thread' + (comment.parent_id > 0 ? ' is-reply' : '') + ' is-new';
        thread.dataset.commentThread = comment.id;
        thread.dataset.parentId = comment.parent_id || 0;

        const item = document.createElement('div');
        item.className = 'comment-item' + (comment.deleted ? ' is-deleted' : '');
        item.dataset.commentId = comment.id;
        item.dataset.parentId = comment.parent_id || 0;

        const avatarLink = document.createElement('a');
        avatarLink.className = 'comment-avatar-link';
        avatarLink.href = '/' + comment.alias;

        const avatar = document.createElement('img');
        avatar.className = 'comment-avatar';
        avatar.src = comment.photo;
        avatar.alt = comment.name;
        avatarLink.appendChild(avatar);

        const body = document.createElement('div');
        body.className = 'comment-body';

        const header = document.createElement('div');
        header.className = 'comment-header';

        const author = document.createElement('a');
        author.className = 'comment-author';
        author.href = '/' + comment.alias;
        author.textContent = comment.name;

        const date = document.createElement('span');
        date.className = 'comment-date';
        date.textContent = isRealtime ? (window.tr("только что")) : comment.date;

        const replyContext = createReplyContext(comment.reply_to);

        const text = document.createElement('div');
        text.className = 'comment-text';
        text.dataset.commentText = '';
        text.innerHTML = comment.text;

        const meta = document.createElement('div');
        meta.className = 'comment-meta-line';
        meta.innerHTML = comment.edited_label ? '<span class="comment-edited">' + comment.edited_label + '</span>' : '';

        const actions = document.createElement('div');
        actions.className = 'comment-actions';
        actions.innerHTML = buildCommentActions(comment);

        header.appendChild(author);
        header.appendChild(date);
        body.appendChild(header);
        if (replyContext) {
            body.appendChild(replyContext);
        }
        body.appendChild(text);
        body.appendChild(meta);
        body.appendChild(actions);
        item.appendChild(avatarLink);
        item.appendChild(body);
        thread.appendChild(item);
        thread.insertAdjacentHTML('beforeend', buildReplyForm(comment.id));

        return thread;
    }

    function createReplyContext(replyTo) {
        if (!replyTo || !replyTo.id) return null;

        const root = document.createElement('div');
        root.className = 'comment-reply-context';
        root.dataset.replyPreviewFor = replyTo.id;
        root.tabIndex = 0;

        const label = document.createElement('span');
        label.className = 'comment-reply-context__label';

        const icon = document.createElement('i');
        icon.className = 'fas fa-reply';

        const verb = document.createElement('span');
        verb.textContent = (window.tr("в ответ"));

        const link = document.createElement('a');
        link.href = '/' + replyTo.alias;
        link.textContent = replyTo.name;

        const preview = document.createElement('div');
        preview.className = 'comment-reply-preview';
        preview.setAttribute('role', 'tooltip');

        const previewHead = document.createElement('div');
        previewHead.className = 'comment-reply-preview__head';

        const previewAvatar = document.createElement('img');
        previewAvatar.className = 'comment-reply-preview__avatar';
        previewAvatar.src = replyTo.photo || '/design/x0doit/img/noava.svg';
        previewAvatar.alt = replyTo.name;

        const previewName = document.createElement('strong');
        previewName.textContent = replyTo.name;

        const previewText = document.createElement('p');
        previewText.innerHTML = replyTo.text;

        label.appendChild(icon);
        label.appendChild(verb);
        label.appendChild(link);
        previewHead.appendChild(previewAvatar);
        previewHead.appendChild(previewName);
        preview.appendChild(previewHead);
        preview.appendChild(previewText);
        root.appendChild(label);
        root.appendChild(preview);

        return root;
    }

    function getDirectReplyThreads(replies) {
        return Array.from(replies.querySelectorAll(':scope > .comment-thread'));
    }

    function ensureReplyToggle(replies, parentId, hiddenCount) {
        let button = replies.querySelector(':scope > .comment-show-more[data-replies-toggle="' + parentId + '"]');

        if (hiddenCount <= 0) {
            if (button) button.remove();
            return;
        }

        if (!button) {
            button = document.createElement('button');
            button.type = 'button';
            button.className = 'comment-show-more';
            button.dataset.repliesToggle = parentId;
            button.dataset.commentAction = 'show-replies';
            button.dataset.commentId = parentId;
            replies.appendChild(button);
        }

        button.textContent = (window.tr("Показать еще") + " ") + hiddenCount;
    }

    function refreshReplyOverflow(parentId) {
        const replies = document.querySelector('[data-replies-for="' + parentId + '"]');
        if (!replies || replies.dataset.expanded === 'true') return;

        const threads = getDirectReplyThreads(replies);
        let hiddenCount = 0;

        threads.forEach((thread, index) => {
            if (index >= COMMENT_VISIBLE_REPLY_LIMIT) {
                thread.classList.add('is-hidden-reply');
                thread.classList.remove('is-visible');
                hiddenCount++;
            } else {
                thread.classList.remove('is-hidden-reply');
            }
        });

        ensureReplyToggle(replies, parentId, hiddenCount);
    }

    function plainCommentText(html) {
        const node = document.createElement('div');
        node.innerHTML = html || '';
        return (node.textContent || node.innerText || '').replace(/\s+/g, ' ').trim();
    }

    function shortReplyPreview(comment) {
        if (comment.deleted) return (window.tr("Комментарий удален"));

        const text = plainCommentText(comment.text);
        return text.length > 140 ? text.slice(0, 139) + '…' : text;
    }

    function collapsedCommentTextHeight(node) {
        const styles = window.getComputedStyle(node);
        let lineHeight = parseFloat(styles.lineHeight);
        if (!Number.isFinite(lineHeight)) {
            lineHeight = parseFloat(styles.fontSize || '16') * 1.5;
        }
        return Math.round(lineHeight * 6);
    }

    function removeCommentTextToggle(node) {
        const toggle = node.nextElementSibling;
        if (toggle && toggle.classList.contains('comment-text-toggle')) {
            toggle.remove();
        }
    }

    function initCommentTextCollapse(scope) {
        const root = scope && scope.querySelectorAll ? scope : document;
        root.querySelectorAll('[data-comment-text]').forEach((node) => {
            const item = node.closest('.comment-item');
            const isDeleted = item && item.classList.contains('is-deleted');

            node.classList.remove('is-collapsible', 'is-expanded');
            node.style.removeProperty('--comment-text-collapsed-height');
            removeCommentTextToggle(node);

            if (isDeleted) return;

            const collapsedHeight = collapsedCommentTextHeight(node);
            if (node.scrollHeight <= collapsedHeight + 4) return;

            node.style.setProperty('--comment-text-collapsed-height', collapsedHeight + 'px');
            node.classList.add('is-collapsible');

            const toggle = document.createElement('button');
            toggle.type = 'button';
            toggle.className = 'comment-text-toggle';
            toggle.textContent = (window.tr("Показать полностью"));
            toggle.setAttribute('aria-expanded', 'false');
            toggle.addEventListener('click', () => {
                const expanded = !node.classList.contains('is-expanded');
                node.classList.toggle('is-expanded', expanded);
                toggle.textContent = expanded ? (window.tr("Свернуть")) : (window.tr("Показать полностью"));
                toggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
            });
            node.insertAdjacentElement('afterend', toggle);
        });
    }

    function updateReplyContexts(comment) {
        document.querySelectorAll('[data-reply-preview-for="' + comment.id + '"]').forEach((context) => {
            const previewText = context.querySelector('.comment-reply-preview p');
            if (previewText) {
                previewText.textContent = shortReplyPreview(comment);
            }
        });
    }

    function getOrCreateReplies(parentId) {
        const parentThread = document.querySelector('[data-comment-thread="' + parentId + '"]');
        if (!parentThread) return null;

        let replies = parentThread.querySelector(':scope > .comment-replies[data-replies-for="' + parentId + '"]');
        if (!replies) {
            replies = document.createElement('div');
            replies.className = 'comment-replies';
            replies.dataset.repliesFor = parentId;
            parentThread.appendChild(replies);
        }
        return replies;
    }

    function placeCommentThread(comment, thread) {
        if (comment.parent_id > 0) {
            const replies = getOrCreateReplies(comment.parent_id);
            if (replies) {
                const showMore = replies.querySelector('.comment-show-more');
                if (showMore) {
                    replies.insertBefore(thread, showMore);
                } else {
                    replies.appendChild(thread);
                }
                refreshReplyOverflow(comment.parent_id);
                return;
            }
        }

        const container = document.getElementById('post-comments-container');
        if (container) {
            container.appendChild(thread);
        }
    }

    function openCommentReply(commentId) {
        const form = document.querySelector('[data-reply-form-for="' + commentId + '"]');
        if (!form) return;
        form.hidden = false;
        const textarea = form.querySelector('textarea');
        if (textarea) textarea.focus();
    }

    function closeCommentReply(commentId) {
        const form = document.querySelector('[data-reply-form-for="' + commentId + '"]');
        if (!form) return;
        form.reset();
        form.hidden = true;
    }

    function submitCommentReply(event, parentId) {
        event.preventDefault();
        const form = event.target && event.target.closest ? event.target.closest('form') : event.currentTarget;
        const textarea = form.querySelector('textarea');
        const postId = document.getElementById('post-comments-container')?.dataset.postId;
        if (!textarea || !postId || textarea.value.trim() === '') return;

        const formData = new FormData();
        formData.append('post_id', postId);
        formData.append('parent_id', parentId);
        formData.append('text', textarea.value);

        fetch('/index.php?app=comments&act=add', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                form.reset();
                form.hidden = true;
                appendComment(data.comment, false);
                publishRealtimeComment(postId, data.comment.id);
            }
        });
    }

    function showMoreReplies(parentId) {
        const replies = document.querySelector('[data-replies-for="' + parentId + '"]');
        if (!replies) return;
        replies.dataset.expanded = 'true';
        replies.querySelectorAll(':scope > .comment-thread.is-hidden-reply').forEach((thread) => {
            thread.classList.remove('is-hidden-reply');
            thread.classList.add('is-visible');
        });
        const button = replies.querySelector('[data-replies-toggle="' + parentId + '"]');
        if (button) button.remove();
    }

    function openCommentEdit(commentId) {
        const item = document.querySelector('.comment-item[data-comment-id="' + commentId + '"]');
        if (!item || item.querySelector('.comment-edit-form')) return;

        const textNode = item.querySelector('[data-comment-text]');
        const actions = item.querySelector('.comment-actions');
        const initialText = textNode ? textNode.innerText : '';
        const form = document.createElement('form');
        form.className = 'comment-reply-form comment-edit-form';
        form.dataset.editFormFor = commentId;
        form.innerHTML = `
            <textarea name="text" required></textarea>
            <div class="comment-reply-actions">
                <button type="button" class="comment-reply-cancel" data-comment-action="cancel-edit">${window.trHTML("Отмена")}</button>
                <button type="submit" class="comment-reply-submit"><span>${window.trHTML("Сохранить")}</span><i class="fas fa-save"></i></button>
            </div>`;
        form.querySelector('textarea').value = initialText;
        actions.insertAdjacentElement('afterend', form);
        form.querySelector('textarea').focus();
    }

    function submitCommentEdit(event, commentId) {
        event.preventDefault();
        const form = event.target && event.target.closest ? event.target.closest('form') : event.currentTarget;
        const textarea = form.querySelector('textarea');
        if (!textarea || textarea.value.trim() === '') return;

        const formData = new FormData();
        formData.append('comment_id', commentId);
        formData.append('text', textarea.value);

        fetch('/index.php?app=comments&act=edit', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                updateCommentDom(data.comment);
                publishRealtimeCommentChange(data.comment.post_id, data.comment.id);
                form.remove();
            }
        });
    }

    function deleteComment(commentId) {
        if (!window.confirm((window.tr("Удалить комментарий?")))) return;

        const formData = new FormData();
        formData.append('comment_id', commentId);

        fetch('/index.php?app=comments&act=delete', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                updateCommentDom(data.comment);
                publishRealtimeCommentChange(data.comment.post_id, data.comment.id);
            }
        });
    }

    function updateCommentDom(comment) {
        const item = document.querySelector('.comment-item[data-comment-id="' + comment.id + '"]');
        if (!item) return;

        item.classList.toggle('is-deleted', !!comment.deleted);
        const textNode = item.querySelector('[data-comment-text]');
        if (textNode) textNode.innerHTML = comment.text;
        initCommentTextCollapse(item);
        updateReplyContexts(comment);

        const meta = item.querySelector('.comment-meta-line');
        if (meta) meta.innerHTML = comment.edited_label ? '<span class="comment-edited">' + comment.edited_label + '</span>' : '';

        const actions = item.querySelector('.comment-actions');
        if (actions) {
            if (comment.deleted) {
                actions.innerHTML = '';
            } else if (comment.permissions_known !== false || actions.innerHTML.trim() === '') {
                actions.innerHTML = buildCommentActions(comment);
            }
        }

        const thread = document.querySelector('[data-comment-thread="' + comment.id + '"]');
        const replyForm = document.querySelector('[data-reply-form-for="' + comment.id + '"]');
        if (comment.deleted && replyForm) {
            replyForm.remove();
        } else if (!comment.deleted && !replyForm && thread && document.getElementById('comment-add-form')) {
            const commentItem = thread.querySelector(':scope > .comment-item[data-comment-id="' + comment.id + '"]');
            if (commentItem) {
                commentItem.insertAdjacentHTML('afterend', buildReplyForm(comment.id));
            }
        }
    }

    function submitCommentForm(event, postId) {
        event.preventDefault();
        postId = postId || getCurrentPostId();
        
        const form = event.target;
        const textarea = document.getElementById('comment-textarea');
        const submitBtn = document.getElementById('comment-submit-btn');
        const statusDiv = document.getElementById('comment-form-status');
        if (!postId || !textarea || !submitBtn || !statusDiv) return;
        const submitBtnText = submitBtn.querySelector('span');
        if (!submitBtnText) return;

        if (textarea.value.trim() === '') return;

        submitBtn.disabled = true;
        const originalText = submitBtnText.textContent;
        submitBtnText.innerHTML = (window.trHTML("Отправка...") + " <i class=\"fas fa-spinner fa-spin\" style=\"margin-left: 5px;\"></i>");
        statusDiv.style.display = 'none';

        const formData = new FormData();
        formData.append('post_id', postId);
        formData.append('text', textarea.value);

        fetch('/index.php?app=comments&act=add', {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(res => res.json())
        .then(data => {
            submitBtn.disabled = false;
            submitBtnText.textContent = originalText;

            if (data.status === 'success') {
                textarea.value = '';
                appendComment(data.comment, false);
                publishRealtimeComment(postId, data.comment.id);
            } else {
                statusDiv.textContent = data.message || (window.tr("Произошла ошибка при отправке!"));
                statusDiv.className = 'comment-form-status error';
                statusDiv.style.display = 'block';
            }
        })
        .catch(err => {
            submitBtn.disabled = false;
            submitBtnText.textContent = originalText;
            statusDiv.textContent = (window.tr("Ошибка сети. Попробуйте еще раз."));
            statusDiv.className = 'comment-form-status error';
            statusDiv.style.display = 'block';
        });
    }

    function setupCommentEventHandlers() {
        if (window.zePortfolioCommentsEventsBound) return;
        window.zePortfolioCommentsEventsBound = true;

        document.addEventListener('click', (event) => {
            if (!(event.target instanceof Element)) return;

            const trigger = event.target.closest('[data-comment-action]');
            if (!trigger || !trigger.closest('.comments-section')) return;

            const action = trigger.dataset.commentAction;
            const commentId = trigger.dataset.commentId || trigger.dataset.repliesToggle;
            event.preventDefault();

            if (action === 'reply') {
                openCommentReply(commentId);
            } else if (action === 'close-reply') {
                closeCommentReply(commentId);
            } else if (action === 'edit') {
                openCommentEdit(commentId);
            } else if (action === 'delete') {
                deleteComment(commentId);
            } else if (action === 'show-replies') {
                showMoreReplies(commentId);
            } else if (action === 'cancel-edit') {
                const form = trigger.closest('.comment-edit-form');
                if (form) form.remove();
            }
        });

        document.addEventListener('submit', (event) => {
            const form = event.target;
            if (!(form instanceof HTMLFormElement)) return;

            if (form.matches('#comment-add-form')) {
                submitCommentForm(event, getCurrentPostId());
                return;
            }

            if (form.matches('.comment-edit-form[data-edit-form-for]')) {
                submitCommentEdit(event, form.dataset.editFormFor);
                return;
            }

            if (form.matches('.comment-reply-form[data-reply-form-for]')) {
                submitCommentReply(event, form.dataset.replyFormFor);
            }
        });
    }

    function disconnectRealtimeComments() {
        if (!window.zePortfolioCommentsSocket) return;

        try {
            if (window.zePortfolioCommentsPostId) {
                window.zePortfolioCommentsSocket.emit('post:leave', { post_id: window.zePortfolioCommentsPostId });
            }
            window.zePortfolioCommentsSocket.disconnect();
        } catch (e) {}

        window.zePortfolioCommentsSocket = null;
        window.zePortfolioCommentsPostId = null;
    }

    function initCommentsModule() {
        const container = document.getElementById('post-comments-container');
        setupCommentEventHandlers();
        if (!container) {
            disconnectRealtimeComments();
            return;
        }

        initRealtimeComments();
        initCommentTextCollapse(document);
    }

    window.submitCommentForm = submitCommentForm;
    window.openCommentReply = openCommentReply;
    window.closeCommentReply = closeCommentReply;
    window.submitCommentReply = submitCommentReply;
    window.showMoreReplies = showMoreReplies;
    window.openCommentEdit = openCommentEdit;
    window.submitCommentEdit = submitCommentEdit;
    window.deleteComment = deleteComment;
    window.ZePortfolioComments = window.ZePortfolioComments || {};
    window.ZePortfolioComments.init = initCommentsModule;
    window.ZePortfolioComments.disconnect = disconnectRealtimeComments;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initCommentsModule, { once: true });
    } else {
        initCommentsModule();
    }
})();

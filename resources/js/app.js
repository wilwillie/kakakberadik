import './bootstrap';
import Alpine from 'alpinejs';
import '../css/app.css';
import { refreshRelativeTimes } from './relative-time';

window.Alpine = Alpine;
Alpine.start();

const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const scrollStorageKey = `scroll-position:${window.location.pathname}`;
const savedScrollPosition = sessionStorage.getItem(scrollStorageKey);

if (savedScrollPosition !== null) {
    window.requestAnimationFrame(() => {
        window.scrollTo(0, Number(savedScrollPosition));
        sessionStorage.removeItem(scrollStorageKey);
    });
}

const siteHeader = document.querySelector('.site-header');
const updateHeaderState = () => siteHeader?.classList.toggle('is-scrolled', window.scrollY > 8);
window.addEventListener('scroll', updateHeaderState, { passive: true });
updateHeaderState();

document.querySelectorAll('.dashboard-password-details').forEach((details) => {
    const syncForViewport = () => {
        if (window.matchMedia('(max-width: 767px)').matches) {
            details.open = true;
        }
    };

    syncForViewport();
    window.addEventListener('resize', syncForViewport, { passive: true });
});

function vibrate(duration = 14) {
    if ('vibrate' in navigator) {
        navigator.vibrate(duration);
    }
}

function createRipple(event) {
    if (reducedMotion) return;

    const target = event.currentTarget;
    const ripple = document.createElement('span');
    const rect = target.getBoundingClientRect();
    const size = Math.max(rect.width, rect.height) * 1.6;

    ripple.className = 'ripple';
    ripple.style.width = `${size}px`;
    ripple.style.height = `${size}px`;
    ripple.style.left = `${event.clientX - rect.left - size / 2}px`;
    ripple.style.top = `${event.clientY - rect.top - size / 2}px`;

    target.appendChild(ripple);
    ripple.addEventListener('animationend', () => ripple.remove(), { once: true });
}

document
    .querySelectorAll('.button, .icon-button, .nav-action, .member-card, .post-card, .video-facade')
    .forEach((element) => {
        element.addEventListener('pointerdown', () => element.classList.add('is-pressed'));
        element.addEventListener('pointerup', () => element.classList.remove('is-pressed'));
        element.addEventListener('pointercancel', () => element.classList.remove('is-pressed'));
        element.addEventListener('pointerleave', () => element.classList.remove('is-pressed'));
        element.addEventListener('pointermove', (event) => {
            const rect = element.getBoundingClientRect();
            element.style.setProperty('--pointer-x', `${((event.clientX - rect.left) / rect.width) * 100}%`);
            element.style.setProperty('--pointer-y', `${((event.clientY - rect.top) / rect.height) * 100}%`);
        });

        if (element.matches('.button, .member-card, .post-card, .video-facade')) {
            element.addEventListener('click', createRipple);
        }
    });

document.querySelectorAll('.toast').forEach((toast) => {
    const close = toast.querySelector('.toast-close');
    const hide = () => toast.classList.add('is-hidden');

    close?.addEventListener('click', hide);
    window.setTimeout(hide, 2500);
});

function setLoadingState(form) {
    const button = form.querySelector('button[type="submit"]:not(.toast-close)');
    if (!button || button.disabled) return;

    button.dataset.originalText = button.textContent.trim();
    button.disabled = true;
    button.setAttribute('aria-busy', 'true');
    button.classList.add('is-loading');
    const isIconAction = button.classList.contains('icon-button')
        || button.classList.contains('nav-action')
        || form.classList.contains('comment-form');
    if (form.classList.contains('comment-form')) {
        form.classList.add('is-loading');
        form.querySelector('input')?.setAttribute('disabled', 'true');
    }
    const loadingText = form.dataset.loadingText || 'Menyimpan...';
    button.innerHTML = isIconAction
        ? '<span class="button-spinner" aria-hidden="true"></span>'
        : `<span class="button-spinner" aria-hidden="true"></span><span>${loadingText}</span>`;
}

document.querySelectorAll('form').forEach((form) => {
    form.addEventListener('submit', () => {
        sessionStorage.setItem(scrollStorageKey, String(window.scrollY));
        if (!form.classList.contains('comment-form')) {
            setLoadingState(form);
        }
    });
    form.addEventListener('invalid', (event) => {
        event.target.classList.add('has-error');
        window.setTimeout(() => event.target.classList.remove('has-error'), 350);
    }, true);
});

const removeReplyMention = (form) => {
    const input = form.querySelector('input[name="body"]');
    const nickname = form._replyTo?.nickname;
    if (!input || !nickname) return;

    const escapedNickname = nickname.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    input.value = input.value.replace(new RegExp(`^\\s*@${escapedNickname}\\s*`, 'i'), '');
};

document.querySelectorAll('.comment-form').forEach((form) => {
    const input = form.querySelector('input[name="body"]');
    const button = form.querySelector('button[type="submit"]');
    const list = form.closest('.post-comments-panel')?.querySelector('.post-comments-list');
    let replyTo = null;
    const replyBanner = document.createElement('div');
    replyBanner.className = 'reply-mode-banner';
    replyBanner.setAttribute('role', 'status');
    replyBanner.hidden = true;
    form.parentElement?.insertBefore(replyBanner, form);
    const cancelReply = () => {
        removeReplyMention(form);
        replyTo = null;
        form._replyTo = null;
        replyBanner.hidden = true;
    };

    const startCommentLoading = () => {
        if (!input || !button || !input.value.trim() || form.classList.contains('is-loading')) return false;
        form.classList.add('is-loading');
        button.disabled = true;
        button.innerHTML = '<span class="button-spinner" aria-hidden="true"></span>';
        return true;
    };

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        if (!input || !button || !list || !input.value.trim()) return;
        if (!startCommentLoading()) return;

        const requestData = new FormData(form);
        requestData.set('body', input.value.trim());
        requestData.set('parent_id', form._replyTo?.rootId || replyTo?.rootId || '');
        const controller = new AbortController();
        const timeout = window.setTimeout(() => controller.abort(), 10000);
        let succeeded = false;

        try {
            const responsePromise = fetch(form.action, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: requestData,
                signal: controller.signal,
            });
            const [response] = await Promise.all([
                responsePromise,
                new Promise((resolve) => window.setTimeout(resolve, 1200)),
            ]);

            if (!response.ok) throw new Error('Komentar gagal dikirim.');

            const data = await response.json();
            const comment = data.comment;
            const item = document.createElement('div');
            item.className = 'comment-item';

            const avatar = document.createElement(comment.avatar ? 'img' : 'div');
            avatar.className = comment.avatar
                ? 'avatar comment-avatar'
                : 'avatar avatar-placeholder comment-avatar';
            avatar.setAttribute(
                'aria-label',
                comment.avatar ? `Foto ${comment.nickname}` : `Inisial ${comment.nickname}`,
            );
            if (comment.avatar) {
                avatar.src = comment.avatar;
                avatar.alt = `Foto ${comment.nickname}`;
            } else {
                avatar.textContent = comment.initials;
            }

            const content = document.createElement('div');
            const paragraph = document.createElement('p');
            const author = document.createElement('strong');
            author.textContent = comment.nickname;
            paragraph.append(author, ` ${comment.body}`);

            const time = document.createElement('time');
            time.className = 'comment-time';
            time.dateTime = comment.created_at;
            time.dataset.relativeTime = '';
            time.textContent = 'Baru saja';
            content.append(paragraph, time);
            const profileLink = document.createElement('a');
            profileLink.className = 'comment-user-link';
            profileLink.href = `/anggota/${encodeURIComponent(comment.nickname)}`;
            profileLink.append(avatar);
            item.append(profileLink, content);
            list.prepend(item);
            if (data.html) {
                item.remove();
                const parentId = requestData.get('parent_id');
                const panel = form.closest('.post-comments-panel');
                let replyList = parentId
                    ? panel?.querySelector(`#replies-${data.root_id}`)
                    : null;
                let parentItem = null;

                // Create the thread container when this is the first reply on any screen size.
                if (parentId) {
                    parentItem = panel?.querySelector(`[data-comment-id="${data.root_id}"]`);
                    if (parentItem) {
                        if (!replyList) {
                            replyList = document.createElement('div');
                            replyList.id = `replies-${data.root_id}`;
                            replyList.className = 'comment-replies';
                            parentItem.insertAdjacentElement('afterend', replyList);
                        }

                        let replyToggle = panel.querySelector(
                            `.comment-toggle[aria-controls="replies-${data.root_id}"]`,
                        );
                        if (!replyToggle) {
                            replyToggle = document.createElement('button');
                            replyToggle.type = 'button';
                            replyToggle.className = 'comment-toggle';
                            replyToggle.setAttribute('aria-expanded', 'true');
                            replyToggle.setAttribute('aria-controls', replyList.id);
                            replyToggle.innerHTML = '<span class="comment-toggle-line"></span><span> Sembunyikan balasan</span>';
                            replyList.insertAdjacentElement('beforebegin', replyToggle);
                        } else {
                            replyToggle.setAttribute('aria-expanded', 'true');
                            replyToggle.querySelector('span:last-child').textContent = ' Sembunyikan balasan';
                        }
                    }
                }

                if (replyList) {
                    replyList.insertAdjacentHTML('beforeend', data.html);
                    replyList.hidden = false;
                } else {
                    list.insertAdjacentHTML('afterbegin', data.html);
                }
            }
            const dialog = form.closest('.post-preview-dialog');
            const panel = form.closest('.post-comments-panel');
            const dialogId = dialog?.id || panel?.dataset.dialogId;
            const cardCount = dialog
                ? document.querySelector(`[data-post-comments="${dialog.id}"] span`)
                : dialogId
                    ? document.querySelector(`[data-post-comments="${dialogId}"] span`)
                    : null;
            const summaryCount = form.closest('.post-comments-panel')?.querySelector('.comments-summary span');
            const currentCount = Number(cardCount?.textContent || summaryCount?.textContent || 0);
            const nextCount = currentCount + 1;
            if (cardCount) cardCount.textContent = String(nextCount);
            if (summaryCount) summaryCount.textContent = String(nextCount);
            input.value = '';
            cancelReply();
            refreshRelativeTimes();
            succeeded = true;
            button.classList.add('comment-success');
            button.innerHTML = '<span class="comment-check" aria-hidden="true">✓</span>';
            vibrate();
            await new Promise((resolve) => window.setTimeout(resolve, 1200));
        } catch (error) {
            window.alert(error.name === 'AbortError'
                ? 'Komentar terlalu lama diproses. Coba lagi.'
                : error.message);
        } finally {
            window.clearTimeout(timeout);
            form.classList.remove('is-loading');
            button.disabled = false;
            button.classList.remove('comment-success');
            button.innerHTML = succeeded
                ? '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg>'
                : '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg>';
        }
    });

    form.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && replyTo) {
            event.preventDefault();
            cancelReply();
        }
    });
});

document.addEventListener('click', (event) => {
    const toggle = event.target.closest('.comment-toggle');
    if (toggle) {
        const replies = document.getElementById(toggle.getAttribute('aria-controls'));
        if (replies) {
            const open = toggle.getAttribute('aria-expanded') === 'true';
            toggle.setAttribute('aria-expanded', String(!open));
            replies.hidden = open;
            toggle.querySelector('span:last-child').textContent = open
                ? ` Lihat ${replies.children.length} balasan lainnya`
                : ' Sembunyikan balasan';
        }
        return;
    }
    const button = event.target.closest('.comment-reply');
    if (!button) return;
    const item = button.closest('[data-comment-id]');
    const panel = button.closest('.post-comments-panel');
    const form = panel?.querySelector('.comment-form');
    const input = form?.querySelector('input[name="body"]');
    if (!item || !form || !input) return;
    const nickname = item.dataset.nick || '';
    form._replyTo = { rootId: item.dataset.rootId || item.dataset.commentId, nickname };
    const banner = form.parentElement?.querySelector('.reply-mode-banner');
    if (!banner) return;
    banner.innerHTML = `<span>Membalas ${nickname}</span><button type="button" class="reply-cancel" aria-label="Batalkan balasan">×</button>`;
    banner.hidden = false;
    input.value = `@${nickname} `;
    input.focus();
    input.setSelectionRange(input.value.length, input.value.length);
});

document.addEventListener('click', (event) => {
    const cancel = event.target.closest('.reply-cancel');
    if (!cancel) return;
    const form = cancel.closest('.comment-form') || cancel.closest('.comments-footer')?.querySelector('.comment-form');
    if (!form) return;
    const input = form.querySelector('input[name="body"]');
    removeReplyMention(form);
    form._replyTo = null;
    const banner = form.parentElement?.querySelector('.reply-mode-banner');
    if (banner) banner.hidden = true;
    input?.focus();
});

function showSavedState(action) {
    if (!action) return;

    const button = document.querySelector(`[data-action="${action}"] button[type="submit"]`);
    if (!button) return;

    button.disabled = false;
    button.classList.remove('is-loading');
    button.classList.add('is-saved');
    button.innerHTML = '<span aria-hidden="true">✓</span><span>Tersimpan</span>';
    vibrate();

    window.setTimeout(() => {
        button.classList.remove('is-saved');
        button.textContent = button.dataset.originalText || 'Simpan';
    }, 1500);
}

showSavedState(document.body.dataset.successAction);

if (document.querySelector('.toast-error')) {
    document.querySelectorAll('input:not([type="file"]), textarea').forEach((input) => {
        input.classList.add('has-error');
        window.setTimeout(() => input.classList.remove('has-error'), 350);
    });
    vibrate(18);
}

document.querySelectorAll('[data-fact-edit], [data-post-edit]').forEach((button) => {
    button.addEventListener('click', () => {
        const editorId = button.dataset.factEdit || button.dataset.postEdit;
        const editor = document.getElementById(editorId);
        if (!editor) return;

        document.querySelectorAll('.fact-editor:not(.is-hidden), .post-edit-form:not(.is-hidden)').forEach((openEditor) => {
            if (openEditor !== editor) openEditor.classList.add('is-hidden');
        });
        document.querySelectorAll('.profile-photo-menu[open]').forEach((menu) => menu.removeAttribute('open'));

        editor.classList.toggle('is-hidden');
        if (!editor.classList.contains('is-hidden')) {
            editor.querySelector('input, textarea')?.focus();
        }
    });
});

document.querySelectorAll('.profile-photo-menu').forEach((menu) => {
    menu.addEventListener('toggle', () => {
        if (!menu.open) return;

        document.querySelectorAll('.profile-photo-menu[open]').forEach((otherMenu) => {
            if (otherMenu !== menu) otherMenu.removeAttribute('open');
        });
        document.querySelectorAll('.fact-editor:not(.is-hidden), .post-edit-form:not(.is-hidden)').forEach((editor) => {
            editor.classList.add('is-hidden');
        });
    });
});

document.addEventListener('click', (event) => {
    document.querySelectorAll('.profile-photo-menu[open]').forEach((menu) => {
        if (!menu.contains(event.target)) {
            menu.removeAttribute('open');
        }
    });
});

let lockedPageScrollY = 0;
const lockPageScroll = () => {
    if (document.body.dataset.commentScrollLocked === 'true') return;
    lockedPageScrollY = window.scrollY;
    document.body.dataset.commentScrollLocked = 'true';
    document.body.style.position = 'fixed';
    document.body.style.top = `-${lockedPageScrollY}px`;
    document.body.style.width = '100%';
};
const unlockPageScroll = () => {
    if (document.body.dataset.commentScrollLocked !== 'true') return;
    document.body.style.position = '';
    document.body.style.top = '';
    document.body.style.width = '';
    delete document.body.dataset.commentScrollLocked;
    const previousBehavior = document.documentElement.style.scrollBehavior;
    document.documentElement.style.scrollBehavior = 'auto';
    window.scrollTo({ top: lockedPageScrollY, left: 0, behavior: 'instant' });
    requestAnimationFrame(() => {
        document.documentElement.style.scrollBehavior = previousBehavior;
    });
};

document.querySelectorAll('[data-post-preview], [data-post-comments]').forEach((trigger) => {
    trigger.addEventListener('pointerdown', (event) => {
        if (window.matchMedia('(max-width: 767px)').matches
            && trigger.dataset.postPreview
            && !trigger.dataset.postComments) {
            event.stopPropagation();
        }
    });
    trigger.addEventListener('click', (event) => {
        if (window.matchMedia('(max-width: 767px)').matches && trigger.hasAttribute('data-post-image-trigger')) return;
        if (window.matchMedia('(max-width: 767px)').matches
            && trigger.dataset.postPreview
            && !trigger.dataset.postComments) {
            event.stopPropagation();
            if (trigger.dataset.postUrl) window.location.assign(trigger.dataset.postUrl);
            return;
        }

        const dialog = document.getElementById(trigger.dataset.postPreview || trigger.dataset.postComments);
        if (!dialog) return;
        dialog._lastTrigger = trigger;
        dialog.classList.remove('is-closing');
        if (!window.matchMedia('(max-width: 767px)').matches) {
            const desktopPanel = dialog.querySelector('.post-comments-panel');
            desktopPanel?.classList.remove('is-closed', 'is-dragging');
            for (const property of ['height', 'transform', 'transition', 'visibility', 'pointerEvents']) {
                desktopPanel?.style.removeProperty(property);
            }
        }
        if (window.matchMedia('(max-width: 767px)').matches) {
            dialog._teleportMobileOverlay?.();
            dialog.setAttribute('open', '');
        } else if (typeof dialog.showModal === 'function') {
            dialog.showModal();
        } else {
            dialog.setAttribute('open', '');
        }
        if (trigger.dataset.postComments) dialog.classList.add('comments-open');
        if (window.matchMedia('(max-width: 767px)').matches) {
            lockPageScroll();
            document.documentElement.classList.add('mobile-comments-open');
            document.body.classList.add('mobile-comments-open');
        }
        window.requestAnimationFrame(() => {
            dialog.classList.add('is-visible');
            if (window.matchMedia('(max-width: 767px)').matches) dialog._openSheet?.();
        });
    });
});

document.querySelectorAll('.mobile-post-owner, .comment-user-link').forEach((profileLink) => {
    profileLink.addEventListener('pointerdown', (event) => event.stopPropagation());
    profileLink.addEventListener('click', (event) => event.stopPropagation());
});

document.querySelectorAll('.post-preview-dialog').forEach((dialog) => {
    let closeTimer;
    const panel = dialog.querySelector('.post-comments-panel');
    const list = dialog.querySelector('.post-comments-list');
    let sheetState = 'closed';
    let visible = 0;
    let halfHeight = 0;
    let fullHeight = 0;
    let gesture = null;

    if (panel && list) {
        panel.dataset.dialogId = dialog.id;
        panel.classList.add('cm-sheet');
        panel.classList.add('is-closed');
        list.classList.add('cm-list');
        panel.style.setProperty('--pad', '1.25rem');
        const handleZone = document.createElement('div');
        handleZone.className = 'cm-handle-zone';
        const handle = document.createElement('div');
        handle.className = 'cm-handle';
        handle.setAttribute('aria-hidden', 'true');
        handleZone.append(handle);
        panel.prepend(handleZone);
        const titleBar = document.createElement('div');
        titleBar.className = 'cm-title-bar';
        const title = document.createElement('h2');
        title.className = 'cm-title';
        title.id = `cm-title-${dialog.id}`;
        title.textContent = 'Komentar';
        titleBar.append(title);
        panel.insertBefore(titleBar, panel.querySelector('.post-owner-header'));
        dialog.setAttribute('aria-labelledby', title.id);

        const scrim = document.createElement('div');
        scrim.className = 'cm-scrim';
        scrim.setAttribute('aria-hidden', 'true');
        dialog.prepend(scrim);

        const measureSheet = () => {
            const viewportHeight = window.visualViewport?.height || window.innerHeight;
            const topOffset = document.querySelector('.mobile-post-feed-page') ? 58 : 0;
            const availableHeight = Math.max(1, viewportHeight - topOffset);
            halfHeight = availableHeight * .55;
            fullHeight = availableHeight * .92;
        };
        const renderSheet = (position) => {
            visible = Math.max(0, Math.min(position, fullHeight));
            const height = Math.min(Math.max(visible, halfHeight), fullHeight);
            const offset = visible < halfHeight ? halfHeight - visible : 0;
            panel.style.setProperty('height', `${height}px`, 'important');
            panel.style.setProperty('transform', `translate3d(0, ${offset}px, 0)`, 'important');
            scrim.style.opacity = String(Math.min(1, visible / Math.max(1, halfHeight)) * .5);
            scrim.style.pointerEvents = visible > 0 ? 'auto' : 'none';
        };
        const snapSheet = (next) => {
            measureSheet();
            sheetState = next;
            panel.dataset.state = next;
            panel.classList.remove('is-dragging');
            const target = { closed: 0, half: halfHeight, full: fullHeight }[next];
            renderSheet(target);
            if (next === 'closed') closeSheet();
        };
        dialog._snapSheet = snapSheet;
        dialog._teleportMobileOverlay = () => {
            if (!window.matchMedia('(max-width: 767px)').matches || panel.dataset.teleported === 'true') return;
            document.body.append(scrim);
            document.body.append(panel);
            panel.dataset.teleported = 'true';
        };
        dialog._renderSheet = renderSheet;
        dialog._openSheet = () => {
            measureSheet();
            panel.classList.remove('is-closed', 'is-closing', 'is-dragging');
            panel.style.removeProperty('pointer-events');
            panel.style.removeProperty('visibility');
            renderSheet(0);
            void panel.offsetHeight;
            requestAnimationFrame(() => requestAnimationFrame(() => snapSheet('half')));
        };
        measureSheet();
        if (window.matchMedia('(max-width: 767px)').matches) renderSheet(0);

        const ignoreGestureTarget = (target) => target.closest('input, textarea, button, a');
        panel.addEventListener('touchstart', (event) => {
            if (!window.matchMedia('(max-width: 767px)').matches || ignoreGestureTarget(event.target)) {
                gesture = null;
                return;
            }
            const y = event.touches[0].clientY;
            gesture = {
                y0: y,
                p0: visible,
                startState: sheetState,
                mode: null,
                inList: Boolean(event.target.closest('.cm-list')),
                samples: [[performance.now(), y]],
            };
        }, { passive: true });

        panel.addEventListener('touchmove', (event) => {
            if (!gesture) return;
            const y = event.touches[0].clientY;
            let delta = y - gesture.y0;
            if (!gesture.mode) {
                if (Math.abs(delta) < 6) return;
                const dragSheet = sheetState === 'half'
                    || !gesture.inList
                    || (delta > 0 && list.scrollTop <= 0);
                gesture.mode = dragSheet ? 'sheet' : 'list';
                window.cancelCommentLongPress?.();
                if (dragSheet) {
                    panel.classList.add('is-dragging');
                    gesture.y0 = y;
                    gesture.p0 = visible;
                    delta = 0;
                }
            }
            if (gesture.mode !== 'sheet') return;
            window.cancelCommentLongPress?.();
            event.preventDefault();
            gesture.samples.push([performance.now(), y]);
            if (gesture.samples.length > 6) gesture.samples.shift();
            renderSheet(gesture.p0 - delta);
        }, { passive: false });

        const endGesture = () => {
            if (!gesture || gesture.mode !== 'sheet') {
                gesture = null;
                return;
            }
            const first = gesture.samples[0];
            const last = gesture.samples[gesture.samples.length - 1];
            const velocity = (last[1] - first[1]) / Math.max(1, last[0] - first[0]);
            const dragged = last[1] - gesture.y0;
            let next = gesture.startState;
            if (gesture.startState === 'half') {
                if (dragged > 60 || velocity > 0.5) next = 'closed';
                else if (dragged < -40 || velocity < -0.5) next = 'full';
                else next = 'half';
            } else if (gesture.startState === 'full') {
                if (velocity > 1.4) next = 'closed';
                else if (dragged > 80 || velocity > 0.5) next = 'half';
                else next = 'full';
            }
            gesture = null;
            snapSheet(next);
        };
        panel.addEventListener('touchend', endGesture, { passive: true });
        panel.addEventListener('touchcancel', endGesture, { passive: true });
        panel.addEventListener('focusin', (event) => {
            if (!window.matchMedia('(max-width: 767px)').matches) return;
            if (event.target.matches('input, textarea')) snapSheet('full');
        });
        scrim.addEventListener('click', () => snapSheet('closed'));
        window.addEventListener('resize', () => {
            if (!dialog.open || !window.matchMedia('(max-width: 767px)').matches) return;
            measureSheet();
            renderSheet({ closed: 0, half: halfHeight, full: fullHeight }[sheetState]);
        });
        window.visualViewport?.addEventListener('resize', () => {
            if (!dialog.open || !window.matchMedia('(max-width: 767px)').matches) return;
            measureSheet();
            renderSheet({ closed: 0, half: halfHeight, full: fullHeight }[sheetState]);
        });

        const mq = window.matchMedia('(max-width: 767px)');
        let sheetActive = mq.matches;
        const clearMobileTraces = () => {
            for (const property of ['height', 'transform', 'transition', 'visibility', 'pointerEvents', 'opacity']) {
                panel.style[property] = '';
            }
            scrim.style.cssText = '';
            panel.removeAttribute('inert');
            panel.removeAttribute('aria-hidden');
            panel.removeAttribute('data-state');
            panel.classList.remove('is-dragging', 'is-closed', 'cm-sheet');
            scrim.classList.remove('is-closed');
            if (panel.dataset.teleported === 'true') {
                dialog.querySelector('.post-preview-shell')?.append(panel);
                delete panel.dataset.teleported;
            }
            scrim.remove();
            unlockPageScroll();
        };
        const destroySheet = () => {
            sheetActive = false;
            clearMobileTraces();
        };
        const initSheet = () => {
            if (sheetActive) return;
            sheetActive = true;
            panel.classList.add('cm-sheet');
            panel.classList.add('is-closed');
        };
        const syncSheetMode = () => (mq.matches ? initSheet() : destroySheet());
        mq.addEventListener('change', syncSheetMode);
        syncSheetMode();
    }

    const finishClose = () => {
        panel?.classList.add('is-closed');
        if (dialog.open) dialog.close();
        unlockPageScroll();
        dialog._lastTrigger?.focus?.();
    };
    const closeSheet = () => {
        if (!window.matchMedia('(max-width: 767px)').matches || !panel) {
            dialog.close();
            return;
        }
        window.clearTimeout(closeTimer);
        sheetState = 'closed';
        panel.dataset.state = 'closed';
        panel.classList.remove('is-closed', 'is-dragging');
        dialog._renderSheet?.(0);
        let done = false;
        const end = () => {
            if (done) return;
            done = true;
            panel.removeEventListener('transitionend', onEnd);
            finishClose();
        };
        const onEnd = (event) => {
            if (event.propertyName === 'transform') end();
        };
        panel.addEventListener('transitionend', onEnd);
        closeTimer = window.setTimeout(end, 400);
    };
    const closeDialog = () => {
        if (!window.matchMedia('(max-width: 767px)').matches) {
            dialog.close();
            return;
        }
        closeSheet();
    };

    dialog.addEventListener('close', () => {
        window.cancelCommentLongPress?.();
        closeAllCommentMenus(false);
        panel?.querySelector('.cm-delete-toast')?.remove();
        window.clearTimeout(closeTimer);
        dialog.classList.remove('is-visible', 'is-closing', 'comments-open');
        if (!window.matchMedia('(max-width: 767px)').matches) {
            panel?.classList.remove('is-closed', 'is-dragging');
            panel?.style.removeProperty('pointer-events');
            panel?.style.removeProperty('visibility');
            panel?.style.removeProperty('height');
            panel?.style.removeProperty('transform');
            panel?.style.removeProperty('transition');
            dialog.querySelector('.cm-scrim')?.remove();
            unlockPageScroll();
            return;
        }
        panel?.classList.add('is-closed');
        panel?.style.setProperty('pointer-events', 'none', 'important');
        panel?.style.setProperty('visibility', 'hidden', 'important');
        dialog.querySelector('.cm-scrim')?.style.setProperty('pointer-events', 'none', 'important');
        dialog.querySelector('.cm-scrim')?.style.setProperty('opacity', '0', 'important');
        document.documentElement.classList.remove('mobile-comments-open');
        document.body.classList.remove('mobile-comments-open');
        unlockPageScroll();
        panel?.classList.add('is-closed');
        dialog._lastTrigger?.focus?.();
    });

    dialog.querySelector('.post-preview-close')?.addEventListener('click', closeDialog);
    document.querySelector('.mobile-post-feed-page>.single-post-topbar')?.addEventListener('click', (event) => {
        if (!dialog.open || !window.matchMedia('(max-width: 767px)').matches) return;
        event.preventDefault();
        event.stopPropagation();
        closeDialog();
    });
    dialog.addEventListener('click', (event) => {
        const shell = dialog.querySelector('.post-preview-shell');
        const image = shell?.querySelector(':scope > img');
        if (event.target === dialog || event.target === shell || event.target === image) closeDialog();
    });

});

const selectedPostFeed = document.querySelector('[data-selected-post]');
if (selectedPostFeed) {
    document.documentElement.style.scrollBehavior = 'auto';
    if ('scrollRestoration' in window.history) window.history.scrollRestoration = 'manual';
    const selectedPost = document.getElementById(`single-post-${selectedPostFeed.dataset.selectedPost}`);
    if (selectedPost) {
        window.setTimeout(() => {
            const topbar = selectedPostFeed.querySelector('.single-post-topbar');
            const headerHeight = topbar?.offsetHeight ?? 0;
            const top = selectedPost.getBoundingClientRect().top + window.scrollY - headerHeight;
            window.scrollTo({ top: Math.max(0, top), left: 0, behavior: 'instant' });
        }, 0);
    }
}

document.querySelectorAll('[data-video-url]').forEach((facade) => {
    facade.querySelector('button')?.addEventListener('click', () => {
        const match = facade.dataset.videoUrl.match(
            /(?:youtu\.be\/|youtube(?:-nocookie)?\.com\/(?:watch\?v=|shorts\/|embed\/))([\w-]{11})/
        );
        if (!match) return;

        const frame = document.createElement('iframe');
        frame.src = `https://www.youtube-nocookie.com/embed/${match[1]}?autoplay=1&rel=0`;
        frame.title = 'Video proses pembuatan buket';
        frame.allow = 'autoplay; encrypted-media; picture-in-picture';
        frame.allowFullscreen = true;
        frame.style.cssText = 'width:100%;height:100%;border:0';
        facade.replaceChildren(frame);
    });
});

const syncCommentKeyboardViewport = (forceKeyboardOpen = false) => {
    const viewport = window.visualViewport;
    if (!viewport) return;

    const keyboardOpen = forceKeyboardOpen || viewport.height < window.innerHeight - 120;
    document.querySelectorAll('.post-preview-dialog[open]').forEach((dialog) => {
        dialog.classList.toggle('keyboard-open', keyboardOpen);
        dialog.style.setProperty('--comment-viewport-height', `${viewport.height}px`);
    });
};

window.visualViewport?.addEventListener('resize', syncCommentKeyboardViewport);
window.addEventListener('resize', syncCommentKeyboardViewport);
document.addEventListener('focusin', (event) => {
    if (event.target.matches?.('.comment-form input')) syncCommentKeyboardViewport(true);
});
document.addEventListener('focusout', () => window.setTimeout(syncCommentKeyboardViewport, 100));

const observer = new IntersectionObserver(
    (entries) => entries.forEach((entry) => entry.target.classList.toggle('is-visible', entry.isIntersecting)),
    { threshold: 0.1 }
);
document.querySelectorAll('[data-stopmotion]').forEach((scene) => observer.observe(scene));

// Shared comment deletion UI for the desktop modal and mobile sheet.
let commentLongPress = null;
const cancelCommentLongPress = () => {
    if (commentLongPress) {
        window.clearTimeout(commentLongPress.timer);
        commentLongPress = null;
    }
};
window.cancelCommentLongPress = cancelCommentLongPress;

const commentPanelFor = (item) => item?.closest('.post-comments-panel');
const commentCsrf = () => document.querySelector('meta[name="csrf-token"]')?.content || '';
const commentCountFor = (panel, total) => {
    panel?.querySelector('.comments-summary span')?.replaceChildren(String(total));
    const dialog = panel?.closest('.post-preview-dialog');
    const dialogId = dialog?.id || panel?.dataset.dialogId;
    if (!dialogId) return;
    document.querySelector('[data-post-comments="' + dialogId + '"] span')?.replaceChildren(String(total));
};
const commentEmptyState = (list) => {
    if (!list) return;
    let empty = list.querySelector('.cm-empty')
        || [...list.children].find((child) => child.textContent.trim() === 'Belum ada komentar.');
    if (!list.querySelector('.cm-item')) {
        if (!empty) {
            empty = document.createElement('p');
            empty.textContent = 'Belum ada komentar.';
            list.append(empty);
        }
        empty.classList.add('cm-empty');
    } else {
        list.querySelectorAll('.cm-empty').forEach((node) => node.remove());
    }
};
const commentMenuClose = (menu, restoreFocus = true) => {
    const trigger = menu?._trigger;
    trigger?.closest('.cm-item')?.classList.remove('is-selected');
    menu?.remove();
    trigger?.setAttribute('aria-expanded', 'false');
    if (restoreFocus) trigger?.focus({ preventScroll: true });
};
const closeAllCommentMenus = (restoreFocus = false) => {
    document.querySelectorAll('.cm-menu').forEach((menu) => commentMenuClose(menu, restoreFocus));
};
const commentToast = (panel, message, undo) => {
    panel?.querySelector('.cm-delete-toast')?.remove();
    if (!panel) return;
    const toast = document.createElement('div');
    toast.className = 'cm-delete-toast';
    toast.setAttribute('role', 'status');
    toast.setAttribute('aria-live', 'polite');
    const text = document.createElement('span');
    text.textContent = message;
    toast.append(text);
    if (undo) {
        const button = document.createElement('button');
        button.type = 'button';
        button.textContent = 'Urungkan';
        button.addEventListener('click', undo, { once: true });
        toast.append(button);
    }
    panel.append(toast);
    return toast;
};
const commentUpdateReplyToggle = (panel, rootId, count) => {
    if (!rootId) return;
    const toggle = panel?.querySelector('.comment-toggle[aria-controls="replies-' + rootId + '"]');
    const replies = panel?.querySelector('#replies-' + rootId);
    if (!toggle) return;
    if (!count) {
        toggle.remove();
        replies?.remove();
        return;
    }
    toggle.querySelector('span:last-child').textContent = ' Lihat ' + count + ' balasan lainnya';
};
const clearReplyIfDeleted = (panel, ids) => {
    const form = panel?.querySelector('.comment-form');
    if (!form || !ids.some((id) => String(id) === String(form._replyTo?.rootId))) return;
    form.querySelector('.reply-cancel')?.click();
};
const commentInsertRestored = (panel, html) => {
    const list = panel?.querySelector('.post-comments-list');
    if (!list || !html) return;
    const holder = document.createElement('div');
    holder.innerHTML = html.trim();
    const root = holder.querySelector(':scope > .cm-item');
    if (!root) return;
    if (root.classList.contains('comment-item--reply')) {
        const replies = list.querySelector('#replies-' + root.dataset.rootId);
        if (replies) {
            const beforeReply = [...replies.querySelectorAll(':scope > .cm-item')]
                .find((item) => item.dataset.createdAt > root.dataset.createdAt);
            replies.insertBefore(root, beforeReply || null);
            replies.hidden = false;
            commentEmptyState(list);
            refreshRelativeTimes();
        }
        return;
    }
    const rootId = root.dataset.commentId;
    const toggle = holder.querySelector(':scope > .comment-toggle[aria-controls="replies-' + rootId + '"]');
    const replies = holder.querySelector(':scope > #replies-' + rootId);
    if (list.querySelector('[data-comment-id="' + rootId + '"]')) return;
    const before = [...list.querySelectorAll(':scope > .cm-item:not(.comment-item--reply)')]
        .find((item) => item.dataset.createdAt > root.dataset.createdAt);
    [root, toggle, replies].filter(Boolean).forEach((node) => before ? list.insertBefore(node, before) : list.append(node));
    commentEmptyState(list);
    refreshRelativeTimes();
};
const animateCommentRemoval = (nodes) => {
    const targets = nodes.filter(Boolean);
    targets.forEach((node) => {
        node.classList.add('cm-item--removing');
        if (!reducedMotion) {
            node.style.height = String(node.offsetHeight) + 'px';
            requestAnimationFrame(() => {
                node.style.height = '0px';
                node.style.opacity = '0';
            });
        }
    });
    window.setTimeout(() => targets.forEach((node) => node.remove()), reducedMotion ? 0 : 210);
};
const deleteComment = async (item, trigger) => {
    const panel = commentPanelFor(item);
    const list = panel?.querySelector('.post-comments-list');
    const id = item.dataset.commentId;
    const originalHtml = item.outerHTML;
    const replyToggle = item.classList.contains('comment-item--reply')
        ? null
        : panel?.querySelector('.comment-toggle[aria-controls="replies-' + id + '"]');
    const replyGroup = item.classList.contains('comment-item--reply')
        ? null
        : panel?.querySelector('#replies-' + id);
    const originalToggleHtml = replyToggle?.outerHTML || '';
    const originalGroupHtml = replyGroup?.outerHTML || '';
    const originalNext = replyGroup?.nextElementSibling || replyToggle?.nextElementSibling || item.nextElementSibling;
    closeAllCommentMenus(false);
    animateCommentRemoval([item, replyToggle, replyGroup]);
    try {
        const response = await fetch('/comments/' + encodeURIComponent(id), {
            method: 'DELETE',
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': commentCsrf() },
        });
        if (!response.ok) throw new Error(response.status === 403 ? 'Anda tidak berhak menghapus komentar ini.' : 'Komentar gagal dihapus.');
        const data = await response.json();
        animateCommentRemoval(data.removed_ids.map((removedId) => panel?.querySelector('[data-comment-id="' + removedId + '"]')).filter(Boolean));
        window.setTimeout(() => commentEmptyState(list), reducedMotion ? 0 : 220);
        replyToggle?.remove();
        replyGroup?.remove();
        clearReplyIfDeleted(panel, data.removed_ids);
        commentUpdateReplyToggle(panel, data.parent_id, data.replies_left);
        commentCountFor(panel, data.total);
        commentEmptyState(list);
        let undoDone = false;
        const toast = commentToast(panel, 'Komentar dihapus', async () => {
            if (undoDone) return;
            undoDone = true;
            try {
                const restoreResponse = await fetch('/comments/' + encodeURIComponent(id) + '/restore', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': commentCsrf() },
                    body: JSON.stringify({ undo_token: data.undo_token }),
                });
                if (!restoreResponse.ok) throw new Error('Urungkan sudah kedaluwarsa.');
                const restored = await restoreResponse.json();
                commentInsertRestored(panel, restored.html);
                commentCountFor(panel, restored.total);
                toast.remove();
            } catch (error) {
                toast.classList.add('is-error');
                toast.querySelector('span').textContent = error.message;
                toast.querySelector('button')?.remove();
            }
        });
        window.setTimeout(() => toast?.remove(), data.undo_ttl * 1000);
    } catch (error) {
        if (list && !list.querySelector('[data-comment-id="' + id + '"]')) {
            const holder = document.createElement('div');
            holder.innerHTML = originalHtml + originalToggleHtml + originalGroupHtml;
            [...holder.children].forEach((node) => list.insertBefore(
                node,
                originalNext && originalNext.parentElement === list ? originalNext : null,
            ));
        }
        commentEmptyState(list);
        commentToast(panel, error.message || 'Komentar gagal dihapus.');
        window.setTimeout(() => panel?.querySelector('.cm-delete-toast')?.remove(), 2500);
    }
    trigger?.focus({ preventScroll: true });
};
const openCommentMenu = (item, trigger) => {
    if (!item?.dataset.canDelete || !trigger) return;
    const currentMenu = document.querySelector('.cm-menu');
    if (currentMenu?._trigger === trigger) {
        commentMenuClose(currentMenu, true);
        return;
    }
    closeAllCommentMenus(false);
    item.classList.add('is-selected');
    const menu = document.createElement('div');
    menu.className = 'cm-menu';
    menu.setAttribute('role', 'menu');
    const deleteButton = document.createElement('button');
    deleteButton.type = 'button';
    deleteButton.setAttribute('role', 'menuitem');
    deleteButton.innerHTML = '<span aria-hidden="true">🗑</span><span>Hapus</span>';
    menu.append(deleteButton);
    menu._trigger = trigger;
    const menuHost = window.matchMedia('(max-width: 767px)').matches
        ? document.body
        : item.closest('.post-comments-panel');
    menuHost?.append(menu);
    const rect = trigger.getBoundingClientRect();
    const menuRect = menu.getBoundingClientRect();
    const panelRect = item.closest('.post-comments-panel').getBoundingClientRect();
    const listRect = item.closest('.post-comments-panel').querySelector('.post-comments-list')?.getBoundingClientRect() || panelRect;
    const left = Math.min(Math.max(panelRect.left + 8, rect.right - menuRect.width), panelRect.right - menuRect.width - 8);
    const below = rect.bottom + 4;
    const above = rect.top - menuRect.height - 4;
    const top = below + menuRect.height <= listRect.bottom - 8
        ? below
        : Math.max(listRect.top + 8, above);
    menu.style.position = 'fixed';
    menu.style.left = Math.max(8, left) + 'px';
    menu.style.top = Math.max(8, top) + 'px';
    trigger.setAttribute('aria-expanded', 'true');
    deleteButton.addEventListener('click', () => deleteComment(item, trigger), { once: true });
    deleteButton.focus();
};

document.addEventListener('touchstart', (event) => {
    const item = event.target.closest('.cm-item[data-can-delete]');
    if (!item || event.touches.length !== 1) return;
    const touch = event.touches[0];
    cancelCommentLongPress();
    commentLongPress = {
        item,
        x: touch.clientX,
        y: touch.clientY,
        timer: window.setTimeout(() => {
            navigator.vibrate?.(10);
            openCommentMenu(item, item.querySelector('.cm-more'));
            commentLongPress = null;
        }, 500),
    };
}, { passive: true });
document.addEventListener('touchmove', (event) => {
    if (!commentLongPress || event.touches.length !== 1) return;
    const touch = event.touches[0];
    if (Math.hypot(touch.clientX - commentLongPress.x, touch.clientY - commentLongPress.y) > 8) cancelCommentLongPress();
}, { passive: true });
['touchend', 'touchcancel'].forEach((name) => document.addEventListener(name, cancelCommentLongPress, { passive: true }));
document.addEventListener('contextmenu', (event) => {
    if (event.target.closest('.cm-item')) event.preventDefault();
});
document.addEventListener('click', (event) => {
    const trigger = event.target.closest('.cm-more');
    if (trigger) {
        event.preventDefault();
        event.stopPropagation();
        openCommentMenu(trigger.closest('.cm-item'), trigger);
        return;
    }
    if (!event.target.closest('.cm-menu')) closeAllCommentMenus(true);
});
document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') closeAllCommentMenus(true);
});
document.querySelectorAll('.post-comments-list').forEach((list) => {
    list.addEventListener('scroll', () => closeAllCommentMenus(true), { passive: true });
    commentEmptyState(list);
});

document.querySelectorAll('form[enctype="multipart/form-data"]').forEach((form) => {
    const input = form.querySelector('input[type="file"]');
    if (!input) return;

    form.addEventListener('submit', async (event) => {
        const file = input.files?.[0];
        if (!file || !file.type.startsWith('image/')) return;

        event.preventDefault();

        try {
            const bitmap = await createImageBitmap(file);
            const maxSide = input.name === 'photo' ? 800 : 1600;
            const scale = Math.min(1, maxSide / Math.max(bitmap.width, bitmap.height));
            const canvas = document.createElement('canvas');
            canvas.width = Math.max(1, Math.round(bitmap.width * scale));
            canvas.height = Math.max(1, Math.round(bitmap.height * scale));
            canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);
            const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/webp', 0.82));

            const maxUploadBytes = 5 * 1024 * 1024;
            if (blob && blob.size <= maxUploadBytes) {
                const transfer = new DataTransfer();
                transfer.items.add(new File([blob], `${input.name}.webp`, { type: 'image/webp' }));
                input.files = transfer.files;
            }
        } catch (_) {
            // Server validation remains the fallback when browser decoding is unavailable.
        }

        form.submit();
    }, { once: true });
});

document.querySelectorAll('input[type="file"][name="photo"]').forEach((input) => {
    input.addEventListener('change', () => {
        const file = input.files?.[0];
        const frame = input.closest('.profile-photo-frame');
        if (!file || !file.type.startsWith('image/') || !frame) return;

        const avatar = frame.querySelector('.profile-avatar');
        const previewUrl = URL.createObjectURL(file);
        const preview = document.createElement('img');
        preview.className = 'avatar profile-avatar is-preview';
        preview.src = previewUrl;
        preview.alt = 'Preview foto profil';

        avatar?.replaceWith(preview);
    });
});

// Managed post gallery interactions. Kept scoped so comments and other pages are untouched.
document.querySelectorAll('.posts-page').forEach((page) => {
    const closePostMenus = (restoreFocus = false) => {
        document.querySelectorAll('.tile-menu:not([hidden])').forEach((menu) => {
            const trigger = menu._trigger || menu.previousElementSibling;
            menu.hidden = true;
            trigger?.setAttribute('aria-expanded', 'false');
            if (restoreFocus) trigger?.focus({ preventScroll: true });
            if (menu._originalParent) {
                menu._originalParent.insertBefore(menu, menu._originalNextSibling);
                menu._originalParent = null;
                menu._originalNextSibling = null;
                menu.style.cssText = '';
            }
        });
    };
    const openPostDialog = (dialogId) => {
        const dialog = document.getElementById(dialogId);
        if (!dialog) return;
        closePostMenus(false);
        if (typeof dialog.showModal === 'function') dialog.showModal();
        else dialog.setAttribute('open', '');
        dialog.querySelector('input, textarea')?.focus({ preventScroll: true });
    };
    const closePostDialog = (dialog) => {
        if (dialog?.open) dialog.close();
        else dialog?.removeAttribute('open');
    };
    const postDialogs = [...document.querySelectorAll('.post-manage-dialog, .post-delete-dialog')];
    const resetPostDialogs = () => postDialogs.forEach((dialog) => closePostDialog(dialog));
    resetPostDialogs();
    window.addEventListener('pageshow', resetPostDialogs);
    postDialogs.forEach((dialog) => {
        dialog.querySelector('[data-post-dialog-close]')?.addEventListener('click', (event) => {
            event.preventDefault();
            event.stopPropagation();
            closePostDialog(dialog);
        });
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) closePostDialog(dialog);
        });
        dialog.addEventListener('cancel', () => closePostDialog(dialog));
    });
    const showImagePreview = (input, file) => {
        const zone = input.closest('.upload-zone');
        const preview = zone?.querySelector('.upload-preview');
        const placeholder = zone?.querySelector('.upload-placeholder');
        const change = zone?.querySelector('.upload-change');
        if (!zone || !preview || !file) return;
        if (preview.dataset.objectUrl) URL.revokeObjectURL(preview.dataset.objectUrl);
        const url = URL.createObjectURL(file);
        preview.dataset.objectUrl = url;
        preview.src = url;
        preview.hidden = false;
        if (placeholder) placeholder.hidden = true;
        if (change) change.hidden = false;
    };
    const setDroppedFile = (input, file) => {
        if (!file) return;
        const transfer = new DataTransfer();
        transfer.items.add(file);
        input.files = transfer.files;
        input.dispatchEvent(new Event('change', { bubbles: true }));
    };

    page.addEventListener('click', (event) => {
        const more = event.target.closest('.tile-more');
        if (more) {
            event.preventDefault();
            event.stopPropagation();
            const menu = more.nextElementSibling;
            const isOpen = menu && !menu.hidden;
            closePostMenus(false);
            if (menu) {
                menu.hidden = isOpen;
                more.setAttribute('aria-expanded', String(!isOpen));
                if (!isOpen && window.matchMedia('(max-width: 767px)').matches) {
                    menu._trigger = more;
                    menu._originalParent = more.closest('.tile');
                    menu._originalNextSibling = menu.nextSibling;
                    document.body.append(menu);
                    menu.hidden = false;
                    menu.style.position = 'fixed';
                    menu.style.zIndex = '920';
                    const triggerRect = more.getBoundingClientRect();
                    const menuRect = menu.getBoundingClientRect();
                    const left = Math.max(8, Math.min(window.innerWidth - menuRect.width - 8, triggerRect.right - menuRect.width));
                    const below = triggerRect.bottom + 6;
                    const top = below + menuRect.height <= window.innerHeight - 8
                        ? below
                        : Math.max(8, triggerRect.top - menuRect.height - 6);
                    menu.style.left = left + 'px';
                    menu.style.top = top + 'px';
                }
                if (!isOpen) menu.querySelector('[role="menuitem"]')?.focus();
            }
            return;
        }

        if (event.target.closest('.tile-comment-link')) return;
        const mobileTile = event.target.closest('[data-post-tile]');
        if (mobileTile
            && window.matchMedia('(max-width: 767px)').matches
            && mobileTile.dataset.postUrl
            && !event.target.closest('.tile-more, .tile-menu')) {
            event.preventDefault();
            event.stopPropagation();
            window.location.assign(mobileTile.dataset.postUrl);
            return;
        }

        const deleteTrigger = event.target.closest('[data-post-delete-dialog]');
        if (deleteTrigger) {
            event.preventDefault();
            event.stopPropagation();
            closePostMenus(false);
            openPostDialog(deleteTrigger.dataset.postDeleteDialog);
            return;
        }

        const dialogTrigger = event.target.closest('[data-post-dialog-open]');
        if (dialogTrigger) {
            event.preventDefault();
            event.stopPropagation();
            openPostDialog(dialogTrigger.dataset.postDialogOpen);
            return;
        }

        if (event.target.closest('.tile-menu')) return;

        const tile = event.target.closest('[data-post-tile]');
        if (tile) {
            if (window.matchMedia('(max-width: 767px)').matches && tile.dataset.postUrl) {
                window.location.assign(tile.dataset.postUrl);
            } else {
                openPostDialog(tile.dataset.postDialogOpen);
            }
        }
    });

    page.addEventListener('keydown', (event) => {
        if (!['Enter', ' '].includes(event.key)) return;
        const tile = event.target.closest('[data-post-tile]');
        if (!tile || event.target.closest('button, a, form')) return;
        event.preventDefault();
        if (window.matchMedia('(max-width: 767px)').matches && tile.dataset.postUrl) {
            window.location.assign(tile.dataset.postUrl);
        } else {
            openPostDialog(tile.dataset.postDialogOpen);
        }
    });

    document.addEventListener('click', (event) => {
        const close = event.target.closest('.post-manage-dialog [data-post-dialog-close], .post-delete-dialog [data-post-dialog-close]');
        if (close) {
            closePostDialog(close.closest('dialog'));
            return;
        }
        const dialog = event.target.closest('dialog.post-manage-dialog, dialog.post-delete-dialog');
        if (dialog && event.target === dialog) closePostDialog(dialog);
        if (!event.target.closest('.tile') && !event.target.closest('.tile-menu')) closePostMenus(true);
    });
    document.addEventListener('click', (event) => {
        if (!page.contains(event.target)) {
            const menuDialogTrigger = event.target.closest('.tile-menu [data-post-dialog-open]');
            if (menuDialogTrigger) {
                event.preventDefault();
                closePostMenus(false);
                openPostDialog(menuDialogTrigger.dataset.postDialogOpen);
                return;
            }
            const menuDeleteTrigger = event.target.closest('.tile-menu [data-post-delete-dialog]');
            if (menuDeleteTrigger) {
                event.preventDefault();
                closePostMenus(false);
                openPostDialog(menuDeleteTrigger.dataset.postDeleteDialog);
                return;
            }
        }
        if (!page.contains(event.target)) closePostMenus(true);
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') closePostMenus(true);
    });
    window.addEventListener('scroll', () => {
        if (window.matchMedia('(max-width: 767px)').matches) closePostMenus(true);
    }, { passive: true });

    document.querySelectorAll('.post-manage-dialog [data-post-image-input]').forEach((input) => {
        input.addEventListener('change', () => showImagePreview(input, input.files?.[0]));
        const zone = input.closest('.upload-zone');
        zone?.addEventListener('dragover', (event) => {
            event.preventDefault();
            zone.classList.add('drag-over');
        });
        zone?.addEventListener('dragleave', () => zone.classList.remove('drag-over'));
        zone?.addEventListener('drop', (event) => {
            event.preventDefault();
            zone.classList.remove('drag-over');
            setDroppedFile(input, event.dataTransfer?.files?.[0]);
        });
    });
});

const postWithCommentsOpen = document.querySelector('.mobile-post-feed-page[data-open-comments="true"]');
if (postWithCommentsOpen) {
    const selectedPost = postWithCommentsOpen.dataset.selectedPost;
    window.requestAnimationFrame(() => {
        document.querySelector('#single-post-' + selectedPost + ' [data-post-comments]')?.click();
    });
}

document.querySelectorAll('.single-post-page').forEach((page) => {
    const closeOwnerDialogs = (dialog) => {
        if (dialog?.open) dialog.close();
        else dialog?.removeAttribute('open');
    };
    page.addEventListener('click', (event) => {
        const more = event.target.closest('.single-post-more');
        if (more) {
            event.preventDefault();
            event.stopPropagation();
            const menu = more.nextElementSibling;
            const open = menu && !menu.hidden;
            page.querySelectorAll('.single-post-more-menu:not([hidden])').forEach((other) => {
                other.hidden = true;
                other.previousElementSibling?.setAttribute('aria-expanded', 'false');
            });
            if (menu) {
                menu.hidden = open;
                more.setAttribute('aria-expanded', String(!open));
            }
            return;
        }
        const edit = event.target.closest('[data-post-owner-edit]');
        const remove = event.target.closest('[data-post-owner-delete]');
        if (edit || remove) {
            event.preventDefault();
            page.querySelectorAll('.single-post-more-menu').forEach((menu) => menu.hidden = true);
            closeOwnerDialogs(document.getElementById((edit || remove).dataset.postOwnerEdit || (edit || remove).dataset.postOwnerDelete));
            const dialog = document.getElementById((edit || remove).dataset.postOwnerEdit || (edit || remove).dataset.postOwnerDelete);
            if (dialog?.showModal) dialog.showModal();
            else dialog?.setAttribute('open', '');
            return;
        }
        const close = event.target.closest('[data-owner-dialog-close]');
        if (close) {
            closeOwnerDialogs(close.closest('dialog'));
            return;
        }
        const dialog = event.target.closest('dialog.post-owner-action-dialog, dialog.post-delete-dialog');
        if (dialog && event.target === dialog) closeOwnerDialogs(dialog);
        if (!event.target.closest('.single-post-more-menu')) {
            page.querySelectorAll('.single-post-more-menu:not([hidden])').forEach((menu) => {
                menu.hidden = true;
                menu.previousElementSibling?.setAttribute('aria-expanded', 'false');
            });
        }
    });
});


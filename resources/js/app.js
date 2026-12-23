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
        if (window.matchMedia('(max-width: 650px)').matches) {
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

document.querySelectorAll('.comment-form').forEach((form) => {
    const input = form.querySelector('input[name="body"]');
    const button = form.querySelector('button[type="submit"]');
    const list = form.closest('.post-comments-panel')?.querySelector('.post-comments-list');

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
            item.append(avatar, content);
            list.prepend(item);
            const count = form.closest('.post-comments-panel')?.querySelector('.comments-summary span');
            if (count) {
                const nextCount = Number(count.textContent || 0) + 1;
                count.textContent = String(nextCount);
                const dialog = form.closest('.post-preview-dialog');
                const cardCount = dialog
                    ? document.querySelector(`[data-post-comments="${dialog.id}"] span`)
                    : null;
                if (cardCount) cardCount.textContent = String(nextCount);
            }
            input.value = '';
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

document.querySelectorAll('[data-post-preview], [data-post-comments]').forEach((trigger) => {
    trigger.addEventListener('pointerdown', (event) => {
        if (window.matchMedia('(max-width: 650px)').matches
            && trigger.dataset.postPreview
            && !trigger.dataset.postComments) {
            event.stopPropagation();
        }
    });
    trigger.addEventListener('click', (event) => {
        if (window.matchMedia('(max-width: 650px)').matches && trigger.hasAttribute('data-post-image-trigger')) return;
        if (window.matchMedia('(max-width: 650px)').matches
            && trigger.dataset.postPreview
            && !trigger.dataset.postComments) {
            event.stopPropagation();
            if (trigger.dataset.postUrl) window.location.assign(trigger.dataset.postUrl);
            return;
        }

        const dialog = document.getElementById(trigger.dataset.postPreview || trigger.dataset.postComments);
        if (!dialog) return;
        dialog.classList.remove('is-closing');
        if (window.matchMedia('(max-width: 650px)').matches) {
            dialog.setAttribute('open', '');
        } else if (typeof dialog.showModal === 'function') {
            dialog.showModal();
        } else {
            dialog.setAttribute('open', '');
        }
        if (trigger.dataset.postComments) dialog.classList.add('comments-open');
        if (window.matchMedia('(max-width: 650px)').matches) {
            document.documentElement.classList.add('mobile-comments-open');
            document.body.classList.add('mobile-comments-open');
        }
        window.requestAnimationFrame(() => dialog.classList.add('is-visible'));
    });
});

document.querySelectorAll('.mobile-post-owner, .comment-user-link').forEach((profileLink) => {
    profileLink.addEventListener('pointerdown', (event) => event.stopPropagation());
    profileLink.addEventListener('click', (event) => event.stopPropagation());
});

document.querySelectorAll('.post-preview-dialog').forEach((dialog) => {
    let closeTimer;
    const closeDialog = () => {
        if (!window.matchMedia('(max-width: 650px)').matches) {
            dialog.close();
            return;
        }

        window.clearTimeout(closeTimer);
        dialog.classList.remove('is-visible');
        dialog.classList.add('is-closing');
        document.documentElement.classList.remove('mobile-comments-open');
        document.body.classList.remove('mobile-comments-open');
        closeTimer = window.setTimeout(() => {
            if (dialog.open) dialog.close();
            dialog.classList.remove('is-closing', 'comments-open');
            document.documentElement.classList.remove('mobile-comments-open');
            document.body.classList.remove('mobile-comments-open');
        }, 450);
    };

    dialog.addEventListener('close', () => {
        window.clearTimeout(closeTimer);
        dialog.classList.remove('is-visible', 'is-closing', 'comments-open');
        document.documentElement.classList.remove('mobile-comments-open');
        document.body.classList.remove('mobile-comments-open');
    });

    dialog.querySelector('.post-preview-close')?.addEventListener('click', closeDialog);
    document.querySelector('.mobile-post-feed-page>.single-post-topbar')?.addEventListener('click', (event) => {
        if (!dialog.open || !window.matchMedia('(max-width: 650px)').matches) return;
        event.preventDefault();
        event.stopPropagation();
        closeDialog();
    });
    document.addEventListener('click', (event) => {
        if (!dialog.open || !window.matchMedia('(max-width: 650px)').matches) return;
        const panel = dialog.querySelector('.post-comments-panel');
        if (panel && !panel.contains(event.target)) closeDialog();
    }, true);
    dialog.addEventListener('click', (event) => {
        const shell = dialog.querySelector('.post-preview-shell');
        const image = shell?.querySelector(':scope > img');
        if (event.target === dialog || event.target === shell || event.target === image) closeDialog();
    });

    let touchStartY = 0;
    dialog.addEventListener('touchstart', (event) => {
        if (window.matchMedia('(max-width: 650px)').matches) touchStartY = event.touches[0].clientY;
    }, { passive: true });
    dialog.addEventListener('touchend', (event) => {
        if (!window.matchMedia('(max-width: 650px)').matches || !touchStartY) return;
        const distance = event.changedTouches[0].clientY - touchStartY;
        touchStartY = 0;
        if (distance > 80) closeDialog();
    }, { passive: true });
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
document.addEventListener('focusin', syncCommentKeyboardViewport);
document.addEventListener('focusin', () => syncCommentKeyboardViewport(true));
document.addEventListener('focusout', () => window.setTimeout(syncCommentKeyboardViewport, 100));

const observer = new IntersectionObserver(
    (entries) => entries.forEach((entry) => entry.target.classList.toggle('is-visible', entry.isIntersecting)),
    { threshold: 0.1 }
);
document.querySelectorAll('[data-stopmotion]').forEach((scene) => observer.observe(scene));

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

            if (blob && blob.size <= 2 * 1024 * 1024) {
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

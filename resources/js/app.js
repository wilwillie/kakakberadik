import './bootstrap';
import Alpine from 'alpinejs';
import '../css/app.css';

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
    const isIconAction = button.classList.contains('icon-button') || button.classList.contains('nav-action');
    const loadingText = form.dataset.loadingText || 'Menyimpan...';
    button.innerHTML = isIconAction
        ? '<span class="button-spinner" aria-hidden="true"></span>'
        : `<span class="button-spinner" aria-hidden="true"></span><span>${loadingText}</span>`;
}

document.querySelectorAll('form').forEach((form) => {
    form.addEventListener('submit', () => {
        sessionStorage.setItem(scrollStorageKey, String(window.scrollY));
        setLoadingState(form);
    });
    form.addEventListener('invalid', (event) => {
        event.target.classList.add('has-error');
        window.setTimeout(() => event.target.classList.remove('has-error'), 350);
    }, true);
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

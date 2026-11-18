import Alpine from 'alpinejs';
import productPhotoCropper from './product-photo-cropper';

Alpine.data('productPhotoCropper', productPhotoCropper);

const THEME_KEY = 'tonzki_theme';
const ACCENT_KEY = 'tonzki_accent';
const DEFAULT_THEME = 'light';
const DEFAULT_ACCENT = 'blue';

const THEMES = ['light', 'dark', 'eye-care', 'system'];
const ACCENTS = [
    // Blue and Racing Red come from the Tonzki logo; 'rose' keeps its id so saved prefs still match
    { id: 'blue',    label: 'Tonzki Blue', swatch: '#1460f0' },
    { id: 'rose',    label: 'Racing Red',  swatch: '#d4121e' },
    { id: 'emerald', label: 'Emerald',     swatch: '#047857' },
    { id: 'violet',  label: 'Violet',      swatch: '#7c3aed' },
    { id: 'amber',   label: 'Amber',       swatch: '#b45309' },
];

const systemDark = window.matchMedia('(prefers-color-scheme: dark)');

// Theme Manager — Alpine.js global data component
// Modes: 'light', 'dark', 'eye-care', 'system' (follows OS)
// Accents: see ACCENTS above; combine with any mode.
Alpine.data('themeManager', () => ({
    theme: THEMES.includes(localStorage.getItem(THEME_KEY)) ? localStorage.getItem(THEME_KEY) : DEFAULT_THEME,
    accent: ACCENTS.some(a => a.id === localStorage.getItem(ACCENT_KEY)) ? localStorage.getItem(ACCENT_KEY) : DEFAULT_ACCENT,
    accents: ACCENTS,

    init() {
        this.apply();

        // Follow the OS setting live while in "system" mode
        systemDark.addEventListener('change', () => {
            if (this.theme === 'system') this.apply();
        });
    },

    get resolvedTheme() {
        if (this.theme === 'system') {
            return systemDark.matches ? 'dark' : 'light';
        }
        return this.theme;
    },

    apply() {
        localStorage.setItem(THEME_KEY, this.theme);
        localStorage.setItem(ACCENT_KEY, this.accent);
        document.documentElement.setAttribute('data-theme', this.resolvedTheme);
        document.documentElement.setAttribute('data-accent', this.accent);
        window.dispatchEvent(new CustomEvent('theme-changed', {
            detail: { theme: this.theme, resolved: this.resolvedTheme, accent: this.accent },
        }));
    },

    // save = false only previews; a form saves it instead (the Settings page)
    setTheme(newTheme, save = true) {
        if (!THEMES.includes(newTheme)) return;
        this.theme = newTheme;
        this.apply();
        if (save) this.persist({ theme: newTheme });
    },

    setAccent(newAccent, save = true) {
        if (!ACCENTS.some(a => a.id === newAccent)) return;
        this.accent = newAccent;
        this.apply();
        if (save) this.persist({ accent: newAccent });
    },

    // Cycle through the three explicit modes (used by the guest layout toggle)
    cycleTheme() {
        const order = ['light', 'dark', 'eye-care'];
        const idx = order.indexOf(this.theme); // -1 for 'system' → wraps to 'light'
        this.setTheme(order[(idx + 1) % order.length]);
    },

    // Save to the user's account when signed in. Fire-and-forget.
    persist(payload) {
        if (!window.__authUser) return;
        const token = document.querySelector('meta[name="csrf-token"]')?.content;
        fetch('/profile/appearance', {
            method: 'PATCH',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': token ?? '',
            },
            body: JSON.stringify(payload),
            credentials: 'same-origin',
        }).catch(() => {});
    },

    get isLight() {
        return this.theme === 'light';
    },

    get isDark() {
        return this.theme === 'dark';
    },

    get isEyeCare() {
        return this.theme === 'eye-care';
    },

    get isSystem() {
        return this.theme === 'system';
    },

    get themeLabel() {
        const labels = { 'light': 'Light', 'dark': 'Dark', 'eye-care': 'Eye Care', 'system': 'System' };
        return labels[this.theme] || 'Light';
    },

    get themeIcon() {
        // Which icon to show in the picker button
        return this.theme;
    }
}));

// Header bell. Alerts are worked out on the server; this remembers which ones the
// user has seen or deleted (per user, in this browser). An alert's key changes
// when its situation changes, e.g. stock drops again, so it comes back as unread.
Alpine.data('notificationBell', (keys, userId) => ({
    open: false,
    seen: [],
    deleted: [],
    seenKey: `tonzki_seen_notifications_${userId}`,
    deletedKey: `tonzki_deleted_notifications_${userId}`,

    init() {
        this.seen = this.load(this.seenKey);
        this.deleted = this.load(this.deletedKey);
    },

    get visible() {
        return keys.filter((key) => !this.deleted.includes(key));
    },

    get visibleCount() {
        return this.visible.length;
    },

    get unreadCount() {
        return this.visible.filter((key) => !this.seen.includes(key)).length;
    },

    get readCount() {
        return this.visibleCount - this.unreadCount;
    },

    isUnread(key) {
        return !this.seen.includes(key);
    },

    isDeleted(key) {
        return this.deleted.includes(key);
    },

    toggle() {
        this.open = !this.open;
    },

    markRead(key) {
        if (!this.seen.includes(key)) this.seen = this.store(this.seenKey, [...this.seen, key]);
    },

    markAllRead() {
        this.seen = this.store(this.seenKey, [...keys]);
    },

    // Deleting one alert is deliberate, so it goes even if it hasn't been read
    remove(key) {
        this.markRead(key);
        this.deleted = this.store(this.deletedKey, [...this.deleted, key]);
    },

    // Delete all keeps unread alerts, so nothing gets cleared before it's seen
    deleteAllRead() {
        const read = this.visible.filter((key) => this.seen.includes(key));
        this.deleted = this.store(this.deletedKey, [...this.deleted, ...read]);
    },

    load(storageKey) {
        try {
            return JSON.parse(localStorage.getItem(storageKey) || '[]');
        } catch {
            return [];
        }
    },

    // Only keep keys for alerts that still exist, so the lists never grow forever
    store(storageKey, list) {
        const kept = [...new Set(list)].filter((key) => keys.includes(key));
        try {
            localStorage.setItem(storageKey, JSON.stringify(kept));
        } catch {}
        return kept;
    },
}));

// ------------------------------------------------------------------
// Loading screen (first load of the session) + page-transition bar
// ------------------------------------------------------------------

const SPLASH_MIN_MS = 600;   // long enough to read as intentional, not a glitch
const SPLASH_MAX_MS = 4000;  // never let a slow asset trap the user behind it
let splashDone = false;

function hideSplash() {
    if (splashDone) return;
    splashDone = true;

    const root = document.documentElement;
    if (!root.hasAttribute('data-splash')) return;

    const wait = Math.max(0, SPLASH_MIN_MS - performance.now());
    setTimeout(() => {
        document.getElementById('app-splash')?.classList.add('is-hidden');
        try { sessionStorage.setItem('tonzki_splash_seen', '1'); } catch (e) {}
        setTimeout(() => root.removeAttribute('data-splash'), 400);
    }, wait);
}

if (document.readyState === 'complete') {
    hideSplash();
} else {
    window.addEventListener('load', hideSplash, { once: true });
}
setTimeout(hideSplash, SPLASH_MAX_MS);

const progressBar = document.getElementById('page-progress');
let progressTrickle = null;
let progressSafety = null;

function startProgress() {
    if (!progressBar) return;
    clearInterval(progressTrickle);
    clearTimeout(progressSafety);

    let width = 0;
    progressBar.style.width = '0%';
    progressBar.classList.add('is-active');
    requestAnimationFrame(() => {
        width = 25;
        progressBar.style.width = width + '%';
    });

    // Ease toward 90% — the real finish is the next page replacing this one.
    progressTrickle = setInterval(() => {
        width += (90 - width) * 0.1;
        progressBar.style.width = width + '%';
    }, 300);

    // If the page never unloads (e.g. a file download), don't leave the bar hanging.
    progressSafety = setTimeout(stopProgress, 10000);
}

function stopProgress() {
    if (!progressBar) return;
    clearInterval(progressTrickle);
    clearTimeout(progressSafety);
    progressBar.style.width = '100%';
    setTimeout(() => {
        progressBar.classList.remove('is-active');
        setTimeout(() => { progressBar.style.width = '0%'; }, 300);
    }, 200);
}

// Same-origin link clicks that will actually navigate this tab
document.addEventListener('click', (e) => {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;

    const link = e.target.closest('a[href]');
    if (!link) return;
    if ((link.target && link.target !== '_self') || link.hasAttribute('download') || 'noLoader' in link.dataset) return;

    const url = new URL(link.href, window.location.href);
    if (!/^https?:$/.test(url.protocol) || url.origin !== window.location.origin) return; // mailto:, tel:, external
    if (url.pathname === window.location.pathname && url.search === window.location.search && url.hash) return; // in-page anchor

    startProgress();
});

// Form submits — runs after inline handlers, so a cancelled confirm() is respected
document.addEventListener('submit', (e) => {
    if (e.defaultPrevented) return;
    const form = e.target;
    if ('noLoader' in form.dataset || (form.target && form.target !== '_self')) return;
    startProgress();
});

// Back/forward cache restores the old page as-is; reset both loaders
window.addEventListener('pageshow', (e) => {
    if (e.persisted) {
        stopProgress();
        hideSplash();
    }
});

// ------------------------------------------------------------------
// In-place filters: links and GET forms marked data-in-place fetch the next page
// and swap <main>'s content instead of reloading, so there's no flash and the
// scroll position stays put. Pages re-draw anything script-built (charts) on the
// 'page-swapped' event. Any failure falls back to a normal navigation.
// ------------------------------------------------------------------

let swappedHistory = false;

async function swapTo(url, { push = true } = {}) {
    const main = document.querySelector('main');
    if (!main) return (window.location.href = url);

    try {
        const response = await fetch(url, { headers: { Accept: 'text/html' }, credentials: 'same-origin' });
        if (!response.ok || response.redirected) throw new Error('swap failed');

        const next = new DOMParser().parseFromString(await response.text(), 'text/html').querySelector('main');
        if (!next) throw new Error('no main');

        const top = main.scrollTop;
        main.innerHTML = next.innerHTML;
        main.scrollTop = top;

        if (push) {
            swappedHistory = true;
            history.pushState({ inPlace: true }, '', url);
        }
        window.dispatchEvent(new CustomEvent('page-swapped'));
    } catch {
        window.location.href = url;
    }
}

// Capture phase, so this runs before the page-progress listeners and they see defaultPrevented
document.addEventListener('click', (e) => {
    if (e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    const link = e.target.closest('a[data-in-place]');
    if (!link) return;
    e.preventDefault();
    swapTo(link.href);
}, true);

document.addEventListener('submit', (e) => {
    const form = e.target;
    if (!form.matches('form[data-in-place]') || form.method.toLowerCase() !== 'get') return;
    e.preventDefault();
    const url = new URL(form.action, window.location.href);
    url.search = new URLSearchParams(new FormData(form)).toString();
    swapTo(url.toString());
}, true);

// Dropdowns whose option values are URLs (e.g. quick date ranges): go there on change
document.addEventListener('change', (e) => {
    const select = e.target;
    if (!select.matches('select[data-navigate]') || !select.value) return;
    if (select.hasAttribute('data-in-place')) {
        swapTo(select.value);
    } else {
        startProgress();
        window.location.href = select.value;
    }
});

// Back/forward through in-place filters
window.addEventListener('popstate', () => {
    if (swappedHistory) swapTo(window.location.href, { push: false });
});

// Chart.js, loaded on demand so only pages with charts download it
window.loadChart = () => import('chart.js/auto').then((module) => module.default);

window.Alpine = Alpine;

Alpine.start();

import Alpine from 'alpinejs';

const THEME_KEY = 'tonzki_theme';
const ACCENT_KEY = 'tonzki_accent';
const DEFAULT_THEME = 'light';
const DEFAULT_ACCENT = 'blue';

const THEMES = ['light', 'dark', 'eye-care', 'system'];
const ACCENTS = [
    { id: 'blue',    label: 'Blue',    swatch: '#2563eb' },
    { id: 'emerald', label: 'Emerald', swatch: '#059669' },
    { id: 'violet',  label: 'Violet',  swatch: '#7c3aed' },
    { id: 'rose',    label: 'Rose',    swatch: '#e11d48' },
    { id: 'amber',   label: 'Amber',   swatch: '#b45309' },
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

    setTheme(newTheme) {
        if (!THEMES.includes(newTheme)) return;
        this.theme = newTheme;
        this.apply();
        this.persist({ theme: newTheme });
    },

    setAccent(newAccent) {
        if (!ACCENTS.some(a => a.id === newAccent)) return;
        this.accent = newAccent;
        this.apply();
        this.persist({ accent: newAccent });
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

window.Alpine = Alpine;

Alpine.start();

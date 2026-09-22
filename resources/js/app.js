

import Alpine from 'alpinejs';

// Theme Manager — Alpine.js global data component
// Supports: 'light', 'dark', 'eye-care'
Alpine.data('themeManager', () => ({
    theme: localStorage.getItem('tonzki_theme') || 'light',

    init() {
        this.$watch('theme', (val) => {
            localStorage.setItem('tonzki_theme', val);
            document.documentElement.setAttribute('data-theme', val);
        });
    },

    setTheme(newTheme) {
        this.theme = newTheme;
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

    get themeLabel() {
        const labels = { 'light': 'Light', 'dark': 'Dark', 'eye-care': 'Eye Care' };
        return labels[this.theme] || 'Light';
    },

    get themeIcon() {
        // Returns which icon type to show
        return this.theme;
    }
}));

window.Alpine = Alpine;

Alpine.start();

<!-- Inline script to apply the saved theme before first paint (prevents flash) -->
<script>
    (function () {
        var server = @json(auth()->check() ? auth()->user()->only('theme', 'accent') : null);
        // The account preference wins so the choice follows the user across devices.
        if (server && server.theme)  localStorage.setItem('tonzki_theme', server.theme);
        if (server && server.accent) localStorage.setItem('tonzki_accent', server.accent);

        var theme = localStorage.getItem('tonzki_theme') || 'light';
        if (theme === 'system') {
            theme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
        }
        document.documentElement.setAttribute('data-theme', theme);
        document.documentElement.setAttribute('data-accent', localStorage.getItem('tonzki_accent') || 'blue');
        window.__authUser = {{ auth()->check() ? 'true' : 'false' }};
    })();
</script>

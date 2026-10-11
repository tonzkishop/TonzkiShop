<!-- Decide before first paint whether to show the splash (once per browser session) -->
<script>
    (function () {
        try {
            if (!sessionStorage.getItem('tonzki_splash_seen')) {
                document.documentElement.setAttribute('data-splash', '');
            }
        } catch (e) {
            // Storage blocked (private mode, etc.): skip the splash rather than risk it sticking.
        }
    })();
</script>

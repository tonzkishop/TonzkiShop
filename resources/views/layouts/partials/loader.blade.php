{{-- Splash: only rendered visible when <html data-splash> is set by splash-init. --}}
<div id="app-splash" class="app-splash" role="status" aria-live="polite">
    <div class="splash-mark">
        <x-brand-mark class="w-16 h-16 rounded-2xl" />
    </div>
    <div class="text-center">
        <div class="text-lg font-semibold tracking-tight t-text-heading">Tonzki MC Shop</div>
        <div class="mt-1 text-xs t-text-muted uppercase tracking-widest">Motoparts Admin</div>
    </div>
    <div class="splash-track" aria-hidden="true"></div>
    <span class="sr-only">Loading…</span>
</div>

{{-- Page-transition progress bar, driven by resources/js/app.js --}}
<div id="page-progress" class="page-progress" aria-hidden="true"></div>

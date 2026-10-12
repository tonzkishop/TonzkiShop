@props(['storeName' => config('app.name', 'Tonzki MC Shop'), 'title' => null, 'description' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" x-data="themeManager()" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="{{ $description ?? 'Motorcycle parts and repair services. Check what\'s in stock before you visit.' }}">

    <title>{{ $title ?? config('app.name', 'Tonzki MC Shop') }}</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    @include('layouts.partials.theme-init')

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
{{-- Customer-facing pages: no staff splash, but the page-transition bar is kept --}}
<body class="font-sans antialiased themed min-h-screen flex flex-col">
    <div id="page-progress" class="page-progress" aria-hidden="true"></div>

    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 t-btn t-btn-accent">Skip to content</a>

    <header class="sticky top-0 z-30 t-header border-b backdrop-blur" x-data="{ menu: false }">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center gap-4">
            <a href="{{ route('home') }}" class="flex items-center gap-3 shrink-0">
                <x-brand-mark class="w-9 h-9" />
                <span class="font-bold text-lg tracking-tight t-text-heading">{{ $storeName }}</span>
            </a>

            <nav class="hidden md:flex items-center gap-6 ml-8 text-sm font-medium" aria-label="Main">
                <a href="{{ route('home') }}#services" class="t-text-secondary hover:text-[var(--color-text-primary)]">Services</a>
                <a href="{{ route('home') }}#parts" class="t-text-secondary hover:text-[var(--color-text-primary)]">Parts</a>
                <a href="{{ route('home') }}#contact" class="t-text-secondary hover:text-[var(--color-text-primary)]">Contact</a>
            </nav>

            <div class="ml-auto flex items-center gap-2">
                @auth
                    <x-button size="sm" :href="route('dashboard')">Dashboard</x-button>
                @else
                    <x-button variant="secondary" size="sm" :href="route('login')">Staff login</x-button>
                @endauth
                <button type="button" class="md:hidden p-2 -mr-2 rounded-lg t-text-secondary hover:bg-[var(--color-bg-hover)]" @click="menu = !menu" :aria-expanded="menu.toString()" aria-label="Menu">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" /></svg>
                </button>
            </div>
        </div>

        <nav x-show="menu" style="display: none;" @click="menu = false" class="md:hidden border-t t-border px-4 py-3 flex flex-col gap-1 text-sm font-medium" aria-label="Mobile">
            <a href="{{ route('home') }}#services" class="px-2 py-2 rounded-lg t-text-secondary hover:bg-[var(--color-bg-hover)]">Services</a>
            <a href="{{ route('home') }}#parts" class="px-2 py-2 rounded-lg t-text-secondary hover:bg-[var(--color-bg-hover)]">Parts</a>
            <a href="{{ route('home') }}#contact" class="px-2 py-2 rounded-lg t-text-secondary hover:bg-[var(--color-bg-hover)]">Contact</a>
        </nav>
    </header>

    <main id="main" class="flex-1">
        {{ $slot }}
    </main>

    <footer class="border-t t-border">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-xs t-text-muted">
            <span>&copy; {{ date('Y') }} {{ $storeName }}. All rights reserved.</span>
            <span>Prices and availability can change. Call ahead to reserve a part.</span>
        </div>
    </footer>
</body>
</html>

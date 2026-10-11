<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" x-data="themeManager()">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Tonzki MC Shop') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

        @include('layouts.partials.theme-init')
        @include('layouts.partials.splash-init')

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased themed">
        @include('layouts.partials.loader')

        <div class="min-h-screen flex">

            <!-- Brand panel (desktop) -->
            <aside class="hidden lg:flex lg:w-1/2 xl:w-[45%] t-brand-panel relative flex-col justify-between p-12 xl:p-16 overflow-hidden">
                <a href="/" class="flex items-center gap-3 w-fit">
                    <x-brand-mark class="w-10 h-10" />
                    <span class="font-bold text-xl tracking-tight text-white">Tonzki MC Shop</span>
                </a>

                <div class="max-w-md">
                    <h2 class="text-4xl xl:text-5xl font-semibold text-white leading-tight tracking-tight">
                        Every part, every sale, <span class="t-brand-highlight">in one place.</span>
                    </h2>
                    <p class="mt-5 text-base leading-relaxed">
                        Track motorcycle parts, ring up sales, and see how the shop is doing — from the counter or your phone.
                    </p>

                    <ul class="mt-10 space-y-5">
                        <li class="flex items-start gap-4">
                            <span class="t-brand-feature-icon w-10 h-10 rounded-lg flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg>
                            </span>
                            <div>
                                <div class="font-medium text-white">Real-time stock</div>
                                <div class="text-sm mt-0.5">Low-stock and out-of-stock alerts before a customer asks.</div>
                            </div>
                        </li>
                        <li class="flex items-start gap-4">
                            <span class="t-brand-feature-icon w-10 h-10 rounded-lg flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                            </span>
                            <div>
                                <div class="font-medium text-white">Fast point of sale</div>
                                <div class="text-sm mt-0.5">Search a part, add it to the cart, and check out in seconds.</div>
                            </div>
                        </li>
                        <li class="flex items-start gap-4">
                            <span class="t-brand-feature-icon w-10 h-10 rounded-lg flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" /></svg>
                            </span>
                            <div>
                                <div class="font-medium text-white">Clear reports</div>
                                <div class="text-sm mt-0.5">Revenue, top sellers, and customer trends at a glance.</div>
                            </div>
                        </li>
                    </ul>
                </div>

                <p class="text-xs font-semibold tracking-wider uppercase" style="color: var(--color-text-muted)">
                    Motoparts Admin &middot; v2.4
                </p>
            </aside>

            <!-- Form side -->
            <main class="flex-1 flex flex-col justify-center items-center px-4 py-10 sm:px-6">
                <div class="w-full max-w-md">
                    <!-- Compact brand for mobile / tablet -->
                    <a href="/" class="lg:hidden flex items-center justify-center gap-3 mb-8">
                        <x-brand-mark class="w-10 h-10" />
                        <span class="font-bold text-xl tracking-tight t-text-heading">Tonzki MC Shop</span>
                    </a>

                    <div class="t-card border rounded-2xl p-6 sm:p-8">
                        {{ $slot }}
                    </div>

                    <p class="mt-8 text-center text-xs t-text-muted">
                        &copy; {{ date('Y') }} Tonzki MC Shop. All rights reserved.
                    </p>
                </div>
            </main>
        </div>
    </body>
</html>

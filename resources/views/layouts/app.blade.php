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
{{-- sidebarOpen drives the mobile/tablet drawer; the sidebar is permanent at lg+ --}}
<body class="font-sans antialiased themed flex min-h-dvh lg:h-dvh lg:overflow-hidden"
      x-data="{ sidebarOpen: false }"
      @keydown.escape.window="sidebarOpen = false"
      :class="sidebarOpen ? 'overflow-hidden' : ''">

    @include('layouts.partials.loader')

    <!-- Backdrop (mobile / tablet only) -->
    <div x-show="sidebarOpen"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @click="sidebarOpen = false"
         style="display: none;"
         class="fixed inset-0 z-40 t-backdrop lg:hidden"
         aria-hidden="true"></div>

    <!-- Sidebar -->
    @include('layouts.sidebar')

    <!-- Main Content -->
    <div class="flex-1 flex flex-col min-w-0 min-h-dvh lg:h-dvh lg:min-h-0 lg:overflow-hidden">

        <!-- Header -->
        @include('layouts.header')

        <!-- Page Content -->
        <main class="flex-1 min-w-0 p-4 pb-[calc(1rem+env(safe-area-inset-bottom))] sm:p-6 sm:pb-[calc(1.5rem+env(safe-area-inset-bottom))] lg:min-h-0 lg:overflow-y-auto lg:p-8">
            <!-- Global Flash Messages -->
            @if (session('success'))
                <div class="mb-4 t-success-bg border px-4 py-3 rounded-lg relative" role="alert">
                    <span class="block sm:inline">{{ session('success') }}</span>
                </div>
            @endif
            @if (session('error'))
                <div class="mb-4 t-danger-bg border px-4 py-3 rounded-lg relative" role="alert">
                    <span class="block sm:inline">{{ session('error') }}</span>
                </div>
            @endif

            {{ $slot }}
        </main>
    </div>

    {{-- Page scripts pushed with @push('scripts'). Inline, so they run before the
         deferred app.js module starts Alpine and can register on alpine:init. --}}
    @stack('scripts')
</body>
</html>

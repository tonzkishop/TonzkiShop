{{-- Drawer below lg (slides in over the content), permanent column at lg+ --}}
<aside class="w-64 t-sidebar flex flex-col shrink-0 border-r t-sidebar-drawer
              fixed inset-y-0 left-0 z-50 h-dvh min-h-0 lg:static lg:z-auto lg:h-full"
       :class="sidebarOpen ? 'is-open' : ''">
    <!-- Logo -->
    {{-- Logo banner: same height as a full-width banner (~110px) but narrower; object-fill squeezes it to fit --}}
    <div class="relative shrink-0 px-6 py-2 border-b t-sidebar-border">
        <a href="{{ route('dashboard') }}" class="block">
            <img src="{{ asset('images/tonzki-logo.webp') }}" alt="Tonzki MC Shop" class="block w-full h-[110px] object-fill rounded-md" width="1999" height="855">
        </a>

        <!-- Close drawer (mobile / tablet) -->
        <button type="button" @click="sidebarOpen = false" class="absolute right-2 top-1/2 -translate-y-1/2 lg:hidden p-1 rounded-md bg-black/60 text-white/80 hover:text-white hover:bg-black/80 transition-colors" aria-label="Close menu">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <!-- Nav Links -->
    <nav class="flex-1 min-h-0 px-4 py-6 space-y-1.5 overflow-y-auto overscroll-contain">
        @can('manage-shop')
        <a href="{{ route('dashboard') }}" @click="sidebarOpen = false" class="t-tap flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium text-sm transition-all duration-150 t-sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <svg class="w-5 h-5 opacity-90 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
            </svg>
            Dashboard
        </a>
        
        @endcan

        <!-- Inventory / Products -->
        <a href="{{ route('inventory.index') }}" @click="sidebarOpen = false" class="t-tap flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium text-sm transition-all duration-150 t-sidebar-link {{ request()->routeIs('inventory.*') ? 'active' : '' }}">
            <svg class="w-5 h-5 opacity-90 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
            </svg>
            Inventory
        </a>

        <!-- Sales -->
        <a href="{{ route('sales.index') }}" @click="sidebarOpen = false" class="t-tap flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium text-sm transition-all duration-150 t-sidebar-link {{ request()->routeIs('sales.*') ? 'active' : '' }}">
            <svg class="w-5 h-5 opacity-90 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
            </svg>
            Sales
        </a>

        <!-- Services (labor) -->
        @can('manage-shop')
        <a href="{{ route('services.index') }}" @click="sidebarOpen = false" class="t-tap flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium text-sm transition-all duration-150 t-sidebar-link {{ request()->routeIs('services.*') ? 'active' : '' }}">
            <svg class="w-5 h-5 opacity-90 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15a3 3 0 100-6 3 3 0 000 6z" />
            </svg>
            Services
        </a>

        <!-- Suppliers -->
        <a href="{{ route('suppliers.index') }}" @click="sidebarOpen = false" class="t-tap flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium text-sm transition-all duration-150 t-sidebar-link {{ request()->routeIs('suppliers.*') ? 'active' : '' }}">
            <svg class="w-5 h-5 opacity-90 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0zM13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0" />
            </svg>
            Suppliers
        </a>

        <!-- Employees (and payroll) -->
        <a href="{{ route('employees.index') }}" @click="sidebarOpen = false" class="t-tap flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium text-sm transition-all duration-150 t-sidebar-link {{ request()->routeIs('employees.*') ? 'active' : '' }}">
            <svg class="w-5 h-5 opacity-90 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
            </svg>
            Employees
        </a>

        <!-- Reports -->
        <a href="{{ route('reports.index') }}" @click="sidebarOpen = false" class="t-tap flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium text-sm transition-all duration-150 t-sidebar-link {{ request()->routeIs('reports.*') ? 'active' : '' }}">
            <svg class="w-5 h-5 opacity-90 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>
            Reports
        </a>

        <!-- Users -->
        <a href="{{ route('users.index') }}" @click="sidebarOpen = false" class="t-tap flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium text-sm transition-all duration-150 t-sidebar-link {{ request()->routeIs('users.*', 'register') ? 'active' : '' }}">
            <svg class="w-5 h-5 opacity-90 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
            </svg>
            Users
        </a>

        @endcan

        <!-- Settings -->        <a href="{{ route('settings.index') }}" @click="sidebarOpen = false" class="t-tap flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium text-sm transition-all duration-150 t-sidebar-link {{ request()->routeIs('settings.*') ? 'active' : '' }}">
            <svg class="w-5 h-5 opacity-90 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
            </svg>
            Settings
        </a>
    </nav>

    <!-- Footer -->
    <div class="px-6 py-4 text-xs font-semibold tracking-wider border-t t-sidebar-border" style="color: var(--color-text-muted)">
        MOTOPARTS ADMIN &middot; V2.4
    </div>
</aside>

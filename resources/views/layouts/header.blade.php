<header class="relative h-16 t-header border-b t-border flex items-center justify-between gap-2 px-4 sm:px-6 lg:px-8 shrink-0"
        x-data="{ mobileSearch: false }" @keydown.escape.window="mobileSearch = false">
    <!-- Open drawer (mobile / tablet) -->
    <button type="button" @click="sidebarOpen = true" class="lg:hidden shrink-0 p-2 -ml-2 rounded-lg t-text-secondary hover:text-[var(--color-text-primary)] hover:bg-[var(--color-bg-hover)] transition-colors" aria-label="Open menu">
        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
        </svg>
    </button>

    <!-- Search -->
    <div x-data="{
        searchQuery: '',
        results: [],
        loading: false,
        showResults: false,
        async performSearch() {
            if (this.searchQuery.length < 2) {
                this.results = [];
                this.showResults = false;
                return;
            }
            this.loading = true;
            try {
                const response = await fetch(`/api/search?query=${encodeURIComponent(this.searchQuery)}`);
                this.results = await response.json();
                this.showResults = true;
            } catch (e) {
                console.error(e);
            } finally {
                this.loading = false;
            }
        }
    }" @click.away="showResults = false"
         {{-- All layout classes live in :class so mobile and desktop never fight over the same property --}}
         :class="mobileSearch
            ? 'block absolute inset-x-4 top-full mt-2 z-40'
            : 'relative hidden sm:block flex-1 max-w-lg'">
        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
            <svg class="h-5 w-5 t-text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
            </svg>
        </div>
        <input 
            x-model="searchQuery" 
            @input.debounce.300ms="performSearch"
            @focus="if(searchQuery.length >= 2) showResults = true"
            type="text" 
            placeholder="Search parts, services, employees, orders..." 
            class="w-full pl-10 pr-4 py-2 t-input rounded-lg focus:outline-none text-sm">
        
        <!-- Search Results Dropdown -->
        <div x-show="showResults && results.length > 0" style="display: none;" class="absolute z-50 w-full mt-1 t-dropdown border rounded-lg max-h-96 overflow-y-auto theme-panel-enter">
            <template x-for="result in results" :key="result.type + result.id">
                <a :href="result.url" class="block px-4 py-3 t-dropdown-item border-b t-border-light last:border-0">
                    <div class="flex justify-between items-start">
                        <div>
                            <div class="text-sm font-medium t-text-primary" x-text="result.title"></div>
                            <div class="text-xs t-text-muted mt-1" x-text="result.subtitle"></div>
                        </div>
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium t-badge" x-text="result.type"></span>
                    </div>
                </a>
            </template>
        </div>
        
        <div x-show="showResults && results.length === 0 && searchQuery.length >= 2 && !loading" style="display: none;" class="absolute z-50 w-full mt-1 t-dropdown border rounded-lg p-4 text-center text-sm t-text-muted">
            No results found for "<span x-text="searchQuery"></span>"
        </div>
    </div>

    <div class="flex-1 sm:hidden"></div>

    <!-- Right Side Actions -->
    <div class="flex items-center gap-2 sm:gap-4">

        <!-- Toggle search (mobile only) -->
        <button type="button" @click="mobileSearch = !mobileSearch" class="sm:hidden p-2 rounded-lg t-text-muted hover:text-[var(--color-text-primary)] hover:bg-[var(--color-bg-hover)] transition-colors" aria-label="Search">
            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
            </svg>
        </button>

        <!-- Notification -->
        <button class="t-text-muted hover:text-[var(--color-text-primary)] relative transition-colors">
            <span class="sr-only">View notifications</span>
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
            </svg>
        </button>

        <!-- User Profile Dropdown -->
        <div class="relative" x-data="{ open: false }">
            <button @click="open = !open" class="flex items-center gap-3 focus:outline-none">
                <div class="w-9 h-9 t-avatar font-semibold rounded-full flex items-center justify-center text-sm">
                    {{ substr(Auth::user()->name ?? 'AD', 0, 2) }}
                </div>
                <div class="text-left hidden sm:block">
                    <div class="text-sm font-medium t-text-primary leading-none">{{ Auth::user()->name ?? 'Administrator' }}</div>
                    <div class="text-xs t-text-muted mt-1 capitalize">{{ Auth::user()->role ?? 'Admin' }}</div>
                </div>
            </button>

            <!-- Dropdown Menu -->
            <div x-show="open" @click.away="open = false" style="display: none;" class="absolute right-0 mt-2 w-48 t-dropdown rounded-lg py-1 border z-50 theme-panel-enter">
                <a href="{{ route('profile.edit') }}" class="block px-4 py-2 text-sm t-dropdown-item">Profile</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="block w-full text-left px-4 py-2 text-sm t-dropdown-item">Log Out</button>
                </form>
            </div>
        </div>
    </div>
</header>

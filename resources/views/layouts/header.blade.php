<header class="h-16 t-header border-b t-border flex items-center justify-between px-8 shrink-0">
    <!-- Search -->
    <div class="flex-1 max-w-lg relative" x-data="{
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
    }" @click.away="showResults = false">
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
            placeholder="Search products, orders, customers..." 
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

    <!-- Right Side Actions -->
    <div class="flex items-center gap-4">

        <!-- Theme Picker -->
        <div class="relative" x-data="{ showThemePanel: false }">
            <button @click="showThemePanel = !showThemePanel" class="flex items-center gap-2 px-3 py-2 rounded-lg t-input border text-sm font-medium t-text-secondary hover:t-text-primary transition-all" title="Change Theme">
                <!-- Sun icon (Light) -->
                <svg x-show="theme === 'light'" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                </svg>
                <!-- Moon icon (Dark) -->
                <svg x-show="theme === 'dark'" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
                </svg>
                <!-- Eye icon (Eye Care) -->
                <svg x-show="theme === 'eye-care'" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                </svg>
                <span class="hidden sm:inline" x-text="themeLabel"></span>
                <svg class="w-3 h-3 t-text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>
            </button>

            <!-- Theme Panel Dropdown -->
            <div x-show="showThemePanel" @click.away="showThemePanel = false" style="display: none;" class="absolute right-0 mt-2 w-64 t-dropdown border rounded-xl p-3 z-50 theme-panel-enter">
                <div class="text-xs font-semibold t-text-muted uppercase tracking-wider mb-3 px-1">Appearance</div>

                <!-- Light -->
                <button @click="setTheme('light'); showThemePanel = false" class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-all" :class="theme === 'light' ? 't-btn-accent' : 't-dropdown-item hover:bg-[var(--color-bg-hover)]'">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0" :class="theme === 'light' ? 'bg-white/20' : 'bg-amber-100'">
                        <svg class="w-4 h-4" :class="theme === 'light' ? 'text-white' : 'text-amber-600'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                        </svg>
                    </div>
                    <div class="text-left">
                        <div>Light</div>
                        <div class="text-xs opacity-70">Clean & bright</div>
                    </div>
                    <svg x-show="theme === 'light'" class="w-4 h-4 ml-auto shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" /></svg>
                </button>

                <!-- Dark -->
                <button @click="setTheme('dark'); showThemePanel = false" class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-all mt-1" :class="theme === 'dark' ? 't-btn-accent' : 't-dropdown-item hover:bg-[var(--color-bg-hover)]'">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0" :class="theme === 'dark' ? 'bg-white/20' : 'bg-indigo-100'">
                        <svg class="w-4 h-4" :class="theme === 'dark' ? 'text-white' : 'text-indigo-600'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
                        </svg>
                    </div>
                    <div class="text-left">
                        <div>Dark</div>
                        <div class="text-xs opacity-70">Easy on the eyes</div>
                    </div>
                    <svg x-show="theme === 'dark'" class="w-4 h-4 ml-auto shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" /></svg>
                </button>

                <!-- Eye Care -->
                <button @click="setTheme('eye-care'); showThemePanel = false" class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-all mt-1" :class="theme === 'eye-care' ? 't-btn-accent' : 't-dropdown-item hover:bg-[var(--color-bg-hover)]'">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0" :class="theme === 'eye-care' ? 'bg-white/20' : 'bg-orange-100'">
                        <svg class="w-4 h-4" :class="theme === 'eye-care' ? 'text-white' : 'text-orange-600'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                    </div>
                    <div class="text-left">
                        <div>Eye Care</div>
                        <div class="text-xs opacity-70">Warm & soothing</div>
                    </div>
                    <svg x-show="theme === 'eye-care'" class="w-4 h-4 ml-auto shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" /></svg>
                </button>
            </div>
        </div>

        <!-- Notification -->
        <button class="t-text-muted hover:t-text-primary relative transition-colors">
            <span class="sr-only">View notifications</span>
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
            </svg>
        </button>

        <!-- User Profile Dropdown -->
        <div class="relative" x-data="{ open: false }">
            <button @click="open = !open" class="flex items-center gap-3 focus:outline-none">
                <div class="w-9 h-9 bg-blue-100 text-blue-700 font-semibold rounded-full flex items-center justify-center text-sm">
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

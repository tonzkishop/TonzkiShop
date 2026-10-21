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

        <!-- Notifications: alerts come from NotificationService; which ones were seen or deleted is remembered per user in this browser -->
        <div class="relative" x-data="notificationBell(@js($notifications->pluck('key')), @js(Auth::id()))" @keydown.escape.window="open = false">
            <button type="button" @click="toggle()" class="relative p-1 rounded-lg t-text-muted hover:text-[var(--color-text-primary)] transition-colors" :aria-expanded="open" aria-haspopup="true">
                <span class="sr-only" x-text="unreadCount ? unreadCount + ' unread notifications' : 'Notifications'">Notifications</span>
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                </svg>
                <span x-show="unreadCount > 0" style="display: none;" aria-hidden="true"
                      class="absolute -top-0.5 -right-0.5 min-w-[1.125rem] h-[1.125rem] px-1 rounded-full text-[0.625rem] font-semibold leading-[1.125rem] text-center text-white bg-[var(--color-danger)]"
                      x-text="unreadCount > 9 ? '9+' : unreadCount"></span>
            </button>

            <div x-show="open" @click.away="open = false" style="display: none;"
                 class="fixed inset-x-4 top-16 sm:absolute sm:inset-x-auto sm:top-auto sm:right-0 sm:mt-2 sm:w-96 t-dropdown rounded-xl border z-50 theme-panel-enter overflow-hidden" role="dialog" aria-label="Notifications">
                <div class="flex items-center justify-between gap-3 px-4 py-3 border-b t-border">
                    <div class="font-semibold t-text-heading">Notifications</div>
                    <div class="flex items-center gap-3 text-sm">
                        <button type="button" x-show="unreadCount > 0" @click="markAllRead()" class="font-medium t-link">Mark all as read</button>
                        {{-- Only clears alerts already seen; unread ones stay so nothing is missed --}}
                        <button type="button" x-show="readCount > 0" @click="deleteAllRead()" class="font-medium t-danger hover:underline"
                                :title="unreadCount ? 'Unread notifications are kept' : null">Delete all</button>
                    </div>
                </div>

                <ul x-show="visibleCount > 0" class="max-h-[60vh] overflow-y-auto divide-y divide-[var(--color-border-light)]">
                    @foreach ($notifications as $alert)
                        <li x-show="! isDeleted(@js($alert['key']))" class="relative group">
                            <a href="{{ $alert['url'] }}" @click="markRead(@js($alert['key']))"
                               class="flex items-start gap-3 pl-4 pr-12 py-3 transition-colors hover:bg-[var(--color-bg-hover)]">
                                <span class="t-tone-{{ $alert['tone'] }} w-9 h-9 rounded-lg flex items-center justify-center shrink-0" aria-hidden="true">
                                    @if ($alert['icon'] === 'stock')
                                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg>
                                    @elseif ($alert['icon'] === 'order')
                                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                    @else
                                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h10a5 5 0 015 5v2M3 10l5-5m-5 5l5 5" /></svg>
                                    @endif
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="flex items-center gap-2">
                                        <span class="text-sm t-text-heading" :class="isUnread(@js($alert['key'])) ? 'font-semibold' : 'font-medium'">{{ $alert['title'] }}</span>
                                        <span x-show="isUnread(@js($alert['key']))" class="w-2 h-2 rounded-full shrink-0 bg-[var(--color-accent)]" aria-label="Unread"></span>
                                    </span>
                                    <span class="block text-xs t-text-muted truncate">{{ $alert['body'] }}</span>
                                    @if ($alert['time'])
                                        <span class="block text-xs t-text-muted mt-0.5">{{ $alert['time'] }}</span>
                                    @endif
                                </span>
                            </a>
                            <button type="button" @click="remove(@js($alert['key']))"
                                    class="absolute right-2 top-2.5 p-1.5 rounded-lg t-text-muted hover:text-[var(--color-danger)] hover:bg-[var(--color-bg-hover)] transition-colors"
                                    aria-label="Delete notification: {{ $alert['title'] }}" title="Delete">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                            </button>
                        </li>
                    @endforeach
                </ul>

                <div x-show="visibleCount === 0" class="px-4 py-10 text-center">
                    <div class="font-medium t-text-heading">You're all caught up</div>
                    <p class="mt-1 text-sm t-text-muted">No notifications right now.</p>
                </div>
            </div>
        </div>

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

<x-app-layout>
    <x-page-header title="Inventory" subtitle="Manage your motorcycle parts and stock levels.">
        @can('manage-shop')
        <x-button variant="secondary" :href="route('inventory.export')" data-no-loader>
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
            Export CSV
        </x-button>
        <x-button :href="route('inventory.create')">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
            Add product
        </x-button>
        @endcan
    </x-page-header>

    <!-- Inventory tabs (carry the active filters along) -->
    <nav class="t-tabs mb-5" aria-label="Inventory views">
        @foreach ([
            'all' => 'All products',
            'recently_added' => 'Recently added products',
            'in_stock' => 'In stock',
            'low_stock' => 'Low stock',
            'out_of_stock' => 'Out of stock',
            'inactive' => 'Inactive products',
            'archived' => 'Archived products',
        ] as $key => $label)
            @if (! in_array($key, ['inactive', 'archived'], true) || auth()->user()->can('manage-shop'))
                <x-tab :href="route('inventory.index', array_merge($filterParams, ['tab' => $key]))" :active="$tab === $key" :count="$counts[$key]">{{ $label }}</x-tab>
            @endif
        @endforeach
    </nav>

    @if ($tab === 'recently_added')
        <p class="mb-4 text-sm t-text-muted">Products added in the last 7 days</p>
    @endif

    @php
        // Filters shown in the panel (the tabs and search are separate controls).
        $panelFilters = array_intersect_key($filterParams, array_flip(['category_id', 'min_price', 'max_price']));
    @endphp

    <x-card :flush="true">
        <!-- Toolbar: search + filters -->
        <div class="flex flex-col sm:flex-row sm:items-center gap-3 px-4 sm:px-6 py-4 border-b t-border">
            <form method="GET" action="{{ route('inventory.index') }}" class="relative flex-1 max-w-md" role="search">
                <input type="hidden" name="tab" value="{{ $tab }}">
                @foreach ($panelFilters as $key => $value)
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endforeach
                <span class="pointer-events-none absolute inset-y-0 left-0 pl-3 flex items-center t-text-muted">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                </span>
                <label for="inventory_search" class="sr-only">Search products</label>
                <input id="inventory_search" type="search" name="search" value="{{ request('search') }}" placeholder="Search by name or SKU…" class="t-input t-control t-control-icon">
            </form>

            <div class="flex items-center gap-2">
                @if (count($panelFilters) || request('search'))
                    <a href="{{ route('inventory.index', ['tab' => $tab]) }}" class="text-sm font-medium t-link px-2">Clear all</a>
                @endif

                <div class="relative" x-data="{ open: false }" @keydown.escape.window="open = false">
                    <x-button variant="secondary" x-on:click="open = !open" x-bind:aria-expanded="open.toString()">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2a1 1 0 01-.293.707L14 13.414V19a1 1 0 01-.553.894l-4 2A1 1 0 018 21v-7.586L3.293 6.707A1 1 0 013 6V4z" /></svg>
                        Filters
                        @if (count($panelFilters))
                            <span class="t-tone-accent text-xs py-0.5 px-2 rounded-full">{{ count($panelFilters) }}</span>
                        @endif
                    </x-button>

                    <div x-show="open" @click.away="open = false" style="display: none;" class="absolute right-0 mt-2 w-72 t-dropdown border rounded-xl p-4 z-30 theme-panel-enter">
                        <form method="GET" action="{{ route('inventory.index') }}" class="space-y-4">
                            {{-- Keep the active tab and search when applying filters --}}
                            <input type="hidden" name="tab" value="{{ $tab }}">
                            @if (request('search'))
                                <input type="hidden" name="search" value="{{ request('search') }}">
                            @endif

                            <x-field label="Category" for="filter_category">
                                <select id="filter_category" name="category_id" class="t-input t-control">
                                    <option value="">All categories</option>
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}" @selected((string) request('category_id') === (string) $category->id)>{{ $category->name }}</option>
                                    @endforeach
                                </select>
                            </x-field>

                            <fieldset>
                                <legend class="t-field-label">Price range</legend>
                                <div class="flex items-center gap-2">
                                    <input type="number" step="0.01" min="0" name="min_price" value="{{ request('min_price') }}" placeholder="Min" class="t-input t-control" aria-label="Minimum price">
                                    <span class="t-text-muted text-sm">to</span>
                                    <input type="number" step="0.01" min="0" name="max_price" value="{{ request('max_price') }}" placeholder="Max" class="t-input t-control" aria-label="Maximum price">
                                </div>
                            </fieldset>

                            <div class="flex items-center gap-2 pt-1">
                                <x-button type="submit" class="flex-1">Apply</x-button>
                                <x-button variant="secondary" :href="route('inventory.index', array_filter(['tab' => $tab, 'search' => request('search')]))">Reset</x-button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        @if ($products->isEmpty())
            @if (count($panelFilters) || request('search') || $tab !== 'all')
                <x-empty-state title="No products match" description="Try a different search, tab, or filter.">
                    <x-button variant="secondary" size="sm" :href="route('inventory.index', ['tab' => $tab])">Clear filters</x-button>
                </x-empty-state>
            @else
                <x-empty-state title="No products yet" description="Add your first part to start tracking stock.">
                    @can('manage-shop')
                        <x-button size="sm" :href="route('inventory.create')">Add product</x-button>
                    @endcan
                </x-empty-state>
            @endif
        @else
            <div class="overflow-x-auto">
                <table class="t-table t-stack-table">
                    <thead>
                        <tr>
                            <th scope="col">Product</th>
                            <th scope="col">SKU</th>
                            <th scope="col" class="t-num">Price</th>
                            <th scope="col">Stock</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($products as $product)
                            @php
                                // Bar fills relative to 3× the minimum, so "healthy" stock reads as mostly full
                                $target = max($product->minimum_stock * 3, 1);
                                $fill = min($product->quantity / $target, 1) * 100;
                                $barTone = $product->quantity <= 0 ? 'var(--color-danger)'
                                    : ($product->quantity <= $product->minimum_stock ? 'var(--color-warning)' : 'var(--color-success)');
                            @endphp
                            <tr>
                                <td data-label="Product">
                                    @if ($product->is_active)
                                        <a href="{{ route('inventory.show', $product) }}" class="flex items-center gap-3 group">
                                    @else
                                        <div class="flex items-center gap-3 group">
                                    @endif
                                        @if ($product->primary_image)
                                            <img src="{{ $product->primary_image->public_url }}" alt="" class="w-10 h-10 rounded-lg object-cover border t-border shrink-0">
                                        @else
                                            <span class="t-tone-neutral w-10 h-10 rounded-lg flex items-center justify-center shrink-0" aria-hidden="true">
                                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg>
                                            </span>
                                        @endif
                                        <span class="min-w-0 text-left">
                                            <span class="block font-medium t-text-heading group-hover:text-[var(--color-accent)] transition-colors">{{ $product->name }}</span>
                                            <span class="block text-xs t-text-muted">{{ $product->category->name ?? 'Uncategorized' }}</span>
                                        </span>
                                    @if ($product->is_active)
                                        </a>
                                    @else
                                        </div>
                                    @endif
                                </td>
                                <td data-label="SKU" class="whitespace-nowrap font-mono text-xs">{{ $product->sku }}</td>
                                <td data-label="Price" class="t-num whitespace-nowrap font-medium t-text-heading">@money($product->price)</td>
                                <td data-label="Stock">
                                    <div class="flex items-center gap-3 sm:min-w-[9rem] justify-end sm:justify-start">
                                        <span class="font-semibold t-text-heading tabular-nums w-8">{{ $product->quantity }}</span>
                                        <span class="hidden sm:block flex-1 h-1.5 rounded-full t-progress-track overflow-hidden" aria-hidden="true">
                                            <span class="block h-full rounded-full" style="width: {{ $fill }}%; background-color: {{ $barTone }}"></span>
                                        </span>
                                    </div>
                                    <div class="hidden sm:block text-xs t-text-muted mt-0.5">min {{ $product->minimum_stock }}</div>
                                </td>
                                <td data-label="Status">
                                    <x-status-badge :status="$product->is_active ? $product->stock_status : ($product->archived_at ? 'Archived' : 'Inactive')" />
                                </td>
                                <td data-label="Actions" class="text-right">
                                    @cannot('manage-shop')
                                        <x-button variant="ghost" size="sm" :href="route('inventory.show', $product)">View</x-button>
                                    @else
                                    @if ($product->is_active)
                                        <x-button variant="secondary" size="sm" :href="route('inventory.edit', $product)" :aria-label="'Edit '.$product->name">Edit</x-button>
                                    @elseif ($product->archived_at)
                                        <form method="POST" action="{{ route('inventory.restore', $product) }}">
                                            @csrf
                                            @method('PATCH')
                                            <x-button type="submit" variant="secondary" size="sm" class="t-tap" :aria-label="'Restore '.$product->name">Restore</x-button>
                                        </form>
                                    @else
                                        <div class="flex flex-wrap items-center justify-end gap-2 md:flex-nowrap">
                                            <form method="POST" action="{{ route('inventory.reactivate', $product) }}">
                                                @csrf
                                                @method('PATCH')
                                                <x-button type="submit" variant="secondary" size="sm" class="t-tap text-[var(--color-accent-text)]!" :aria-label="'Reactivate '.$product->name">Reactivate</x-button>
                                            </form>
                                            @if ($product->sale_items_exists || $product->inventory_movements_exists)
                                                <form method="POST" action="{{ route('inventory.archive', $product) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <x-button type="submit" variant="ghost" size="sm" class="t-tap w-20" :aria-label="'Archive '.$product->name">Archive</x-button>
                                                </form>
                                            @else
                                                <form method="POST" action="{{ route('inventory.delete', $product) }}" onsubmit="return confirm('Permanently delete this product and its photos? This cannot be undone.');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <x-button type="submit" variant="ghost" size="sm" class="t-tap w-20 text-[var(--color-danger)]! hover:bg-[var(--color-danger-bg)]!" :aria-label="'Delete '.$product->name">Delete</x-button>
                                                </form>
                                            @endif
                                        </div>
                                    @endif
                                    @endcannot
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if ($products->hasPages())
            <div class="px-4 sm:px-6 py-4 border-t t-border">
                {{ $products->links() }}
            </div>
        @endif
    </x-card>
</x-app-layout>

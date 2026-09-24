<x-app-layout>
    <x-page-header title="Inventory" subtitle="Manage your motorcycle parts and stock levels.">
        <x-slot name="actions">
            <a href="{{ route('inventory.create') }}" class="t-btn-accent px-4 py-2 rounded-lg font-medium text-sm transition-colors shadow-sm flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                Add Product
            </a>
        </x-slot>
    </x-page-header>

    <!-- Filters and Tabs -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6">
        
        <div class="flex space-x-6 border-b t-border w-full sm:w-auto overflow-x-auto pb-px">
            @foreach ([
                'all' => 'All Products',
                'in_stock' => 'In Stock',
                'low_stock' => 'Low Stock',
                'out_of_stock' => 'Out of Stock',
            ] as $key => $label)
                <a href="{{ route('inventory.index', array_merge($filterParams, ['tab' => $key])) }}"
                   class="pb-2 text-sm font-medium whitespace-nowrap transition-colors {{ $tab === $key ? 't-text-primary border-b-2 border-[var(--color-accent)]' : 't-text-muted hover:t-text-primary border-b-2 border-transparent' }}">
                    {{ $label }} <span class="ml-1 text-xs {{ $tab === $key ? 't-accent-bg' : 't-badge' }} py-0.5 px-2 rounded-full">{{ $counts[$key] }}</span>
                </a>
            @endforeach
        </div>
        
        <div class="flex items-center gap-3 w-full sm:w-auto">
            @php
                // Filters shown in the panel (the tabs and search are separate controls).
                $panelFilters = array_intersect_key($filterParams, array_flip(['category_id', 'min_price', 'max_price']));
            @endphp

            <div class="relative" x-data="{ open: false }" @keydown.escape.window="open = false">
                <button type="button" @click="open = !open" class="px-4 py-2 border t-border t-input rounded-lg text-sm font-medium shadow-sm hover:opacity-90 flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2a1 1 0 01-.293.707L14 13.414V19a1 1 0 01-.553.894l-4 2A1 1 0 018 21v-7.586L3.293 6.707A1 1 0 013 6V4z" />
                    </svg>
                    Filter
                    @if (count($panelFilters))
                        <span class="t-accent-bg text-xs py-0.5 px-2 rounded-full">{{ count($panelFilters) }}</span>
                    @endif
                    <svg class="w-3 h-3 t-text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>
                </button>

                <div x-show="open" @click.away="open = false" style="display: none;" class="absolute right-0 mt-2 w-72 t-dropdown border rounded-xl p-4 z-50 theme-panel-enter">
                    <form method="GET" action="{{ route('inventory.index') }}" class="space-y-4">
                        {{-- Keep the active tab and search when applying filters --}}
                        <input type="hidden" name="tab" value="{{ $tab }}">
                        @if (request('search'))
                            <input type="hidden" name="search" value="{{ request('search') }}">
                        @endif

                        <div>
                            <label for="filter_category" class="block text-sm font-medium t-label mb-1">Category</label>
                            <select id="filter_category" name="category_id" class="w-full t-input rounded-md shadow-sm text-sm p-2 border">
                                <option value="">All categories</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" {{ (string) request('category_id') === (string) $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium t-label mb-1">Price range</label>
                            <div class="flex items-center gap-2">
                                <input type="number" step="0.01" min="0" name="min_price" value="{{ request('min_price') }}" placeholder="Min" class="w-full t-input rounded-md shadow-sm text-sm p-2 border" aria-label="Minimum price">
                                <span class="t-text-muted text-sm">to</span>
                                <input type="number" step="0.01" min="0" name="max_price" value="{{ request('max_price') }}" placeholder="Max" class="w-full t-input rounded-md shadow-sm text-sm p-2 border" aria-label="Maximum price">
                            </div>
                        </div>

                        <div class="flex items-center gap-2 pt-1">
                            <button type="submit" class="t-btn-accent flex-1 px-4 py-2 rounded-lg text-sm font-medium">Apply</button>
                            <a href="{{ route('inventory.index', array_filter(['tab' => $tab, 'search' => request('search')])) }}" class="t-btn-secondary border px-4 py-2 rounded-lg text-sm font-medium text-center">Clear</a>
                        </div>
                    </form>
                </div>
            </div>

            <a href="{{ route('inventory.export') }}" class="px-4 py-2 border t-border t-input rounded-lg text-sm font-medium shadow-sm hover:opacity-90 text-center">
                Export
            </a>
        </div>
    </div>

    <!-- Table -->
    <x-card class="p-0">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left t-stack-table">
                <thead class="text-xs uppercase t-table-head border-b">
                    <tr>
                        <th scope="col" class="px-6 py-4 font-semibold tracking-wider">Product</th>
                        <th scope="col" class="px-6 py-4 font-semibold tracking-wider">SKU</th>
                        <th scope="col" class="px-6 py-4 font-semibold tracking-wider">Category</th>
                        <th scope="col" class="px-6 py-4 font-semibold tracking-wider">Price</th>
                        <th scope="col" class="px-6 py-4 font-semibold tracking-wider">Stock</th>
                        <th scope="col" class="px-6 py-4 font-semibold tracking-wider">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($products as $product)
                        <tr class="t-table-row border-b">
                            <td data-label="Product" class="px-6 py-4 whitespace-nowrap">
                                <a href="{{ route('inventory.show', $product) }}" class="font-semibold t-text-primary hover:text-[var(--color-accent)] transition-colors">
                                    {{ $product->name }}
                                </a>
                            </td>
                            <td data-label="SKU" class="px-6 py-4 whitespace-nowrap t-text-secondary">
                                {{ $product->sku }}
                            </td>
                            <td data-label="Category" class="px-6 py-4 whitespace-nowrap t-text-secondary">
                                {{ $product->category->name ?? '-' }}
                            </td>
                            <td data-label="Price" class="px-6 py-4 whitespace-nowrap t-text-secondary">
                                ₱{{ number_format($product->price, 2) }}
                            </td>
                            <td data-label="Stock" class="px-6 py-4 whitespace-nowrap t-text-primary font-medium">
                                {{ $product->quantity }}
                            </td>
                            <td data-label="Status" class="px-6 py-4 whitespace-nowrap">
                                <x-status-badge :status="$product->stock_status" />
                            </td>
                        </tr>
                    @empty
                        <tr class="t-table-row">
                            <td colspan="6" class="px-6 py-12 text-center t-text-muted">
                                <svg class="mx-auto h-12 w-12 opacity-50" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                                </svg>
                                <p class="mt-2 text-sm font-medium t-text-primary">No products found</p>
                                <p class="mt-1 text-sm t-text-secondary">Get started by adding a new product.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        @if($products->hasPages())
            <div class="px-6 py-4 border-t t-border">
                {{ $products->links() }}
            </div>
        @endif
    </x-card>
</x-app-layout>

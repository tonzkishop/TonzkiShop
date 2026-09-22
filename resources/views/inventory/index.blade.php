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
            <a href="{{ route('inventory.index', ['tab' => 'all', 'search' => request('search')]) }}" 
               class="pb-2 text-sm font-medium whitespace-nowrap transition-colors {{ $tab === 'all' ? 't-text-primary border-b-2 border-[var(--color-accent)]' : 't-text-muted hover:t-text-primary border-b-2 border-transparent' }}">
                All Products <span class="ml-1 text-xs {{ $tab === 'all' ? 't-accent-bg' : 't-badge' }} py-0.5 px-2 rounded-full">{{ $counts['all'] }}</span>
            </a>
            
            <a href="{{ route('inventory.index', ['tab' => 'in_stock', 'search' => request('search')]) }}" 
               class="pb-2 text-sm font-medium whitespace-nowrap transition-colors {{ $tab === 'in_stock' ? 't-text-primary border-b-2 border-[var(--color-accent)]' : 't-text-muted hover:t-text-primary border-b-2 border-transparent' }}">
                In Stock <span class="ml-1 text-xs {{ $tab === 'in_stock' ? 't-accent-bg' : 't-badge' }} py-0.5 px-2 rounded-full">{{ $counts['in_stock'] }}</span>
            </a>
            
            <a href="{{ route('inventory.index', ['tab' => 'low_stock', 'search' => request('search')]) }}" 
               class="pb-2 text-sm font-medium whitespace-nowrap transition-colors {{ $tab === 'low_stock' ? 't-text-primary border-b-2 border-[var(--color-accent)]' : 't-text-muted hover:t-text-primary border-b-2 border-transparent' }}">
                Low Stock <span class="ml-1 text-xs {{ $tab === 'low_stock' ? 't-accent-bg' : 't-badge' }} py-0.5 px-2 rounded-full">{{ $counts['low_stock'] }}</span>
            </a>
            
            <a href="{{ route('inventory.index', ['tab' => 'out_of_stock', 'search' => request('search')]) }}" 
               class="pb-2 text-sm font-medium whitespace-nowrap transition-colors {{ $tab === 'out_of_stock' ? 't-text-primary border-b-2 border-[var(--color-accent)]' : 't-text-muted hover:t-text-primary border-b-2 border-transparent' }}">
                Out of Stock <span class="ml-1 text-xs {{ $tab === 'out_of_stock' ? 't-accent-bg' : 't-badge' }} py-0.5 px-2 rounded-full">{{ $counts['out_of_stock'] }}</span>
            </a>
        </div>
        
        <div class="flex items-center gap-3 w-full sm:w-auto">
            <button class="px-4 py-2 border t-border t-input rounded-lg text-sm font-medium shadow-sm hover:opacity-90">
                Filter
            </button>
            <a href="{{ route('inventory.export') }}" class="px-4 py-2 border t-border t-input rounded-lg text-sm font-medium shadow-sm hover:opacity-90 text-center">
                Export
            </a>
        </div>
    </div>

    <!-- Table -->
    <x-card class="p-0">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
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
                            <td class="px-6 py-4 whitespace-nowrap">
                                <a href="{{ route('inventory.show', $product) }}" class="font-semibold t-text-primary hover:text-[var(--color-accent)] transition-colors">
                                    {{ $product->name }}
                                </a>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap t-text-secondary">
                                {{ $product->sku }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap t-text-secondary">
                                {{ $product->category->name ?? '-' }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap t-text-secondary">
                                ₱{{ number_format($product->price, 2) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap t-text-primary font-medium">
                                {{ $product->quantity }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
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

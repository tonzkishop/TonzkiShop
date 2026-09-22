<x-app-layout>
    <x-page-header title="Product Details" subtitle="Inventory / Products / {{ $product->name }}">
        <x-slot name="actions">
            <a href="{{ route('inventory.edit', $product) }}" class="t-btn-accent px-4 py-2 rounded-lg font-medium text-sm transition-colors shadow-sm">
                Edit Product
            </a>
        </x-slot>
    </x-page-header>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        <!-- Left Side: Images -->
        <x-card class="t-card">
            <div class="aspect-[4/3] t-surface rounded-lg overflow-hidden flex items-center justify-center mb-4 border t-border">
                @if($product->primary_image)
                    <img src="{{ Storage::url($product->primary_image->storage_path) }}" alt="{{ $product->name }}" class="object-cover w-full h-full">
                @else
                    <div class="t-text-muted font-medium text-lg">No Image Available</div>
                @endif
            </div>
            
            <div class="grid grid-cols-4 gap-4">
                <!-- Gallery placeholders -->
                <div class="aspect-square t-surface border-2 border-[var(--color-accent)] rounded-lg"></div>
                <div class="aspect-square t-surface border t-border rounded-lg"></div>
                <div class="aspect-square t-surface border t-border rounded-lg"></div>
            </div>
        </x-card>

        <!-- Right Side: Details -->
        <x-card>
            <div class="mb-4">
                <x-status-badge :status="$product->stock_status" class="mb-3" />
                <h1 class="text-3xl font-bold t-text-heading">{{ $product->name }}</h1>
                <div class="text-sm t-text-muted mt-1 flex gap-2 items-center">
                    <span>SKU: {{ $product->sku }}</span>
                    <span>&middot;</span>
                    <span>{{ $product->category->name ?? 'Uncategorized' }}</span>
                </div>
            </div>
            
            <div class="text-4xl font-semibold t-accent my-6">
                ${{ number_format($product->price, 2) }}
            </div>
            
            <p class="t-text-secondary leading-relaxed mb-8">
                {{ $product->description ?: 'High-performance radial mount brake caliper engineered for precise stopping power, exceptional heat dissipation, and consistent feel.' }}
            </p>
            
            <div class="grid grid-cols-2 gap-4 mb-8">
                <div class="border t-border rounded-lg p-4 relative">
                    <div class="absolute top-4 right-4 w-2 h-2 rounded-full bg-blue-500"></div>
                    <div class="text-xs font-semibold t-text-muted uppercase tracking-wider mb-2">In Stock</div>
                    <div class="text-3xl font-semibold t-text-heading mb-1">{{ $product->quantity }}</div>
                    <div class="text-xs t-success">Warehouse A</div>
                </div>
                
                <div class="border t-border rounded-lg p-4 relative">
                    <div class="absolute top-4 right-4 w-2 h-2 rounded-full bg-blue-500"></div>
                    <div class="text-xs font-semibold t-text-muted uppercase tracking-wider mb-2">Sold</div>
                    <div class="text-3xl font-semibold t-text-heading mb-1">{{ $soldCount ?? 0 }}</div>
                    <div class="text-xs t-success">Last 90 days</div>
                </div>
            </div>
            
            <a href="{{ route('sales.create', ['product' => $product->sku]) }}" class="inline-block t-btn-accent px-6 py-2 rounded-lg font-medium text-sm transition-colors shadow-sm">
                Add to Sale
            </a>
        </x-card>
    </div>
</x-app-layout>

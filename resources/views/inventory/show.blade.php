<x-app-layout>
    <x-page-header title="Product Details" subtitle="Inventory / Products / {{ $product->name }}">
        <x-slot name="actions">
            <a href="{{ route('inventory.edit', $product) }}" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-medium text-sm transition-colors shadow-sm">
                Edit Product
            </a>
        </x-slot>
    </x-page-header>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        <!-- Left Side: Images -->
        <x-card class="bg-white">
            <div class="aspect-[4/3] bg-gray-100 rounded-lg overflow-hidden flex items-center justify-center mb-4 border border-gray-200">
                @if($product->primary_image)
                    <img src="{{ Storage::url($product->primary_image->storage_path) }}" alt="{{ $product->name }}" class="object-cover w-full h-full">
                @else
                    <div class="text-gray-400 font-medium text-lg">No Image Available</div>
                @endif
            </div>
            
            <div class="grid grid-cols-4 gap-4">
                <!-- Gallery placeholders -->
                <div class="aspect-square bg-gray-50 border-2 border-blue-500 rounded-lg"></div>
                <div class="aspect-square bg-gray-50 border border-gray-200 rounded-lg"></div>
                <div class="aspect-square bg-gray-50 border border-gray-200 rounded-lg"></div>
            </div>
        </x-card>

        <!-- Right Side: Details -->
        <x-card>
            <div class="mb-4">
                <x-status-badge :status="$product->stock_status" class="mb-3" />
                <h1 class="text-3xl font-bold text-gray-900">{{ $product->name }}</h1>
                <div class="text-sm text-gray-500 mt-1 flex gap-2 items-center">
                    <span>SKU: {{ $product->sku }}</span>
                    <span>&middot;</span>
                    <span>{{ $product->category->name ?? 'Uncategorized' }}</span>
                </div>
            </div>
            
            <div class="text-4xl font-semibold text-blue-600 my-6">
                ${{ number_format($product->price, 2) }}
            </div>
            
            <p class="text-gray-600 leading-relaxed mb-8">
                {{ $product->description ?: 'High-performance radial mount brake caliper engineered for precise stopping power, exceptional heat dissipation, and consistent feel.' }}
            </p>
            
            <div class="grid grid-cols-2 gap-4 mb-8">
                <div class="border border-gray-200 rounded-lg p-4 relative">
                    <div class="absolute top-4 right-4 w-2 h-2 rounded-full bg-blue-500"></div>
                    <div class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">In Stock</div>
                    <div class="text-3xl font-semibold text-gray-900 mb-1">{{ $product->quantity }}</div>
                    <div class="text-xs text-green-600">Warehouse A</div>
                </div>
                
                <div class="border border-gray-200 rounded-lg p-4 relative">
                    <div class="absolute top-4 right-4 w-2 h-2 rounded-full bg-blue-500"></div>
                    <div class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">Sold</div>
                    <div class="text-3xl font-semibold text-gray-900 mb-1">{{ $soldCount ?? 0 }}</div>
                    <div class="text-xs text-green-600">Last 90 days</div>
                </div>
            </div>
            
            <a href="{{ route('sales.create', ['product' => $product->sku]) }}" class="inline-block bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium text-sm transition-colors shadow-sm">
                Add to Sale
            </a>
        </x-card>
    </div>
</x-app-layout>

<x-app-layout>
    <x-page-header title="New Sale" subtitle="Create a new sales order" />

    <div x-data="saleCart()">
        <form action="{{ route('sales.store') }}" method="POST" id="saleForm">
            @csrf
            
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Left side: Search & Cart -->
                <div class="lg:col-span-2 space-y-6">
                    
                    <!-- Search Products -->
                    <x-card>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <svg class="h-5 w-5 t-text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                            </div>
                            <input 
                                type="text" 
                                x-model="searchQuery" 
                                @input.debounce.300ms="searchProducts()"
                                placeholder="Search products by name or SKU..." 
                                class="pl-10 w-full t-input rounded-md shadow-sm text-lg py-3"
                            >
                            
                            <!-- Search Results Dropdown -->
                            <div x-show="searchResults.length > 0 && searchQuery.length > 0" @click.away="searchResults = []" class="absolute z-10 mt-1 w-full t-card shadow-lg max-h-60 rounded-md py-1 text-base border t-border overflow-auto focus:outline-none sm:text-sm">
                                <template x-for="product in searchResults" :key="product.id">
                                    <div @click="addToCart(product)" class="cursor-pointer select-none relative py-3 pl-3 pr-9 hover:bg-[var(--color-bg-hover)] border-b t-border-light flex justify-between items-center">
                                        <div>
                                            <span class="font-medium block truncate t-text-heading" x-text="product.name"></span>
                                            <span class="text-xs t-text-muted mt-1" x-text="'SKU: ' + product.sku + ' • Stock: ' + product.quantity"></span>
                                        </div>
                                        <div class="font-bold t-text-heading pr-4" x-text="'$' + parseFloat(product.price).toFixed(2)"></div>
                                    </div>
                                </template>
                            </div>
                            <div x-show="isSearching" class="absolute right-3 top-3.5">
                                <svg class="animate-spin h-5 w-5 t-accent" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                            </div>
                        </div>
                    </x-card>

                    <!-- Cart -->
                    <x-card class="min-h-[300px]">
                        <x-slot name="header">Order Items</x-slot>
                        
                        <div x-show="cart.length === 0" class="flex flex-col items-center justify-center py-12 t-text-muted">
                            <svg class="w-16 h-16 mb-4 t-text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                            <p class="text-lg font-medium t-text-muted">Cart is empty</p>
                            <p class="text-sm mt-1">Search for products to add them to this sale</p>
                        </div>
                        
                        <div x-show="cart.length > 0">
                            <div class="overflow-x-auto">
                                <table class="w-full text-sm text-left">
                                    <thead class="text-xs t-text-muted uppercase border-b t-border">
                                        <tr>
                                            <th scope="col" class="pb-3 font-semibold w-1/2">Product</th>
                                            <th scope="col" class="pb-3 font-semibold text-center w-1/4">Qty</th>
                                            <th scope="col" class="pb-3 font-semibold text-right w-1/6">Price</th>
                                            <th scope="col" class="pb-3 font-semibold text-right w-1/6">Total</th>
                                            <th scope="col" class="pb-3 font-semibold"></th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-[var(--color-border-light)]">
                                        <template x-for="(item, index) in cart" :key="item.id">
                                            <tr>
                                                <td class="py-4">
                                                    <div class="font-medium t-text-heading" x-text="item.name"></div>
                                                    <div class="text-xs t-text-muted mt-0.5" x-text="'SKU: ' + item.sku"></div>
                                                    <!-- Hidden inputs for form submission -->
                                                    <input type="hidden" :name="'items['+index+'][product_id]'" :value="item.id">
                                                </td>
                                                <td class="py-4 text-center">
                                                    <div class="flex items-center justify-center border t-border rounded-md w-24 mx-auto overflow-hidden">
                                                        <button type="button" @click="decrementQty(item.id)" class="px-2 py-1 t-surface t-text-secondary hover:bg-[var(--color-bg-hover)] focus:outline-none">-</button>
                                                        <input type="number" :name="'items['+index+'][quantity]'" x-model.number="item.quantity" @change="validateQty(item)" min="1" :max="item.max_quantity" class="w-10 text-center border-0 p-1 text-sm focus:ring-0">
                                                        <button type="button" @click="incrementQty(item.id)" class="px-2 py-1 t-surface t-text-secondary hover:bg-[var(--color-bg-hover)] focus:outline-none">+</button>
                                                    </div>
                                                </td>
                                                <td class="py-4 text-right t-text-secondary" x-text="'$' + parseFloat(item.price).toFixed(2)"></td>
                                                <td class="py-4 text-right font-medium t-text-heading" x-text="'$' + (item.price * item.quantity).toFixed(2)"></td>
                                                <td class="py-4 text-right pl-2">
                                                    <button type="button" @click="removeFromCart(item.id)" class="t-danger hover:opacity-75 focus:outline-none">
                                                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                                    </button>
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </x-card>
                </div>

                <!-- Right side: Summary & Customer -->
                <div class="space-y-6">
                    <x-card>
                        <x-slot name="header">Customer</x-slot>
                        
                        <div class="space-y-4">
                            <div>
                                <select name="customer_id" class="w-full t-input rounded-md shadow-sm sm:text-sm p-2 border">
                                    <option value="">Walk-in Customer (No account)</option>
                                    @foreach($customers as $customer)
                                        <option value="{{ $customer->id }}">{{ $customer->name }} ({{ $customer->phone ?? $customer->email ?? 'No contact info' }})</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </x-card>

                    <x-card>
                        <x-slot name="header">Order Summary</x-slot>
                        
                        <div class="space-y-3 pt-2">
                            <div class="flex justify-between text-sm">
                                <span class="t-text-muted">Subtotal</span>
                                <span class="font-medium t-text-heading" x-text="'$' + subtotal.toFixed(2)">$0.00</span>
                            </div>
                            <div class="flex justify-between text-sm">
                                <span class="t-text-muted">Tax (8%)</span>
                                <span class="font-medium t-text-heading" x-text="'$' + tax.toFixed(2)">$0.00</span>
                            </div>
                            
                            <div class="pt-3 mt-3 border-t t-border">
                                <div class="flex justify-between items-center">
                                    <span class="font-bold t-text-heading text-lg">Total</span>
                                    <span class="font-bold t-accent text-2xl" x-text="'$' + total.toFixed(2)">$0.00</span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mt-6">
                            <button type="submit" :disabled="cart.length === 0" :class="cart.length === 0 ? 'opacity-50 cursor-not-allowed' : 'hover:bg-blue-700'" class="w-full bg-blue-600 text-white px-4 py-3 rounded-lg font-bold text-sm transition-colors shadow-sm flex justify-center items-center">
                                <svg class="w-5 h-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                                Complete Sale
                            </button>
                        </div>
                        
                        @if($errors->any())
                            <div class="mt-4 p-3 t-danger-bg border rounded text-sm">
                                <ul class="list-disc pl-4 space-y-1">
                                    @foreach($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </x-card>
                </div>
            </div>
        </form>
    </div>

    @push('scripts')
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('saleCart', () => ({
                searchQuery: '',
                isSearching: false,
                searchResults: [],
                cart: [],
                taxRate: 0.08, // 8% tax
                
                @if(isset($preselectedProduct) && $preselectedProduct)
                init() {
                    this.addToCart({
                        id: {{ $preselectedProduct->id }},
                        name: '{{ addslashes($preselectedProduct->name) }}',
                        sku: '{{ $preselectedProduct->sku }}',
                        price: {{ $preselectedProduct->price }},
                        quantity: {{ $preselectedProduct->quantity }},
                    });
                },
                @endif
                
                get subtotal() {
                    return this.cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
                },
                
                get tax() {
                    return this.subtotal * this.taxRate;
                },
                
                get total() {
                    return this.subtotal + this.tax;
                },
                
                async searchProducts() {
                    if (this.searchQuery.length < 2) {
                        this.searchResults = [];
                        return;
                    }
                    
                    this.isSearching = true;
                    
                    try {
                        const response = await fetch(`/api/products/search?q=${encodeURIComponent(this.searchQuery)}`);
                        if (response.ok) {
                            this.searchResults = await response.json();
                        }
                    } catch (error) {
                        console.error("Search failed", error);
                    } finally {
                        this.isSearching = false;
                    }
                },
                
                addToCart(product) {
                    if (product.quantity <= 0) {
                        alert('This product is out of stock.');
                        return;
                    }
                    
                    const existingItemIndex = this.cart.findIndex(item => item.id === product.id);
                    
                    if (existingItemIndex !== -1) {
                        if (this.cart[existingItemIndex].quantity < product.quantity) {
                            this.cart[existingItemIndex].quantity++;
                        } else {
                            alert(`Only ${product.quantity} units available in stock.`);
                        }
                    } else {
                        this.cart.push({
                            id: product.id,
                            name: product.name,
                            sku: product.sku,
                            price: product.price,
                            max_quantity: product.quantity,
                            quantity: 1
                        });
                    }
                    
                    this.searchQuery = '';
                    this.searchResults = [];
                },
                
                removeFromCart(id) {
                    this.cart = this.cart.filter(item => item.id !== id);
                },
                
                incrementQty(id) {
                    const item = this.cart.find(i => i.id === id);
                    if (item && item.quantity < item.max_quantity) {
                        item.quantity++;
                    }
                },
                
                decrementQty(id) {
                    const item = this.cart.find(i => i.id === id);
                    if (item && item.quantity > 1) {
                        item.quantity--;
                    }
                },
                
                validateQty(item) {
                    if (item.quantity < 1) item.quantity = 1;
                    if (item.quantity > item.max_quantity) {
                        item.quantity = item.max_quantity;
                        alert(`Only ${item.max_quantity} units available in stock.`);
                    }
                }
            }));
        });
    </script>
    @endpush
</x-app-layout>

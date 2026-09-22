<x-app-layout>
    <x-page-header title="Sale Details" subtitle="Sales / {{ $sale->order_number }}">
    </x-page-header>

    @if(session('success'))
        <div class="mb-6 p-4 bg-green-50 border border-green-200 text-green-700 rounded-lg text-sm flex items-center gap-2">
            <svg class="w-5 h-5 text-green-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
            {{ session('success') }}
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Main details (Left column) -->
        <div class="lg:col-span-2 space-y-6">
            
            <x-card>
                <div class="flex justify-between items-start mb-6 border-b border-gray-100 pb-6">
                    <div>
                        <h2 class="text-xl font-bold text-gray-900">Order {{ $sale->order_number }}</h2>
                        <p class="text-sm text-gray-500 mt-1">Placed on {{ $sale->created_at->format('F d, Y \a\t g:i A') }}</p>
                    </div>
                    @php
                        $statusClasses = match($sale->status) {
                            'completed' => 'bg-green-100 text-green-800',
                            'pending' => 'bg-yellow-100 text-yellow-800',
                            'cancelled' => 'bg-red-100 text-red-800',
                            default => 'bg-gray-100 text-gray-800',
                        };
                    @endphp
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium {{ $statusClasses }}">
                        {{ ucfirst($sale->status) }}
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="text-xs text-gray-500 uppercase bg-gray-50">
                            <tr>
                                <th scope="col" class="px-4 py-3 font-semibold">Product</th>
                                <th scope="col" class="px-4 py-3 font-semibold text-center">Qty</th>
                                <th scope="col" class="px-4 py-3 font-semibold text-right">Unit Price</th>
                                <th scope="col" class="px-4 py-3 font-semibold text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach($sale->items as $item)
                                <tr>
                                    <td class="px-4 py-4">
                                        <div class="flex items-center gap-3">
                                            @if($item->product && $item->product->primary_image)
                                                <img src="{{ Storage::url($item->product->primary_image->storage_path) }}" class="w-10 h-10 rounded-md object-cover bg-gray-100">
                                            @else
                                                <div class="w-10 h-10 rounded-md bg-gray-100 flex items-center justify-center">
                                                    <svg class="w-5 h-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                                                </div>
                                            @endif
                                            <div>
                                                @if($item->product)
                                                    <a href="{{ route('inventory.show', $item->product) }}" class="font-medium text-gray-900 hover:text-blue-600 hover:underline">{{ $item->product->name }}</a>
                                                    <div class="text-xs text-gray-500 mt-0.5">SKU: {{ $item->product->sku }}</div>
                                                @else
                                                    <span class="font-medium text-gray-900">Unknown Product</span>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-4 text-center text-gray-700 font-medium">
                                        {{ $item->quantity }}
                                    </td>
                                    <td class="px-4 py-4 text-right text-gray-700">
                                        ${{ number_format($item->unit_price, 2) }}
                                    </td>
                                    <td class="px-4 py-4 text-right font-medium text-gray-900">
                                        ${{ number_format($item->subtotal, 2) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-gray-50 border-t border-gray-200">
                            <tr>
                                <td colspan="3" class="px-4 py-3 text-right font-medium text-gray-500">Subtotal</td>
                                <td class="px-4 py-3 text-right font-medium text-gray-900">${{ number_format($sale->subtotal, 2) }}</td>
                            </tr>
                            <tr>
                                <td colspan="3" class="px-4 py-3 text-right font-medium text-gray-500">Tax ({{ $sale->tax_rate * 100 }}%)</td>
                                <td class="px-4 py-3 text-right font-medium text-gray-900">${{ number_format($sale->tax_amount, 2) }}</td>
                            </tr>
                            <tr>
                                <td colspan="3" class="px-4 py-4 text-right text-base font-bold text-gray-900">Total</td>
                                <td class="px-4 py-4 text-right text-lg font-bold text-blue-600">${{ number_format($sale->total, 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </x-card>
        </div>

        <!-- Sidebar details (Right column) -->
        <div class="space-y-6">
            <x-card>
                <x-slot name="header">Customer</x-slot>
                
                @if($sale->customer)
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-10 h-10 rounded-full bg-blue-100 flex items-center justify-center text-blue-700 font-bold">
                            {{ substr($sale->customer->name, 0, 1) }}
                        </div>
                        <div>
                            <div class="font-medium text-gray-900">
                                <a href="{{ route('customers.show', $sale->customer) }}" class="hover:text-blue-600 hover:underline">
                                    {{ $sale->customer->name }}
                                </a>
                            </div>
                            <div class="text-sm text-gray-500">{{ $sale->customer->email ?? 'No email' }}</div>
                        </div>
                    </div>
                    
                    <div class="text-sm text-gray-700">
                        <div class="font-medium text-gray-500 mb-1 text-xs uppercase tracking-wider">Contact Info</div>
                        @if($sale->customer->phone)
                            <div class="mb-1">{{ $sale->customer->phone }}</div>
                        @endif
                        @if($sale->customer->address)
                            <div class="text-gray-500">{{ $sale->customer->address }}</div>
                        @endif
                    </div>
                @else
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-full bg-gray-100 flex items-center justify-center text-gray-500">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                        </div>
                        <div class="font-medium text-gray-900">Walk-in Customer</div>
                    </div>
                @endif
            </x-card>

            <x-card>
                <x-slot name="header">Sale Information</x-slot>
                <dl class="space-y-3 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-gray-500">Sales Rep</dt>
                        <dd class="font-medium text-gray-900">{{ $sale->creator->name ?? 'System' }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-gray-500">Payment Status</dt>
                        <dd class="font-medium text-green-600">Paid</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-gray-500">Payment Method</dt>
                        <dd class="font-medium text-gray-900">Cash/Card</dd>
                    </div>
                </dl>
            </x-card>
            
            <div class="flex gap-3">
                <button onclick="window.print()" class="flex-1 bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 py-2 rounded-lg font-medium text-sm transition-colors shadow-sm flex justify-center items-center">
                    <svg class="w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2-2v4h10z" /></svg>
                    Print Receipt
                </button>
            </div>
        </div>
    </div>
</x-app-layout>

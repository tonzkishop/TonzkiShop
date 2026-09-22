<x-app-layout>
    <x-page-header title="Sale Details" subtitle="Sales / {{ $sale->order_number }}">
    </x-page-header>

    @if(session('success'))
        <div class="mb-6 p-4 t-success-bg border rounded-lg text-sm flex items-center gap-2">
            <svg class="w-5 h-5 t-success shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
            {{ session('success') }}
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Main details (Left column) -->
        <div class="lg:col-span-2 space-y-6">
            
            <x-card>
                <div class="flex justify-between items-start mb-6 border-b t-border-light pb-6">
                    <div>
                        <h2 class="text-xl font-bold t-text-heading">Order {{ $sale->order_number }}</h2>
                        <p class="text-sm t-text-muted mt-1">Placed on {{ $sale->created_at->format('F d, Y \a\t g:i A') }}</p>
                    </div>
                    @php
                        $statusClasses = match($sale->status) {
                            'completed' => 't-success-bg',
                            'pending' => 't-warning-bg',
                            'cancelled' => 't-danger-bg',
                            default => 't-badge',
                        };
                    @endphp
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium {{ $statusClasses }}">
                        {{ ucfirst($sale->status) }}
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="text-xs t-text-muted uppercase t-surface">
                            <tr>
                                <th scope="col" class="px-4 py-3 font-semibold">Product</th>
                                <th scope="col" class="px-4 py-3 font-semibold text-center">Qty</th>
                                <th scope="col" class="px-4 py-3 font-semibold text-right">Unit Price</th>
                                <th scope="col" class="px-4 py-3 font-semibold text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[var(--color-border-light)]">
                            @foreach($sale->items as $item)
                                <tr>
                                    <td class="px-4 py-4">
                                        <div class="flex items-center gap-3">
                                            @if($item->product && $item->product->primary_image)
                                                <img src="{{ Storage::url($item->product->primary_image->storage_path) }}" class="w-10 h-10 rounded-md object-cover t-surface">
                                            @else
                                                <div class="w-10 h-10 rounded-md t-surface flex items-center justify-center">
                                                    <svg class="w-5 h-5 t-text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                                                </div>
                                            @endif
                                            <div>
                                                @if($item->product)
                                                    <a href="{{ route('inventory.show', $item->product) }}" class="font-medium t-text-heading hover:text-[var(--color-accent)] hover:underline">{{ $item->product->name }}</a>
                                                    <div class="text-xs t-text-muted mt-0.5">SKU: {{ $item->product->sku }}</div>
                                                @else
                                                    <span class="font-medium t-text-heading">Unknown Product</span>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-4 text-center t-text-secondary font-medium">
                                        {{ $item->quantity }}
                                    </td>
                                    <td class="px-4 py-4 text-right t-text-secondary">
                                        ${{ number_format($item->unit_price, 2) }}
                                    </td>
                                    <td class="px-4 py-4 text-right font-medium t-text-heading">
                                        ${{ number_format($item->subtotal, 2) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="t-surface border-t t-border">
                            <tr>
                                <td colspan="3" class="px-4 py-3 text-right font-medium t-text-muted">Subtotal</td>
                                <td class="px-4 py-3 text-right font-medium t-text-heading">${{ number_format($sale->subtotal, 2) }}</td>
                            </tr>
                            <tr>
                                <td colspan="3" class="px-4 py-3 text-right font-medium t-text-muted">Tax ({{ $sale->tax_rate * 100 }}%)</td>
                                <td class="px-4 py-3 text-right font-medium t-text-heading">${{ number_format($sale->tax_amount, 2) }}</td>
                            </tr>
                            <tr>
                                <td colspan="3" class="px-4 py-4 text-right text-base font-bold t-text-heading">Total</td>
                                <td class="px-4 py-4 text-right text-lg font-bold t-accent">${{ number_format($sale->total, 2) }}</td>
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
                        <div class="w-10 h-10 rounded-full t-avatar flex items-center justify-center font-bold">
                            {{ substr($sale->customer->name, 0, 1) }}
                        </div>
                        <div>
                            <div class="font-medium t-text-heading">
                                <a href="{{ route('customers.show', $sale->customer) }}" class="hover:text-[var(--color-accent)] hover:underline">
                                    {{ $sale->customer->name }}
                                </a>
                            </div>
                            <div class="text-sm t-text-muted">{{ $sale->customer->email ?? 'No email' }}</div>
                        </div>
                    </div>
                    
                    <div class="text-sm t-text-secondary">
                        <div class="font-medium t-text-muted mb-1 text-xs uppercase tracking-wider">Contact Info</div>
                        @if($sale->customer->phone)
                            <div class="mb-1">{{ $sale->customer->phone }}</div>
                        @endif
                        @if($sale->customer->address)
                            <div class="t-text-muted">{{ $sale->customer->address }}</div>
                        @endif
                    </div>
                @else
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-full t-surface flex items-center justify-center t-text-muted">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                        </div>
                        <div class="font-medium t-text-heading">Walk-in Customer</div>
                    </div>
                @endif
            </x-card>

            <x-card>
                <x-slot name="header">Sale Information</x-slot>
                <dl class="space-y-3 text-sm">
                    <div class="flex justify-between">
                        <dt class="t-text-muted">Sales Rep</dt>
                        <dd class="font-medium t-text-heading">{{ $sale->creator->name ?? 'System' }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="t-text-muted">Payment Status</dt>
                        <dd class="font-medium t-success">Paid</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="t-text-muted">Payment Method</dt>
                        <dd class="font-medium t-text-heading">Cash/Card</dd>
                    </div>
                </dl>
            </x-card>
            
            <div class="flex gap-3">
                <button onclick="window.print()" class="flex-1 t-btn-secondary border py-2 rounded-lg font-medium text-sm transition-colors shadow-sm flex justify-center items-center">
                    <svg class="w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2-2v4h10z" /></svg>
                    Print Receipt
                </button>
            </div>
        </div>
    </div>
</x-app-layout>

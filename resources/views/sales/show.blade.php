<x-app-layout>
    <x-page-header :title="'Order '.$sale->order_number" :subtitle="'Placed '.$sale->created_at->format('F j, Y \a\t g:i A')" :back="route('sales.index')" back-label="Sales">
        <x-button variant="secondary" onclick="window.print()" data-print-hide>
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" /></svg>
            Print receipt
        </x-button>
    </x-page-header>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6">
        <!-- Receipt -->
        <x-card class="lg:col-span-2" :flush="true">
            <div class="flex flex-wrap items-start justify-between gap-4 px-4 sm:px-6 py-5 border-b t-border">
                <div class="flex items-center gap-3">
                    <x-brand-mark class="w-10 h-10" />
                    <div>
                        <div class="font-semibold t-text-heading">{{ \App\Models\StoreSetting::getSettings()->store_name }}</div>
                        <div class="text-xs t-text-muted">Receipt for {{ $sale->order_number }}</div>
                    </div>
                </div>
                <x-status-badge :status="$sale->status" />
            </div>

            <div class="overflow-x-auto">
                <table class="t-table">
                    <thead>
                        <tr>
                            <th scope="col">Item</th>
                            <th scope="col" class="t-num">Qty</th>
                            <th scope="col" class="t-num">Unit price</th>
                            <th scope="col" class="t-num">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($sale->items as $item)
                            <tr>
                                <td>
                                    <div class="flex items-center gap-3">
                                        @if ($item->product && $item->product->primary_image)
                                            <img src="{{ $item->product->primary_image->public_url }}" alt="" class="w-10 h-10 rounded-lg object-cover border t-border shrink-0" data-print-hide>
                                        @else
                                            <span class="t-tone-neutral w-10 h-10 rounded-lg flex items-center justify-center shrink-0" aria-hidden="true" data-print-hide>
                                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg>
                                            </span>
                                        @endif
                                        <div class="min-w-0">
                                            @if ($item->product)
                                                <a href="{{ route('inventory.show', $item->product) }}" class="font-medium t-text-heading hover:text-[var(--color-accent)]">{{ $item->product->name }}</a>
                                                <div class="text-xs t-text-muted font-mono">{{ $item->product->sku }}</div>
                                            @else
                                                <span class="font-medium t-text-heading">Product no longer available</span>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="t-num t-text-heading">{{ $item->quantity }}</td>
                                <td class="t-num">@money($item->unit_price)</td>
                                <td class="t-num font-medium t-text-heading">@money($item->subtotal)</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Totals -->
            <div class="border-t t-border px-4 sm:px-6 py-5">
                <dl class="ml-auto max-w-xs space-y-2 text-sm">
                    <div class="flex justify-between gap-6">
                        <dt class="t-text-muted">Subtotal</dt>
                        <dd class="tabular-nums t-text-heading">@money($sale->subtotal)</dd>
                    </div>
                    <div class="flex justify-between gap-6">
                        <dt class="t-text-muted">Tax ({{ rtrim(rtrim(number_format($sale->tax_rate * 100, 2), '0'), '.') }}%)</dt>
                        <dd class="tabular-nums t-text-heading">@money($sale->tax_amount)</dd>
                    </div>
                    <div class="flex justify-between gap-6 pt-3 mt-1 border-t t-border">
                        <dt class="font-semibold t-text-heading">Total</dt>
                        <dd class="text-lg font-semibold tabular-nums t-text-heading">@money($sale->total)</dd>
                    </div>
                </dl>
            </div>
        </x-card>

        <!-- Side details -->
        <div class="space-y-4 sm:space-y-6">
            <x-card title="Customer">
                @if ($sale->customer)
                    <a href="{{ route('customers.show', $sale->customer) }}" class="flex items-center gap-3 group">
                        <x-avatar :name="$sale->customer->name" />
                        <div class="min-w-0">
                            <div class="font-medium t-text-heading group-hover:text-[var(--color-accent)] truncate">{{ $sale->customer->name }}</div>
                            <div class="text-sm t-text-muted truncate">{{ $sale->customer->email ?? 'No email on file' }}</div>
                        </div>
                    </a>
                    @if ($sale->customer->phone || $sale->customer->address)
                        <dl class="mt-4 pt-4 border-t t-border-light space-y-3 text-sm">
                            @if ($sale->customer->phone)
                                <div>
                                    <dt class="t-text-muted text-xs">Phone</dt>
                                    <dd class="t-text-heading">{{ $sale->customer->phone }}</dd>
                                </div>
                            @endif
                            @if ($sale->customer->address)
                                <div>
                                    <dt class="t-text-muted text-xs">Address</dt>
                                    <dd class="t-text-heading">{{ $sale->customer->address }}</dd>
                                </div>
                            @endif
                        </dl>
                    @endif
                @else
                    <div class="flex items-center gap-3">
                        <x-avatar name="Walk in" />
                        <div>
                            <div class="font-medium t-text-heading">Walk-in customer</div>
                            <div class="text-sm t-text-muted">No account attached</div>
                        </div>
                    </div>
                @endif
            </x-card>

            <x-card title="Order details">
                <dl class="space-y-3 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="t-text-muted">Status</dt>
                        <dd><x-status-badge :status="$sale->status" /></dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="t-text-muted">Items</dt>
                        <dd class="t-text-heading tabular-nums">{{ $sale->items->sum('quantity') }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="t-text-muted">Recorded by</dt>
                        <dd class="t-text-heading text-right">{{ $sale->creator->name ?? 'Unknown' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="t-text-muted">Date</dt>
                        <dd class="t-text-heading text-right">{{ $sale->created_at->format('M j, Y g:i A') }}</dd>
                    </div>
                </dl>
            </x-card>
        </div>
    </div>
</x-app-layout>

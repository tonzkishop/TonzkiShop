<x-app-layout>
    <x-page-header :title="($sale->isReturnOrExchange() ? $sale->type_label : 'Order').' '.$sale->order_number" :subtitle="'Placed '.$sale->created_at->copy()->setTimezone('Asia/Manila')->format('F j, Y \a\t g:i A')" :back="route('sales.index')" back-label="Sales">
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
                <x-status-badge :status="$sale->display_status" />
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
                                        @elseif ($item->isService())
                                            <span class="t-tone-accent w-10 h-10 rounded-lg flex items-center justify-center shrink-0" aria-hidden="true" data-print-hide>
                                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17L17.25 21A2.652 2.652 0 0021 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 11-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 004.486-6.336l-3.276 3.277a3.004 3.004 0 01-2.25-2.25l3.276-3.276a4.5 4.5 0 00-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085m-1.745 1.437L5.909 7.5H4.5L2.25 3.75l1.5-1.5L7.5 4.5v1.409l4.26 4.26m-1.745 1.437l1.745-1.437m6.615 8.206L15.75 15.75M4.867 19.125h.008v.008h-.008v-.008z" /></svg>
                                            </span>
                                        @else
                                            <span class="t-tone-neutral w-10 h-10 rounded-lg flex items-center justify-center shrink-0" aria-hidden="true" data-print-hide>
                                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg>
                                            </span>
                                        @endif
                                        <div class="min-w-0">
                                            @if ($item->product)
                                                <a href="{{ route('inventory.show', $item->product) }}" class="font-medium t-text-heading hover:text-[var(--color-accent)]">{{ $item->product->name }}</a>
                                                <div class="text-xs t-text-muted">
                                                    <span class="font-mono">{{ $item->product->sku }}</span>
                                                    @if ($sale->isReturnOrExchange())
                                                        · {{ $item->quantity < 0 ? 'Returned' : 'Given in exchange' }}
                                                    @endif
                                                </div>
                                                @unless ($sale->isReturnOrExchange())
                                                    @foreach ($item->returns->groupBy('sale.type') as $type => $adjustments)
                                                        <x-status-badge :status="($type === 'exchange' ? 'Exchanged' : 'Returned').' '.abs($adjustments->sum('quantity')).' of '.$item->quantity" class="mt-1" />
                                                    @endforeach
                                                @endunless
                                            @elseif ($item->isService())
                                                <span class="font-medium t-text-heading">{{ $item->name }}</span>
                                                <div class="text-xs t-text-muted">
                                                    Labor{{ $item->employee ? ' · by '.$item->employee->name : '' }}
                                                </div>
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
                        <dt class="t-text-muted">{{ $sale->type === 'exchange' ? 'Net tax on exchange' : 'Tax ('.rtrim(rtrim(number_format($sale->tax_rate * 100, 2), '0'), '.').'%)' }}</dt>
                        <dd class="tabular-nums t-text-heading">@money($sale->tax_amount)</dd>
                    </div>
                    <div class="flex justify-between gap-6 pt-3 mt-1 border-t t-border">
                        <dt class="font-semibold t-text-heading">
                            @if (! $sale->isReturnOrExchange())
                                Total
                            @elseif ($sale->total < 0)
                                Refunded to customer
                            @elseif ($sale->total > 0)
                                Paid by customer
                            @else
                                Balance
                            @endif
                        </dt>
                        <dd class="text-lg font-semibold tabular-nums t-text-heading">@money($sale->total)</dd>
                    </div>
                </dl>
            </div>
        </x-card>

        <!-- Side details -->
        <div class="space-y-4 sm:space-y-6">
            <x-card title="Customer">
                <div class="flex items-center gap-3">
                    <x-avatar :name="$sale->customer_name ?: 'Walk in'" />
                    <div class="min-w-0">
                        <div class="font-medium t-text-heading truncate">{{ $sale->customer_label }}</div>
                        <div class="text-sm t-text-muted truncate">
                            @if ($sale->customer_phone)
                                <a href="tel:{{ $sale->customer_phone }}" class="t-link">{{ $sale->customer_phone }}</a>
                            @else
                                No phone recorded
                            @endif
                        </div>
                    </div>
                </div>
            </x-card>

            <x-card title="Order details">
                <dl class="space-y-3 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="t-text-muted">Status</dt>
                        <dd><x-status-badge :status="$sale->display_status" /></dd>
                    </div>
                    @if ($sale->isReturnOrExchange())
                        <div class="flex justify-between gap-4">
                            <dt class="t-text-muted">Type</dt>
                            <dd class="t-text-heading">{{ $sale->type_label }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="t-text-muted">Reason</dt>
                            <dd class="t-text-heading">{{ $sale->return_reason_label }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="t-text-muted">Purchased</dt>
                            <dd class="t-text-heading">{{ $sale->purchase_date?->format('M j, Y') }}</dd>
                        </div>
                    @endif
                    @can('manage-shop')
                    @php $commission = $sale->items->sum('commission'); @endphp
                    @if ($commission > 0)
                        <div class="flex justify-between gap-4" data-print-hide>
                            <dt class="t-text-muted">Commission paid</dt>
                            <dd class="t-text-heading tabular-nums">@money($commission)</dd>
                        </div>
                    @endif
                    @endcan
                    <div class="flex justify-between gap-4">
                        <dt class="t-text-muted">Items</dt>
                        <dd class="t-text-heading tabular-nums">{{ $sale->items->sum(fn ($item) => abs($item->quantity)) }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="t-text-muted">Recorded by</dt>
                        <dd class="t-text-heading text-right">{{ $sale->creator->name ?? 'Unknown' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="t-text-muted">Date</dt>
                        <dd class="t-text-heading text-right">{{ $sale->created_at->copy()->setTimezone('Asia/Manila')->format('M j, Y g:i A') }}</dd>
                    </div>
                </dl>
            </x-card>
            @if ($sale->status === 'completed' && ! $sale->isReturnOrExchange())
                <div class="space-y-3" data-print-hide>
                    @foreach ($sale->items as $item)
                        @if ($item->product && $item->returnable_quantity > 0)
                            <div class="space-y-2">
                                <p class="text-sm font-medium t-text-heading">{{ $item->product->name }}</p>
                                <x-button variant="secondary" :href="route('sales.returns.create', ['sale_item_id' => $item->id])" class="w-full">
                                    Return / exchange<span class="sr-only"> {{ $item->product->name }}</span>
                                </x-button>
                            </div>
                        @endif
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-app-layout>

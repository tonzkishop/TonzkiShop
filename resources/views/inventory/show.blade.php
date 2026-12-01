<x-app-layout>
    @php
        $margin = auth()->user()->can('manage-shop') && $product->price > 0 ? ($product->price - $product->cost) / $product->price * 100 : 0;
        $images = $product->images;
    @endphp

    <x-page-header :title="$product->name" :subtitle="($product->category->name ?? 'Uncategorized').' · SKU '.$product->sku" :back="route('inventory.index')" back-label="Inventory">
        @can('manage-shop')
        <x-button variant="secondary" :href="route('inventory.edit', $product)">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
            Edit
        </x-button>
        @endcan
        @if ($product->quantity > 0)
            <x-button :href="route('sales.create', ['product' => $product->sku])">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                Sell this item
            </x-button>
        @endif
    </x-page-header>

    <div class="grid grid-cols-1 lg:grid-cols-5 gap-4 sm:gap-6">
        <!-- Images -->
        <x-card class="lg:col-span-2" :flush="true">
            @if ($images->isNotEmpty())
                <div x-data="{ active: 0 }" class="p-4">
                    <div class="aspect-[4/3] rounded-lg overflow-hidden t-surface border t-border">
                        @foreach ($images as $image)
                            <img x-show="active === {{ $loop->index }}" @if (! $loop->first) style="display: none;" @endif
                                 src="{{ $image->public_url }}" alt="{{ $product->name }}, image {{ $loop->iteration }}" class="w-full h-full object-cover">
                        @endforeach
                    </div>

                    @if ($images->count() > 1)
                        <div class="grid grid-cols-5 gap-2 mt-3">
                            @foreach ($images as $image)
                                <button type="button" @click="active = {{ $loop->index }}"
                                        class="aspect-square rounded-md overflow-hidden border-2 transition-colors"
                                        :class="active === {{ $loop->index }} ? 'border-[var(--color-accent)]' : 'border-transparent opacity-70 hover:opacity-100'"
                                        aria-label="Show image {{ $loop->iteration }}">
                                    <img src="{{ $image->public_url }}" alt="" class="w-full h-full object-cover">
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>
            @else
                <div class="aspect-[4/3] m-4 rounded-lg t-surface border border-dashed t-border flex flex-col items-center justify-center text-center p-6">
                    <svg class="w-10 h-10 t-text-muted mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                    <p class="text-sm font-medium t-text-heading">No photos yet</p>
                    @can('manage-shop')
                        <a href="{{ route('inventory.edit', $product) }}" class="mt-1 text-sm t-link">Add photos from Edit</a>
                    @endcan
                </div>
            @endif
        </x-card>

        <!-- Details -->
        <div class="lg:col-span-3 space-y-4 sm:space-y-6">
            <x-card>
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <div class="text-sm t-text-muted">Selling price</div>
                        <div class="text-3xl font-semibold tracking-tight t-text-heading tabular-nums">@money($product->price)</div>
                    </div>
                    <x-status-badge :status="$product->stock_status" class="mt-1" />
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mt-6">
                    <div class="rounded-lg border t-border p-3">
                        <div class="text-xs t-text-muted">In stock</div>
                        <div class="mt-1 text-xl font-semibold t-text-heading tabular-nums">{{ number_format($product->quantity) }}</div>
                    </div>
                    @can('manage-shop')
                    <div class="rounded-lg border t-border p-3">
                        <div class="text-xs t-text-muted">Sold</div>
                        <div class="mt-1 text-xl font-semibold t-text-heading tabular-nums">{{ number_format($soldCount ?? 0) }}</div>
                        <div class="text-xs t-text-muted">last 90 days</div>
                    </div>
                    <div class="rounded-lg border t-border p-3">
                        <div class="text-xs t-text-muted">Unit cost</div>
                        <div class="mt-1 text-xl font-semibold t-text-heading tabular-nums">@money($product->cost)</div>
                        <div class="text-xs t-text-muted">per item</div>
                    </div>
                    <div class="rounded-lg border t-border p-3">
                        <div class="text-xs t-text-muted">Margin</div>
                        <div class="mt-1 text-xl font-semibold tabular-nums {{ $margin >= 0 ? 't-success' : 't-danger' }}">{{ number_format($margin, 1) }}%</div>
                        <div class="text-xs t-text-muted">@money($product->price - $product->cost) each</div>
                    </div>
                    @endcan
                </div>

                @if ($product->quantity <= $product->minimum_stock)
                    <div class="mt-5 flex items-start gap-3 rounded-lg border p-3 text-sm {{ $product->quantity <= 0 ? 't-danger-bg' : 't-warning-bg' }}" role="status">
                        <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
                        <span>
                            @if ($product->quantity <= 0)
                                Out of stock — this item can't be sold until it's restocked.
                            @else
                                Only {{ $product->quantity }} left, at or below the minimum of {{ $product->minimum_stock }}. Consider reordering.
                            @endif
                        </span>
                    </div>
                @endif
            </x-card>

            <x-card title="Details">
                <dl>
                    <div class="t-dl-row">
                        <dt class="t-dl-term">Description</dt>
                        <dd class="t-dl-value">
                            @if ($product->description)
                                <span class="whitespace-pre-line leading-relaxed">{{ $product->description }}</span>
                            @else
                                <span class="t-text-muted">No description yet.</span>
                            @endif
                        </dd>
                    </div>
                    <div class="t-dl-row">
                        <dt class="t-dl-term">Category</dt>
                        <dd class="t-dl-value">{{ $product->category->name ?? 'Uncategorized' }}</dd>
                    </div>
                    @can('manage-shop')
                    <div class="t-dl-row">
                        <dt class="t-dl-term">Supplier</dt>
                        <dd class="t-dl-value">
                            @if ($product->supplier)
                                <a href="{{ route('suppliers.show', $product->supplier) }}" class="t-link">{{ $product->supplier->name }}</a>
                                @if ($product->supplier->contact_person || $product->supplier->phone)
                                    <span class="block text-xs t-text-muted mt-0.5">{{ collect([$product->supplier->contact_person, $product->supplier->phone])->filter()->implode(' · ') }}</span>
                                @endif
                            @else
                                <span class="t-text-muted">No supplier set</span>
                                <a href="{{ route('inventory.edit', $product) }}" class="t-link text-sm ml-1">Add one</a>
                            @endif
                        </dd>
                    </div>
                    @endcan
                    <div class="t-dl-row">
                        <dt class="t-dl-term">SKU</dt>
                        <dd class="t-dl-value font-mono text-sm">{{ $product->sku }}</dd>
                    </div>
                    <div class="t-dl-row">
                        <dt class="t-dl-term">Listing status</dt>
                        <dd class="t-dl-value"><x-status-badge :status="$product->status" /></dd>
                    </div>
                    <div class="t-dl-row">
                        <dt class="t-dl-term">Last updated</dt>
                        <dd class="t-dl-value" title="{{ $product->updated_at->copy()->setTimezone('Asia/Manila')->format('M d, Y g:i A') }}">{{ $product->updated_at->diffForHumans() }}</dd>
                    </div>
                </dl>
            </x-card>
        </div>
    </div>

    @can('manage-shop')
        <x-card class="mt-4 sm:mt-6" title="Stock history" description="Recent stock ins, stock outs, and sales activity." :flush="true">
            @if ($stockMovements->isEmpty())
                <x-empty-state title="No stock changes yet" description="Stock ins, stock outs, and sales for this product will appear here." />
            @else
                <div class="overflow-x-auto">
                    <table class="t-table t-stack-table">
                        <thead>
                            <tr>
                                <th scope="col">Date</th>
                                <th scope="col">Type</th>
                                <th scope="col" class="t-num">Change</th>
                                <th scope="col" class="t-num">Stock</th>
                                <th scope="col">Reason</th>
                                <th scope="col">By</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($stockMovements as $movement)
                                <tr>
                                    <td data-label="Date" class="whitespace-nowrap">{{ $movement->created_at->copy()->setTimezone(\App\Support\ShopDate::TIMEZONE)->format('M j, Y g:i A') }}</td>
                                    <td data-label="Type"><x-status-badge :status="$movement->type_label" /></td>
                                    <td data-label="Change" class="t-num font-semibold {{ $movement->quantity > 0 ? 't-success' : ($movement->quantity < 0 ? 't-danger' : 't-text-heading') }}">
                                        {{ $movement->quantity > 0 ? '+'.number_format($movement->quantity) : number_format($movement->quantity) }}
                                    </td>
                                    <td data-label="Stock" class="t-num whitespace-nowrap">{{ number_format($movement->previous_quantity) }} &rarr; {{ number_format($movement->new_quantity) }}</td>
                                    <td data-label="Reason" class="t-text-heading">{{ $movement->reason ?: '—' }}</td>
                                    <td data-label="By" class="whitespace-nowrap">{{ $movement->creator->name ?? 'System' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>
    @endcan
</x-app-layout>

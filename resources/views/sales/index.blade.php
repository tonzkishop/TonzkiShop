<x-app-layout>
    <x-page-header title="Sales" subtitle="Every order recorded at the counter.">
        <x-button :href="route('sales.create')">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
            New sale
        </x-button>
    </x-page-header>

    @php $currentStatus = request('status', 'all'); @endphp

    <!-- Status tabs (keep the current search) -->
    <nav class="t-tabs mb-5" aria-label="Order status">
        @foreach (['all' => 'All orders', 'completed' => 'Completed', 'pending' => 'Pending', 'cancelled' => 'Cancelled'] as $key => $label)
            <x-tab :href="route('sales.index', array_filter(['status' => $key === 'all' ? null : $key, 'search' => request('search')]))" :active="$currentStatus === $key" :count="$counts[$key]">{{ $label }}</x-tab>
        @endforeach
    </nav>

    <x-card :flush="true">
        <!-- Toolbar -->
        <div class="flex flex-col sm:flex-row sm:items-center gap-3 px-4 sm:px-6 py-4 border-b t-border">
            <form action="{{ route('sales.index') }}" method="GET" class="relative flex-1 max-w-md" role="search">
                @if (request('status'))
                    <input type="hidden" name="status" value="{{ request('status') }}">
                @endif
                <span class="pointer-events-none absolute inset-y-0 left-0 pl-3 flex items-center t-text-muted">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                </span>
                <label for="sales_search" class="sr-only">Search sales</label>
                <input id="sales_search" type="search" name="search" value="{{ request('search') }}" placeholder="Order number or customer…" class="t-input t-control t-control-icon">
            </form>
            @if (request('search'))
                <a href="{{ route('sales.index', array_filter(['status' => request('status')])) }}" class="text-sm font-medium t-link">Clear search</a>
            @endif
        </div>

        @if ($sales->isEmpty())
            @if (request('search') || request('status'))
                <x-empty-state title="No sales match" description="Try another order number, customer name, or status.">
                    <x-button variant="secondary" size="sm" :href="route('sales.index')">Clear filters</x-button>
                </x-empty-state>
            @else
                <x-empty-state title="No sales yet" description="Record your first sale to see it here.">
                    <x-button size="sm" :href="route('sales.create')">New sale</x-button>
                </x-empty-state>
            @endif
        @else
            <div class="overflow-x-auto">
                <table class="t-table t-stack-table">
                    <thead>
                        <tr>
                            <th scope="col">Order</th>
                            <th scope="col">Customer</th>
                            <th scope="col">Date</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="t-num">Total</th>
                            <th scope="col"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($sales as $sale)
                            <tr>
                                <td data-label="Order">
                                    <a href="{{ route('sales.show', $sale) }}" class="font-semibold t-text-heading hover:text-[var(--color-accent)] transition-colors">{{ $sale->order_number }}</a>
                                </td>
                                <td data-label="Customer">
                                    <div class="flex items-center gap-2.5">
                                        <x-avatar :name="$sale->customer->name ?? 'Walk-in'" size="sm" />
                                        @if ($sale->customer)
                                            <a href="{{ route('customers.show', $sale->customer) }}" class="t-text-heading hover:text-[var(--color-accent)]">{{ $sale->customer->name }}</a>
                                        @else
                                            <span class="t-text-muted">Walk-in customer</span>
                                        @endif
                                    </div>
                                </td>
                                <td data-label="Date" class="whitespace-nowrap">
                                    <div class="t-text-heading">{{ $sale->created_at->format('M d, Y') }}</div>
                                    <div class="text-xs t-text-muted">{{ $sale->created_at->format('g:i A') }}</div>
                                </td>
                                <td data-label="Status"><x-status-badge :status="$sale->status" /></td>
                                <td data-label="Total" class="t-num font-semibold t-text-heading whitespace-nowrap">@money($sale->total)</td>
                                <td data-label="Actions" class="text-right">
                                    <x-button variant="ghost" size="sm" :href="route('sales.show', $sale)">
                                        View<span class="sr-only"> {{ $sale->order_number }}</span>
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" /></svg>
                                    </x-button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if ($sales->hasPages())
            <div class="px-4 sm:px-6 py-4 border-t t-border">
                {{ $sales->links() }}
            </div>
        @endif
    </x-card>
</x-app-layout>

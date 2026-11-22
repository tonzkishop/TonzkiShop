<x-app-layout>
    @php
        $currentStatus = request('status', 'all');
        // Everything the list is filtered by; the export downloads exactly this
        $filters = array_filter(request()->only(['status', 'search', 'from', 'to']));
        $hasFilters = ! empty(array_intersect_key($filters, array_flip(['search', 'from', 'to'])));
    @endphp

    <x-page-header title="Sales" :subtitle="auth()->user()->can('manage-shop') ? 'Every order recorded at the counter.' : 'Transactions you recorded at the counter.'">
        @can('manage-shop')
        <x-button variant="secondary" :href="route('sales.deleted.index')">Recently Deleted</x-button>
        <x-button variant="secondary" :href="route('sales.export', $filters)" data-no-loader>
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
            Export to Excel
        </x-button>
        @endcan
        <x-button :href="route('sales.create')">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
            New sale
        </x-button>
    </x-page-header>

    <!-- Status tabs (keep the other filters) -->
    <nav class="t-tabs mb-5" aria-label="Order status">
        @foreach (['all' => 'All orders', 'completed' => 'Completed', 'return' => 'Returned', 'exchange' => 'Exchanged'] as $key => $label)
            <x-tab :href="route('sales.index', array_filter(array_merge($filters, ['status' => $key === 'all' ? null : $key])))" :active="$currentStatus === $key" :count="$counts[$key]">{{ $label }}</x-tab>
        @endforeach
    </nav>

    <x-card :flush="true">
        <!-- Toolbar: search + date range (one form, so both apply together) -->
        <form action="{{ route('sales.index') }}" method="GET" class="flex flex-col lg:flex-row lg:flex-wrap lg:items-end gap-3 px-4 sm:px-6 py-4 border-b t-border">
            @if (request('status'))
                <input type="hidden" name="status" value="{{ request('status') }}">
            @endif

            <div class="relative flex-1 lg:min-w-56 lg:max-w-sm" role="search">
                <label for="sales_search" class="t-field-label">Search</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 pl-3 flex items-center t-text-muted">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                    </span>
                    <input id="sales_search" type="search" name="search" value="{{ request('search') }}" placeholder="Order number, customer, or phone…" class="t-input t-control t-control-icon">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3 lg:w-80">
                <div>
                    <label for="sales_from" class="t-field-label">From</label>
                    <input id="sales_from" type="date" name="from" value="{{ request('from') }}" class="t-input t-control">
                </div>
                <div>
                    <label for="sales_to" class="t-field-label">To</label>
                    <input id="sales_to" type="date" name="to" value="{{ request('to') }}" class="t-input t-control">
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <x-date-presets :from="request('from')" :to="request('to')"
                    :url="fn ($from, $to) => route('sales.index', array_filter(['status' => request('status'), 'search' => request('search'), 'from' => $from, 'to' => $to]))" />
                <x-button type="submit" variant="secondary">Apply</x-button>
                @if ($hasFilters)
                    <a href="{{ route('sales.index', array_filter(['status' => request('status')])) }}" class="text-sm font-medium t-link px-2">Clear</a>
                @endif
            </div>
        </form>


        @if ($sales->isEmpty())
            @if ($hasFilters || request('status'))
                <x-empty-state title="No sales match" description="Try another search, date range, or status.">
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
                                    @if ($sale->isReturnOrExchange())
                                        <div class="text-xs t-text-muted">{{ $sale->type_label }} · {{ $sale->return_reason_label }}</div>
                                    @elseif ($sale->service_count)
                                        <div class="text-xs t-text-muted">incl. {{ $sale->service_count }} {{ Str::plural('service', $sale->service_count) }}</div>
                                    @endif
                                </td>
                                <td data-label="Customer">
                                    <div class="flex items-center gap-2.5">
                                        <x-avatar :name="$sale->customer_name ?: 'Walk-in'" size="sm" />
                                        <span class="min-w-0 text-left">
                                            <span class="block {{ $sale->customer_name ? 't-text-heading' : 't-text-muted' }}">{{ $sale->customer_label }}</span>
                                            @if ($sale->customer_phone)
                                                <span class="block text-xs t-text-muted">{{ $sale->customer_phone }}</span>
                                            @endif
                                        </span>
                                    </div>
                                </td>
                                <td data-label="Date" class="whitespace-nowrap">
                                    <div class="t-text-heading">{{ $sale->created_at->copy()->setTimezone('Asia/Manila')->format('M d, Y') }}</div>
                                    <div class="text-xs t-text-muted">{{ $sale->created_at->copy()->setTimezone('Asia/Manila')->format('g:i A') }}</div>
                                </td>
                                <td data-label="Status"><x-status-badge :status="$sale->display_status" /></td>
                                <td data-label="Total" class="t-num font-semibold t-text-heading whitespace-nowrap">@money($sale->total)</td>
                                <td data-label="Actions" class="text-right">
                                    <x-button variant="ghost" size="sm" :href="route('sales.show', $sale)">
                                        View<span class="sr-only"> {{ $sale->order_number }}</span>
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" /></svg>
                                    </x-button>
                                    @can('manage-shop')
                                    <form method="POST" action="{{ route('sales.destroy', $sale) }}" class="inline-block" onsubmit="return confirm('Move this transaction to Recently Deleted? Its stock and financial effects will be reversed.');">
                                        @csrf
                                        @method('DELETE')
                                        <x-button type="submit" variant="danger" size="sm" :aria-label="'Delete '.$sale->order_number" title="Delete sale">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 7h12m-10 0V4h8v3M5 7l1 13h12l1-13M10 10v7m4-7v7" /></svg>
                                            <span class="sr-only">Delete sale</span>
                                        </x-button>
                                    </form>
                                    @endcan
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

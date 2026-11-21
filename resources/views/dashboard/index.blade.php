<x-app-layout>
    <x-page-header title="Dashboard" subtitle="Welcome back, {{ explode(' ', Auth::user()->name)[0] }}. Here's how the shop is doing this month.">
        <x-button variant="secondary" :href="route('inventory.create')">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
            Add product
        </x-button>
        <x-button :href="route('sales.create')">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
            New sale
        </x-button>
    </x-page-header>

    <!-- KPIs -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 sm:gap-6 mb-6 sm:mb-8">
        <x-stat-card label="Revenue this month" :value="\App\Support\Money::format($revenueThisMonth, 0)" tone="accent" :trend="$revenueTrend">
            <x-slot name="icon">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
            </x-slot>
            @if (is_null($revenueTrend))
                No sales last month to compare
            @endif
        </x-stat-card>

        <x-stat-card label="Orders this month" :value="number_format($ordersThisMonth)" tone="success" :trend="$ordersTrend">
            <x-slot name="icon">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" /></svg>
            </x-slot>
            @if (is_null($ordersTrend))
                No orders last month to compare
            @endif
        </x-stat-card>

        <x-stat-card label="Active products" :value="number_format($productsCount)" :tone="$outOfStockCount + $lowStockCount > 0 ? 'warning' : 'neutral'" :href="route('inventory.index', ['tab' => 'low_stock'])">
            <x-slot name="icon">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg>
            </x-slot>
            {{ $lowStockCount }} low &middot; {{ $outOfStockCount }} out of stock
        </x-stat-card>

        <x-stat-card label="Active employees" :value="number_format($activeEmployees)" tone="neutral" :href="route('employees.payroll')">
            <x-slot name="icon">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
            </x-slot>
            {{ $commissionEmployees }} on commission &middot; @money($laborThisMonth, 0) labor this month
        </x-stat-card>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-4 sm:gap-6">
        <!-- Revenue chart -->
        @php
            $chartMax = max($salesChart->max('value'), 1);
            $chartTotal = $salesChart->sum('value');
        @endphp
        <x-card class="xl:col-span-2" title="Revenue" description="Completed sales over the last 12 months">
            <x-slot name="actions">
                <div class="text-right">
                    <div class="text-xs t-text-muted">12-month total</div>
                    <div class="font-semibold t-text-heading tabular-nums">@money($chartTotal, 0)</div>
                </div>
            </x-slot>

            @if ($chartTotal > 0)
                <div class="t-bars pt-8" role="list" aria-label="Monthly revenue">
                    @foreach ($salesChart as $month)
                        <div class="t-bar-col" role="listitem" tabindex="0" aria-label="{{ $month['full_label'] }}: {{ \App\Support\Money::format($month['value'], 0) }}">
                            <div class="t-bar {{ $loop->last ? 'is-current' : '' }}" style="height: {{ round($month['value'] / $chartMax * 100, 2) }}%">
                                <span class="t-bar-tip">{{ $month['label'] }} &middot; @money($month['value'], 0)</span>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="flex gap-2 mt-2" aria-hidden="true">
                    @foreach ($salesChart as $month)
                        <div class="flex-1 text-center text-[11px] t-text-muted {{ $loop->last ? 'font-semibold t-text-heading' : '' }}">{{ $month['label'] }}</div>
                    @endforeach
                </div>
            @else
                <x-empty-state title="No completed sales yet" description="Revenue will chart here once sales are recorded.">
                    <x-button size="sm" :href="route('sales.create')">Record a sale</x-button>
                </x-empty-state>
            @endif
        </x-card>

        <!-- Needs restocking -->
        <x-card title="Needs restocking" :flush="true">
            <x-slot name="actions">
                <a href="{{ route('inventory.index', ['tab' => 'low_stock']) }}" class="text-sm font-medium t-link">View all</a>
            </x-slot>

            @forelse ($lowStockProducts as $product)
                <a href="{{ route('inventory.show', $product) }}" class="flex items-center gap-3 px-4 sm:px-6 py-3 border-b t-border-light last:border-0 hover:bg-[var(--color-bg-hover)] transition-colors">
                    <span class="{{ $product->quantity <= 0 ? 't-tone-danger' : 't-tone-warning' }} w-9 h-9 rounded-lg flex items-center justify-center shrink-0 text-sm font-semibold tabular-nums">
                        {{ $product->quantity }}
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="text-sm font-medium t-text-heading truncate">{{ $product->name }}</div>
                        <div class="text-xs t-text-muted">{{ $product->sku }} &middot; min {{ $product->minimum_stock }}</div>
                    </div>
                    <x-status-badge :status="$product->quantity <= 0 ? 'Out of stock' : 'Low stock'" />
                </a>
            @empty
                <x-empty-state title="Stock levels look healthy" description="Nothing is at or below its minimum stock.">
                    <x-slot name="icon">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                    </x-slot>
                </x-empty-state>
            @endforelse
        </x-card>

        <!-- Recent sales -->
        <x-card class="xl:col-span-3" title="Recent sales" :flush="true">
            <x-slot name="actions">
                <a href="{{ route('sales.index') }}" class="text-sm font-medium t-link">View all sales</a>
            </x-slot>

            @if ($recentSales->isEmpty())
                <x-empty-state title="No sales yet" description="Sales you record will show up here.">
                    <x-button size="sm" :href="route('sales.create')">New sale</x-button>
                </x-empty-state>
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
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentSales as $sale)
                                <tr>
                                    <td data-label="Order">
                                        <a href="{{ route('sales.show', $sale) }}" class="font-semibold t-text-heading hover:text-[var(--color-accent)]">{{ $sale->order_number }}</a>
                                    </td>
                                    <td data-label="Customer">
                                        <div class="flex items-center gap-2.5">
                                            <x-avatar :name="$sale->customer_name ?: 'Walk-in'" size="sm" />
                                            <span class="{{ $sale->customer_name ? 't-text-heading' : 't-text-muted' }}">{{ $sale->customer_label }}</span>
                                        </div>
                                    </td>
                                    <td data-label="Date" class="whitespace-nowrap" title="{{ $sale->created_at->copy()->setTimezone('Asia/Manila')->format('M d, Y g:i A') }}">{{ $sale->created_at->diffForHumans() }}</td>
                                    <td data-label="Status"><x-status-badge :status="$sale->status" /></td>
                                    <td data-label="Total" class="t-num font-semibold t-text-heading">@money($sale->total)</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>
    </div>
</x-app-layout>

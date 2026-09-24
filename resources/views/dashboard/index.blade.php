<x-app-layout>
    <x-page-header title="Dashboard" subtitle="Welcome back, {{ explode(' ', Auth::user()->name)[0] ?? 'Admin' }}. Here's what's happening today." />

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <!-- Total Sales -->
        <x-card class="relative overflow-hidden">
            <div class="absolute top-4 right-4 w-2 h-2 rounded-full bg-blue-500"></div>
            <div class="text-xs font-semibold t-text-label uppercase tracking-wider mb-2">Total Sales</div>
            <div class="text-3xl font-semibold t-text-heading mb-2">${{ number_format($totalSales, 0) }}</div>
            <div class="text-sm t-success flex items-center gap-1">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 10l7-7m0 0l7 7m-7-7v18" /></svg>
                12.5% from last month
            </div>
        </x-card>

        <!-- Orders -->
        <x-card class="relative overflow-hidden">
            <div class="absolute top-4 right-4 w-2 h-2 rounded-full bg-amber-500"></div>
            <div class="text-xs font-semibold t-text-label uppercase tracking-wider mb-2">Orders</div>
            <div class="text-3xl font-semibold t-text-heading mb-2">{{ number_format($ordersCount) }}</div>
            <div class="text-sm t-success flex items-center gap-1">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 10l7-7m0 0l7 7m-7-7v18" /></svg>
                8.2% from last month
            </div>
        </x-card>

        <!-- Products -->
        <x-card class="relative overflow-hidden">
            <div class="absolute top-4 right-4 w-2 h-2 rounded-full bg-purple-500"></div>
            <div class="text-xs font-semibold t-text-label uppercase tracking-wider mb-2">Products</div>
            <div class="text-3xl font-semibold t-text-heading mb-2">{{ number_format($productsCount) }}</div>
            <div class="text-sm t-success flex items-center gap-1">
                {{ $lowStockCount }} low stock
            </div>
        </x-card>

        <!-- Customers -->
        <x-card class="relative overflow-hidden">
            <div class="absolute top-4 right-4 w-2 h-2 rounded-full bg-emerald-500"></div>
            <div class="text-xs font-semibold t-text-label uppercase tracking-wider mb-2">Customers</div>
            <div class="text-3xl font-semibold t-text-heading mb-2">{{ number_format($customersCount) }}</div>
            <div class="text-sm t-success flex items-center gap-1">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 10l7-7m0 0l7 7m-7-7v18" /></svg>
                4.6% from last month
            </div>
        </x-card>
    </div>

    <!-- Charts and Tables -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Sales Overview Chart -->
        <x-card class="lg:col-span-2">
            <x-slot name="header">
                Sales Overview
            </x-slot>
            <div class="h-64 flex items-end justify-between gap-2 pt-4">
                @foreach($salesChartData as $index => $val)
                    @php 
                        $height = ($val / max($salesChartData)) * 100;
                        $isLast = $loop->last;
                    @endphp
                    <div class="w-full relative group">
                        <div class="absolute bottom-full mb-2 left-1/2 -translate-x-1/2 t-dropdown text-xs py-1 px-2 rounded opacity-0 group-hover:opacity-100 transition-opacity pointer-events-none whitespace-nowrap t-text-primary border t-border">
                            ${{ number_format($val) }}
                        </div>
                        <div class="w-full rounded-t-sm transition-all" style="height: {{ $height }}%; background-color: {{ $isLast ? 'var(--color-accent)' : 'var(--color-accent-light)' }}"></div>
                    </div>
                @endforeach
            </div>
        </x-card>

        <!-- Recent Sales -->
        <x-card>
            <x-slot name="header">
                Recent Sales
            </x-slot>
            
            <div class="overflow-x-auto -mx-4 sm:-mx-6">
                <table class="w-full text-sm text-left">
                    <thead class="text-xs uppercase t-table-head border-b">
                        <tr>
                            <th scope="col" class="px-6 py-3 font-semibold">Order</th>
                            <th scope="col" class="px-6 py-3 font-semibold">Customer</th>
                            <th scope="col" class="px-6 py-3 font-semibold">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentSales as $sale)
                            <tr class="t-table-row border-b">
                                <td class="px-6 py-4 font-semibold t-text-heading">
                                    {{ $sale->order_number }}
                                </td>
                                <td class="px-6 py-4 t-text-secondary">
                                    {{ $sale->customer->name ?? 'Guest' }}
                                </td>
                                <td class="px-6 py-4 t-text-heading">
                                    ${{ number_format($sale->total, 0) }}
                                </td>
                            </tr>
                        @empty
                            <tr class="t-table-row">
                                <td colspan="3" class="px-6 py-8 text-center t-text-muted">
                                    No recent sales found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
</x-app-layout>

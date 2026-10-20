<x-app-layout>
    <x-page-header title="Reports" subtitle="How sales, stock, and labor are trending." />

    <nav class="t-segmented mb-6" aria-label="Report type">
        @foreach (['sales' => 'Sales', 'inventory' => 'Inventory', 'labor' => 'Labor'] as $key => $label)
            <a href="{{ route('reports.index', ['tab' => $key]) }}" class="t-segment" @if ($tab === $key) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>

    @if ($tab === 'inventory')
        {{-- ===================== Inventory ===================== --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 sm:gap-6 mb-4 sm:mb-6">
            <x-stat-card label="Active products" :value="number_format($report['total_products'])" tone="accent">
                <x-slot name="icon"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg></x-slot>
            </x-stat-card>
            <x-stat-card label="Units in stock" :value="number_format($report['total_quantity'])" tone="neutral">
                <x-slot name="icon"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4" /></svg></x-slot>
            </x-stat-card>
            <x-stat-card label="Stock value (at cost)" :value="\App\Support\Money::format($report['inventory_value'], 0)" tone="success">
                <x-slot name="icon"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg></x-slot>
                @money($report['retail_value'], 0) at retail
            </x-stat-card>
            <x-stat-card label="Stock alerts" :value="number_format($report['low_stock_count'] + $report['out_of_stock_count'])" :tone="$report['low_stock_count'] + $report['out_of_stock_count'] > 0 ? 'warning' : 'neutral'">
                <x-slot name="icon"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg></x-slot>
                {{ $report['low_stock_count'] }} low &middot; {{ $report['out_of_stock_count'] }} out
            </x-stat-card>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-4 sm:gap-6">
            <x-card class="xl:col-span-2" title="Reorder list" description="At or below their low-stock alert level, most urgent first." :flush="true">
                <x-slot name="actions">
                    <a href="{{ route('inventory.index', ['tab' => 'low_stock']) }}" class="text-sm font-medium t-link">Open in inventory</a>
                </x-slot>
                @if ($report['reorder']->isEmpty())
                    <x-empty-state title="Nothing to reorder" description="Every product is above its low-stock level.">
                        <x-slot name="icon"><svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg></x-slot>
                    </x-empty-state>
                @else
                    <div class="overflow-x-auto">
                        <table class="t-table t-stack-table">
                            <thead>
                                <tr>
                                    <th scope="col">Product</th>
                                    <th scope="col" class="t-num">On hand</th>
                                    <th scope="col" class="t-num">Alert at</th>
                                    <th scope="col">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($report['reorder'] as $product)
                                    <tr>
                                        <td data-label="Product">
                                            <a href="{{ route('inventory.show', $product) }}" class="font-medium t-text-heading hover:text-[var(--color-accent)]">{{ $product->name }}</a>
                                            <div class="text-xs t-text-muted font-mono">{{ $product->sku }}</div>
                                        </td>
                                        <td data-label="On hand" class="t-num font-semibold t-text-heading">{{ $product->quantity }}</td>
                                        <td data-label="Alert at" class="t-num">{{ $product->minimum_stock }}</td>
                                        <td data-label="Status"><x-status-badge :status="$product->stock_status" /></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-card>

            @php $maxCategory = max(1, max($report['by_category'] ?: [0])); @endphp
            <x-card title="Products by category">
                @forelse ($report['by_category'] as $category => $count)
                    <div class="py-2 first:pt-0 last:pb-0">
                        <div class="flex justify-between text-sm mb-1.5">
                            <span class="t-text-secondary">{{ $category }}</span>
                            <span class="font-semibold t-text-heading tabular-nums">{{ $count }}</span>
                        </div>
                        <div class="h-2 rounded-full t-progress-track overflow-hidden">
                            <div class="h-full rounded-full t-progress-fill" style="width: {{ $count / $maxCategory * 100 }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-sm t-text-muted">No categories yet.</p>
                @endforelse
            </x-card>
        </div>

    @elseif ($tab === 'labor')
        {{-- ===================== Labor ===================== --}}
        @include('reports.partials.range')

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-6 mb-4 sm:mb-6">
            <x-stat-card label="Labor revenue" :value="\App\Support\Money::format($report['labor_revenue'], 0)" tone="accent">
                <x-slot name="icon"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg></x-slot>
                before tax
            </x-stat-card>
            <x-stat-card label="Jobs done" :value="number_format($report['jobs'])" tone="success">
                <x-slot name="icon"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" /></svg></x-slot>
                @if ($report['unassigned'])
                    {{ $report['unassigned'] }} not assigned to anyone
                @endif
            </x-stat-card>
            <x-stat-card label="Commission paid" :value="\App\Support\Money::format($report['commission'], 0)" tone="neutral" :href="route('employees.payroll', array_filter(['from' => $start_date, 'to' => $end_date]))">
                <x-slot name="icon"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" /></svg></x-slot>
                @if ($report['labor_revenue'] > 0)
                    {{ number_format($report['commission'] / $report['labor_revenue'] * 100, 1) }}% of labor
                @endif
            </x-stat-card>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-2 gap-4 sm:gap-6">
            <x-card title="Top services" description="By labor revenue." :flush="true">
                @if (empty($report['top_services']))
                    <x-empty-state title="No services sold yet" description="Labor added to completed sales will rank here." />
                @else
                    <div class="overflow-x-auto">
                        <table class="t-table t-stack-table">
                            <thead>
                                <tr>
                                    <th scope="col">Service</th>
                                    <th scope="col" class="t-num">Jobs</th>
                                    <th scope="col" class="t-num">Revenue</th>
                                    <th scope="col" class="t-num">Commission</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($report['top_services'] as $row)
                                    <tr>
                                        <td data-label="Service" class="font-medium t-text-heading">{{ $row['name'] }}</td>
                                        <td data-label="Jobs" class="t-num">{{ number_format($row['jobs']) }}</td>
                                        <td data-label="Revenue" class="t-num font-semibold t-text-heading whitespace-nowrap">@money($row['revenue'])</td>
                                        <td data-label="Commission" class="t-num whitespace-nowrap">@money($row['commission'])</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-card>

            <x-card title="By employee" description="Jobs and commission per person." :flush="true">
                @if (empty($report['by_employee']))
                    <x-empty-state title="No assigned jobs yet" description="Assign an employee to each service in New Sale to see this." />
                @else
                    <div class="overflow-x-auto">
                        <table class="t-table t-stack-table">
                            <thead>
                                <tr>
                                    <th scope="col">Employee</th>
                                    <th scope="col" class="t-num">Jobs</th>
                                    <th scope="col" class="t-num">Labor</th>
                                    <th scope="col" class="t-num">Commission</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($report['by_employee'] as $row)
                                    <tr>
                                        <td data-label="Employee">
                                            <a href="{{ route('employees.show', array_filter(['employee' => $row['id'], 'from' => $start_date, 'to' => $end_date])) }}" class="flex items-center gap-3 group">
                                                <x-avatar :name="$row['name']" size="sm" />
                                                <span class="min-w-0 text-left">
                                                    <span class="block font-medium t-text-heading group-hover:text-[var(--color-accent)]">{{ $row['name'] }}</span>
                                                    @if ($row['position'])
                                                        <span class="block text-xs t-text-muted">{{ $row['position'] }}</span>
                                                    @endif
                                                </span>
                                            </a>
                                        </td>
                                        <td data-label="Jobs" class="t-num">{{ number_format($row['jobs']) }}</td>
                                        <td data-label="Labor" class="t-num whitespace-nowrap">@money($row['revenue'])</td>
                                        <td data-label="Commission" class="t-num font-semibold t-text-heading whitespace-nowrap">@money($row['commission'])</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-card>
        </div>

    @else
        {{-- ===================== Sales ===================== --}}
        @include('reports.partials.range', ['tab' => 'sales'])

        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 sm:gap-6 mb-4 sm:mb-6">
            <x-stat-card label="Net revenue" :value="\App\Support\Money::format($report['net_revenue'], 0)" tone="accent">
                <x-slot name="icon"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg></x-slot>
                incl. tax &middot; @money($report['labor_revenue'], 0) labor
            </x-stat-card>
            <x-stat-card label="Gross profit" :value="\App\Support\Money::format($report['gross_profit'], 0)" tone="success">
                <x-slot name="icon"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" /></svg></x-slot>
                {{ number_format($report['margin'], 1) }}% margin
            </x-stat-card>
            <x-stat-card label="Orders" :value="number_format($report['total_orders'])" tone="neutral">
                <x-slot name="icon"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" /></svg></x-slot>
            </x-stat-card>
            <x-stat-card label="Average order" :value="\App\Support\Money::format($report['avg_order_value'])" tone="neutral">
                <x-slot name="icon"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z" /></svg></x-slot>
            </x-stat-card>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-4 sm:gap-6">
            @php $groupLabel = strtolower(\App\Services\ReportService::CHART_GROUPS[$chart['group']]); @endphp
            <x-card class="xl:col-span-2" :title="'Revenue by '.$groupLabel" :description="($start_date || $end_date ? 'Selected range' : 'Recent '.\Illuminate\Support\Str::plural($groupLabel)).', completed sales'">
                <x-slot name="actions">
                    <nav class="t-segmented" aria-label="Group revenue by">
                        @foreach (\App\Services\ReportService::CHART_GROUPS as $key => $label)
                            <a href="{{ route('reports.index', array_filter(['tab' => 'sales', 'start_date' => $start_date, 'end_date' => $end_date, 'group' => $key])) }}" data-in-place
                               class="t-segment" @if ($chart['group'] === $key) aria-current="page" @endif>{{ $label }}</a>
                        @endforeach
                    </nav>
                </x-slot>
                <div class="relative h-72">
                    <canvas id="revenueChart" data-labels='@json($chart['labels'])' data-values='@json($chart['values'])' aria-label="Bar chart of revenue by {{ $groupLabel }}" role="img"></canvas>
                </div>
            </x-card>

            @php
                $categoryTotal = array_sum($report['sales_by_category']);
                $categories = array_filter($report['sales_by_category']);
            @endphp
            <x-card title="Sales by category">
                @forelse ($categories as $category => $amount)
                    <div class="py-2 first:pt-0 last:pb-0">
                        <div class="flex justify-between gap-3 text-sm mb-1.5">
                            <span class="t-text-secondary truncate">{{ $category }}</span>
                            <span class="font-semibold t-text-heading tabular-nums whitespace-nowrap">@money($amount, 0) <span class="font-normal t-text-muted">· {{ number_format($amount / max($categoryTotal, 1) * 100) }}%</span></span>
                        </div>
                        <div class="h-2 rounded-full t-progress-track overflow-hidden">
                            <div class="h-full rounded-full t-progress-fill" style="width: {{ $amount / max($categoryTotal, 1) * 100 }}%"></div>
                        </div>
                    </div>
                @empty
                    <x-empty-state title="No category sales yet" class="py-6!" />
                @endforelse
            </x-card>

            <x-card class="xl:col-span-3" title="Best sellers" description="Top products by revenue in this period." :flush="true">
                @if (empty($report['top_products']))
                    <x-empty-state title="No product sales yet" description="Best sellers will appear once sales are completed." />
                @else
                    <div class="overflow-x-auto">
                        <table class="t-table t-stack-table">
                            <thead>
                                <tr>
                                    <th scope="col" class="w-12">#</th>
                                    <th scope="col">Product</th>
                                    <th scope="col" class="t-num">Units sold</th>
                                    <th scope="col" class="t-num">Revenue</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($report['top_products'] as $row)
                                    <tr>
                                        <td data-label="Rank" class="t-text-muted tabular-nums">{{ $loop->iteration }}</td>
                                        <td data-label="Product">
                                            <div class="font-medium t-text-heading">{{ $row['name'] }}</div>
                                            <div class="text-xs t-text-muted font-mono">{{ $row['sku'] }}</div>
                                        </td>
                                        <td data-label="Units sold" class="t-num">{{ number_format($row['units']) }}</td>
                                        <td data-label="Revenue" class="t-num font-semibold t-text-heading whitespace-nowrap">@money($row['revenue'])</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-card>
        </div>

        @push('scripts')
        <script>
            (() => {
                const currency = @js(\App\Support\Money::symbol());
                let chart = null;

                // Colors come from the active theme's CSS variables so every mode and accent applies
                const themeColors = () => {
                    const css = getComputedStyle(document.documentElement);
                    return {
                        text: css.getPropertyValue('--color-text-muted').trim(),
                        grid: css.getPropertyValue('--color-border-light').trim(),
                        bar: css.getPropertyValue('--color-accent').trim(),
                    };
                };

                // Draws from the canvas's data attributes, so it can re-draw after the filters swap the page in place
                const draw = async (animate) => {
                    const canvas = document.getElementById('revenueChart');
                    if (! canvas || ! window.loadChart) return;

                    const Chart = await window.loadChart();
                    const c = themeColors();
                    chart?.destroy();

                    chart = new Chart(canvas, {
                        type: 'bar',
                        data: {
                            labels: JSON.parse(canvas.dataset.labels),
                            datasets: [{
                                label: 'Revenue',
                                data: JSON.parse(canvas.dataset.values),
                                backgroundColor: c.bar,
                                borderRadius: 6,
                                maxBarThickness: 48,
                            }],
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            animation: animate ? undefined : false,
                            plugins: {
                                legend: { display: false },
                                tooltip: {
                                    callbacks: {
                                        label: (ctx) => ' ' + currency + Number(ctx.parsed.y).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }),
                                    },
                                },
                            },
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    border: { display: false },
                                    grid: { color: c.grid },
                                    ticks: { color: c.text, callback: (value) => currency + Number(value).toLocaleString() },
                                },
                                x: {
                                    border: { display: false },
                                    grid: { display: false },
                                    ticks: { color: c.text },
                                },
                            },
                        },
                    });
                };

                document.addEventListener('DOMContentLoaded', () => draw(true));
                window.addEventListener('page-swapped', () => draw(false));

                // Re-color live when the user switches theme or accent
                window.addEventListener('theme-changed', () => {
                    if (! chart) return;
                    const n = themeColors();
                    chart.data.datasets[0].backgroundColor = n.bar;
                    chart.options.scales.y.grid.color = n.grid;
                    chart.options.scales.y.ticks.color = n.text;
                    chart.options.scales.x.ticks.color = n.text;
                    chart.update();
                });
            })();
        </script>
        @endpush
    @endif
</x-app-layout>

<x-app-layout>
    <x-page-header title="Reports" subtitle="Analyze store performance and metrics">
        <div class="flex gap-2 overflow-x-auto w-full sm:w-auto pb-1">
            <a href="{{ route('reports.index', ['tab' => 'sales']) }}" class="px-4 py-2 {{ $tab == 'sales' ? 't-btn-accent text-white' : 't-input t-text-secondary border t-border' }} rounded-md text-sm font-medium transition-colors">Sales</a>
            <a href="{{ route('reports.index', ['tab' => 'inventory']) }}" class="px-4 py-2 {{ $tab == 'inventory' ? 't-btn-accent text-white' : 't-input t-text-secondary border t-border' }} rounded-md text-sm font-medium transition-colors">Inventory</a>
            <a href="{{ route('reports.index', ['tab' => 'customers']) }}" class="px-4 py-2 {{ $tab == 'customers' ? 't-btn-accent text-white' : 't-input t-text-secondary border t-border' }} rounded-md text-sm font-medium transition-colors">Customers</a>
        </div>
    </x-page-header>

    <div class="space-y-6">
        
        @if($tab == 'sales')
            <!-- Sales Report -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <x-card class="p-6">
                    <div class="text-sm t-text-muted">Net Revenue</div>
                    <div class="text-3xl font-bold t-text-heading mt-2">${{ number_format($report['net_revenue'], 2) }}</div>
                </x-card>
                <x-card class="p-6">
                    <div class="text-sm t-text-muted">Gross Profit</div>
                    <div class="text-3xl font-bold t-text-heading mt-2">${{ number_format($report['gross_profit'], 2) }}</div>
                </x-card>
                <x-card class="p-6">
                    <div class="text-sm t-text-muted">Avg Order Value</div>
                    <div class="text-3xl font-bold t-text-heading mt-2">${{ number_format($report['avg_order_value'], 2) }}</div>
                </x-card>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mt-6">
                <x-card class="lg:col-span-2 p-6">
                    <h3 class="text-lg font-medium t-text-heading mb-4">Monthly Revenue</h3>
                    <canvas id="monthlyRevenueChart" height="100"></canvas>
                </x-card>
                <x-card class="p-6">
                    <h3 class="text-lg font-medium t-text-heading mb-4">Sales by Category</h3>
                    <div class="space-y-4">
                        @foreach($report['sales_by_category'] as $category => $amount)
                        <div>
                            <div class="flex justify-between text-sm mb-1">
                                <span class="t-text-secondary">{{ $category }}</span>
                                <span class="font-medium t-text-heading">${{ number_format($amount, 2) }}</span>
                            </div>
                            <div class="w-full t-progress-track rounded-full h-2 overflow-hidden">
                                <div class="t-progress-fill h-2 rounded-full" style="width: {{ $report['net_revenue'] > 0 ? ($amount / $report['net_revenue']) * 100 : 0 }}%"></div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </x-card>
            </div>

            <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    const ctx = document.getElementById('monthlyRevenueChart').getContext('2d');

                    // Pull colors from the active theme's CSS variables so every
                    // mode (light / dark / eye-care) and accent is honored.
                    const themeColors = () => {
                        const css = getComputedStyle(document.documentElement);
                        return {
                            text: css.getPropertyValue('--color-text-secondary').trim(),
                            grid: css.getPropertyValue('--color-border').trim(),
                            bar: css.getPropertyValue('--color-accent').trim(),
                        };
                    };
                    const c = themeColors();

                    const chart = new Chart(ctx, {
                        type: 'bar',
                        data: {
                            labels: {!! json_encode($report['monthly_labels']) !!},
                            datasets: [{
                                label: 'Revenue',
                                data: {!! json_encode($report['monthly_revenue']) !!},
                                backgroundColor: c.bar,
                                borderRadius: 4
                            }]
                        },
                        options: {
                            responsive: true,
                            plugins: {
                                legend: {
                                    display: false
                                }
                            },
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    grid: { color: c.grid },
                                    ticks: {
                                        color: c.text,
                                        callback: function(value) {
                                            return '$' + value;
                                        }
                                    }
                                },
                                x: {
                                    grid: { display: false },
                                    ticks: { color: c.text }
                                }
                            }
                        }
                    });

                    // Re-color live when the user switches theme or accent
                    window.addEventListener('theme-changed', () => {
                        const n = themeColors();
                        chart.data.datasets[0].backgroundColor = n.bar;
                        chart.options.scales.y.grid.color = n.grid;
                        chart.options.scales.y.ticks.color = n.text;
                        chart.options.scales.x.ticks.color = n.text;
                        chart.update();
                    });
                });
            </script>
            
        @elseif($tab == 'inventory')
            <!-- Inventory Report -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <x-card class="p-6">
                    <div class="text-sm t-text-muted">Total Products</div>
                    <div class="text-3xl font-bold t-text-heading mt-2">{{ number_format($report['total_products']) }}</div>
                </x-card>
                <x-card class="p-6">
                    <div class="text-sm t-text-muted">Total Quantity</div>
                    <div class="text-3xl font-bold t-text-heading mt-2">{{ number_format($report['total_quantity']) }}</div>
                </x-card>
                <x-card class="p-6">
                    <div class="text-sm t-text-muted">Inventory Value</div>
                    <div class="text-3xl font-bold t-text-heading mt-2">${{ number_format($report['inventory_value'], 2) }}</div>
                </x-card>
                <x-card class="p-6">
                    <div class="text-sm t-text-muted">Alerts</div>
                    <div class="mt-2 flex flex-wrap gap-2">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium t-danger-bg border">
                            {{ $report['out_of_stock_count'] }} Out
                        </span>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium t-warning-bg border">
                            {{ $report['low_stock_count'] }} Low
                        </span>
                    </div>
                </x-card>
            </div>
            
            <x-card class="mt-6 p-6">
                <h3 class="text-lg font-medium t-text-heading mb-4">Products by Category</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach($report['by_category'] as $category => $count)
                    <div class="border t-border rounded-lg p-4 flex justify-between items-center bg-opacity-50">
                        <span class="font-medium t-text-secondary">{{ $category }}</span>
                        <span class="text-xl font-bold t-accent">{{ $count }}</span>
                    </div>
                    @endforeach
                </div>
            </x-card>

        @elseif($tab == 'customers')
            <!-- Customers Report -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <x-card class="p-6">
                    <div class="text-sm t-text-muted">Total Customers</div>
                    <div class="text-3xl font-bold t-text-heading mt-2">{{ number_format($report['total_customers']) }}</div>
                </x-card>
                <x-card class="p-6">
                    <div class="text-sm t-text-muted">New (Last 30 Days)</div>
                    <div class="text-3xl font-bold t-success mt-2">{{ number_format($report['new_customers']) }}</div>
                </x-card>
                <x-card class="p-6">
                    <div class="text-sm t-text-muted">Returning Customers</div>
                    <div class="text-3xl font-bold t-accent mt-2">{{ number_format($report['returning_customers']) }}</div>
                </x-card>
            </div>

            <x-card class="mt-6 p-0 overflow-hidden">
                <div class="p-6 border-b t-border">
                    <h3 class="text-lg font-medium t-text-heading">Top Customers (By Revenue)</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="text-xs uppercase t-table-head border-b">
                            <tr>
                                <th scope="col" class="px-6 py-3 font-semibold">Customer</th>
                                <th scope="col" class="px-6 py-3 font-semibold">Orders</th>
                                <th scope="col" class="px-6 py-3 font-semibold">Total Spent</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($report['top_customers'] as $customer)
                            <tr class="t-table-row border-b">
                                <td class="px-6 py-4 whitespace-nowrap font-medium t-text-heading">{{ $customer['name'] }}</td>
                                <td class="px-6 py-4 whitespace-nowrap t-text-secondary">{{ $customer['order_count'] }}</td>
                                <td class="px-6 py-4 whitespace-nowrap font-medium t-success">${{ number_format($customer['total_spent'], 2) }}</td>
                            </tr>
                            @endforeach
                            @if(count($report['top_customers']) === 0)
                            <tr class="t-table-row">
                                <td colspan="3" class="px-6 py-4 text-center t-text-muted">No purchase activity found.</td>
                            </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </x-card>
        @endif

    </div>
</x-app-layout>

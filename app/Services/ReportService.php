<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Employee;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Support\ShopDate;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ReportService
{
    /**
     * Sales metrics and monthly chart data. Revenue and profit count completed
     * sales only, so pending and cancelled orders don't inflate the numbers.
     */
    public function salesReport(?string $startDate = null, ?string $endDate = null): array
    {
        $query = Sale::where('status', 'completed')->forShopDates($startDate, $endDate);

        $saleIds = (clone $query)->pluck('id');

        $netRevenue = (float) (clone $query)->sum('total');
        // Returns and exchanges adjust revenue but aren't orders of their own
        $totalOrders = (clone $query)->orders()->count();
        $avgOrderValue = $totalOrders > 0 ? $netRevenue / $totalOrders : 0.0;

        // Profit uses the unit cost recorded at the time of sale, not today's product cost.
        $grossProfit = $saleIds->isEmpty() ? 0.0 : (float) SaleItem::whereIn('sale_id', $saleIds)
            ->sum(DB::raw('quantity * (unit_price - unit_cost)'));

        // Sales by category (within the same completed / date-filtered sales)
        $salesByCategory = [];

        foreach (Category::orderBy('name')->get() as $category) {
            $salesByCategory[$category->name] = $saleIds->isEmpty() ? 0.0 : (float) DB::table('sale_items')
                ->join('products', 'sale_items.product_id', '=', 'products.id')
                ->whereIn('sale_items.sale_id', $saleIds)
                ->where('products.category_id', $category->id)
                ->sum('sale_items.subtotal');
        }

        arsort($salesByCategory);

        // Best sellers by revenue
        $topProducts = $saleIds->isEmpty() ? [] : DB::table('sale_items')
            ->join('products', 'sale_items.product_id', '=', 'products.id')
            ->whereIn('sale_items.sale_id', $saleIds)
            ->groupBy('products.id', 'products.name', 'products.sku')
            ->orderByDesc('revenue')
            ->limit(5)
            ->get([
                'products.name',
                'products.sku',
                DB::raw('SUM(sale_items.quantity) as units'),
                DB::raw('SUM(sale_items.subtotal) as revenue'),
            ])
            ->map(fn ($row) => [
                'name' => $row->name,
                'sku' => $row->sku,
                'units' => (int) $row->units,
                'revenue' => (float) $row->revenue,
            ])
            ->all();

        $laborRevenue = $saleIds->isEmpty() ? 0.0 : (float) SaleItem::whereIn('sale_id', $saleIds)
            ->labor()->sum('subtotal');

        return [
            'net_revenue' => $netRevenue,
            'labor_revenue' => $laborRevenue,
            'gross_profit' => $grossProfit,
            'margin' => $netRevenue > 0 ? $grossProfit / $netRevenue * 100 : 0.0,
            'total_orders' => $totalOrders,
            'avg_order_value' => $avgOrderValue,
            'sales_by_category' => $salesByCategory,
            'top_products' => $topProducts,
        ];
    }

    public const CHART_GROUPS = ['day' => 'Day', 'week' => 'Week', 'month' => 'Month', 'year' => 'Year'];

    /** Longer ranges combine their earliest periods into the first bar. */
    private const CHART_MAX_BARS = 120;

    /**
     * Completed revenue grouped by day, week (Mon–Sun), month, or year.
     *
     * Covers the chosen date range when there is one, otherwise a recent window
     * sized to the grouping. Bucketed in PHP so it works the same on SQLite and
     * PostgreSQL.
     *
     * @return array{group: string, labels: list<string>, values: list<float>, range: ?string}
     */
    public function revenueChart(string $group = 'month', ?string $startDate = null, ?string $endDate = null): array
    {
        $group = array_key_exists($group, self::CHART_GROUPS) ? $group : 'month';

        $startDate = ShopDate::parse($startDate);
        $endDate = ShopDate::parse($endDate);
        $completed = Sale::where('status', 'completed');
        $today = Carbon::today(ShopDate::TIMEZONE);

        if ($endDate && ! $startDate) {
            $earliest = (clone $completed)->forShopDates(null, $endDate->toDateString())->oldest()->first(['created_at']);
            $startDate = $earliest?->created_at->setTimezone(ShopDate::TIMEZONE)->startOfDay() ?? $endDate;
        } elseif ($startDate && ! $endDate) {
            $latest = (clone $completed)->forShopDates($startDate->toDateString(), null)->latest()->first(['created_at']);
            $endDate = max($today, $latest?->created_at->setTimezone(ShopDate::TIMEZONE)->startOfDay() ?? $startDate);
        }
        $endDate ??= $today;

        $end = $this->periodStart($endDate, $group);
        $start = $startDate
            ? $this->periodStart($startDate, $group)
            : match ($group) {
                'day' => $end->copy()->subDays(13),
                'week' => $end->copy()->subWeeks(11),
                'month' => $end->copy()->subMonths(5),
                'year' => $end->copy()->subYears(4),
            };

        $buckets = [];
        for ($cursor = $end->copy(); $cursor >= $start && count($buckets) < self::CHART_MAX_BARS; $cursor->subUnit($group)) {
            $buckets[$cursor->format('Y-m-d')] = 0.0;
        }
        $buckets = array_reverse($buckets, true);

        if (! $buckets || ($startDate && $startDate->gt($endDate))) {
            return ['group' => $group, 'labels' => [], 'values' => [], 'range' => null];
        }

        $rangeStart = $startDate ?? $start;
        $recentStart = $rangeStart;
        $combinedThrough = null;
        $firstKey = array_key_first($buckets);
        $firstBar = Carbon::parse($firstKey, ShopDate::TIMEZONE);
        if ($firstBar->gt($start)) {
            $recentStart = $firstBar->copy()->addUnit($group);
            $combinedThrough = $recentStart->copy()->subDay();
            $buckets[$firstKey] = (float) (clone $completed)
                ->forShopDates($rangeStart->toDateString(), $combinedThrough->toDateString())->sum('total');
        }

        $sales = $completed->forShopDates($recentStart->toDateString(), $endDate->toDateString())
            ->select(['created_at', 'total'])->cursor();
        foreach ($sales as $sale) {
            $key = $this->periodStart($sale->created_at->setTimezone(ShopDate::TIMEZONE), $group)->toDateString();
            $buckets[$key] += (float) $sale->total;
        }

        $labels = array_map(fn ($key) => $this->periodLabel(Carbon::parse($key, ShopDate::TIMEZONE), $group, $start, $end), array_keys($buckets));
        if ($combinedThrough) {
            $labels[0] = 'Through '.$combinedThrough->format('M j, Y');
        }

        return [
            'group' => $group,
            'labels' => $labels,
            'values' => array_map(fn ($v) => round($v, 2), array_values($buckets)),
            'range' => $rangeStart->format('M j, Y').' – '.$endDate->format('M j, Y'),
        ];
    }

    private function periodStart(Carbon $date, string $group): Carbon
    {
        return match ($group) {
            'day' => $date->copy()->startOfDay(),
            'week' => $date->copy()->startOfWeek(Carbon::MONDAY),
            'month' => $date->copy()->startOfMonth(),
            'year' => $date->copy()->startOfYear(),
        };
    }

    private function periodLabel(Carbon $date, string $group, Carbon $first, Carbon $last): string
    {
        // Show the year only when the chart spans more than one
        $spansYears = $first->year !== $last->year;

        return match ($group) {
            'day' => $date->format($spansYears ? 'M j, Y' : 'M j'),
            'week' => 'Wk of '.$date->format($spansYears ? 'M j, Y' : 'M j'),
            'month' => $date->format('M Y'),
            'year' => $date->format('Y'),
        };
    }

    /**
     * Inventory metrics for active products.
     */
    public function inventoryReport(): array
    {
        $products = Product::with('category')->where('is_active', true)->get();

        $lowStock = $products->filter(fn ($p) => $p->quantity > 0 && $p->quantity <= $p->minimum_stock);

        $byCategory = [];

        foreach (Category::orderBy('name')->get() as $category) {
            $byCategory[$category->name] = $products->where('category_id', $category->id)->count();
        }

        return [
            'total_products' => $products->count(),
            'total_quantity' => (int) $products->sum('quantity'),
            'inventory_value' => (float) $products->sum(fn ($p) => $p->quantity * $p->cost),
            'retail_value' => (float) $products->sum(fn ($p) => $p->quantity * $p->price),
            'out_of_stock_count' => $products->where('quantity', '<=', 0)->count(),
            'low_stock_count' => $lowStock->count(),
            'by_category' => $byCategory,
            // Items to reorder: out of stock first, then lowest relative to their minimum
            'reorder' => $products
                ->filter(fn ($p) => $p->quantity <= $p->minimum_stock)
                ->sortBy(fn ($p) => $p->minimum_stock > 0 ? $p->quantity / $p->minimum_stock : $p->quantity)
                ->take(8)
                ->values(),
        ];
    }

    /**
     * Labor analytics: services performed on completed sales in the date range,
     * with commission per employee.
     */
    public function laborReport(?string $startDate = null, ?string $endDate = null): array
    {
        $jobs = SaleItem::query()
            ->labor()
            ->whereHas('sale', fn ($q) => $q->where('status', 'completed')->forShopDates($startDate, $endDate));

        $topServices = (clone $jobs)
            ->selectRaw('service_id, MAX(description) as description, SUM(quantity) as jobs, SUM(subtotal) as revenue, SUM(commission) as commission')
            ->groupBy('service_id', 'description')
            ->orderByDesc('revenue')
            ->limit(10)
            ->get()
            ->map(fn ($row) => [
                'name' => $row->description ?? 'Labor',
                'jobs' => (int) $row->jobs,
                'revenue' => (float) $row->revenue,
                'commission' => (float) $row->commission,
            ])
            ->all();

        $perEmployee = (clone $jobs)
            ->whereNotNull('employee_id')
            ->selectRaw('employee_id, COUNT(*) as jobs, SUM(subtotal) as revenue, SUM(commission) as commission')
            ->groupBy('employee_id')
            ->get()
            ->keyBy('employee_id');

        $employees = Employee::whereIn('id', $perEmployee->keys())->get()->keyBy('id');

        $byEmployee = $perEmployee
            ->map(fn ($row, $id) => [
                'id' => $id,
                'name' => $employees[$id]->name ?? 'Former employee',
                'position' => $employees[$id]->position ?? null,
                'jobs' => (int) $row->jobs,
                'revenue' => (float) $row->revenue,
                'commission' => (float) $row->commission,
            ])
            ->sortByDesc('revenue')
            ->values()
            ->all();

        return [
            'labor_revenue' => (float) (clone $jobs)->sum('subtotal'),
            'jobs' => (int) (clone $jobs)->count(),
            'commission' => (float) (clone $jobs)->sum('commission'),
            'unassigned' => (int) (clone $jobs)->whereNull('employee_id')->count(),
            'top_services' => $topServices,
            'by_employee' => $byEmployee,
        ];
    }
}

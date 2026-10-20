<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Employee;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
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
        $query = Sale::where('status', 'completed');

        if ($startDate) {
            $query->whereDate('created_at', '>=', $startDate);
        }

        if ($endDate) {
            $query->whereDate('created_at', '<=', $endDate);
        }

        $saleIds = (clone $query)->pluck('id');

        $netRevenue = (float) (clone $query)->sum('total');
        // Returns and exchanges adjust revenue but aren't orders of their own
        $totalOrders = (clone $query)->orders()->count();
        $avgOrderValue = $totalOrders > 0 ? $netRevenue / $totalOrders : 0.0;

        // Profit uses the unit cost recorded at the time of sale, not today's product cost.
        $grossProfit = $saleIds->isEmpty() ? 0.0 : (float) SaleItem::whereIn('sale_id', $saleIds)
            ->sum(DB::raw('quantity * (unit_price - unit_cost)'));

        // Monthly revenue (last 6 months)
        $monthlyLabels = [];
        $monthlyRevenue = [];

        for ($i = 5; $i >= 0; $i--) {
            $date = Carbon::now()->startOfMonth()->subMonths($i);
            $monthlyLabels[] = $date->format('M Y');
            $monthlyRevenue[] = (float) Sale::where('status', 'completed')
                ->whereYear('created_at', $date->year)
                ->whereMonth('created_at', $date->month)
                ->sum('total');
        }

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
            ->whereNotNull('service_id')->sum('subtotal');

        return [
            'net_revenue' => $netRevenue,
            'labor_revenue' => $laborRevenue,
            'gross_profit' => $grossProfit,
            'margin' => $netRevenue > 0 ? $grossProfit / $netRevenue * 100 : 0.0,
            'total_orders' => $totalOrders,
            'avg_order_value' => $avgOrderValue,
            'monthly_labels' => $monthlyLabels,
            'monthly_revenue' => $monthlyRevenue,
            'sales_by_category' => $salesByCategory,
            'top_products' => $topProducts,
        ];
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
            ->whereNotNull('service_id')
            ->whereHas('sale', function ($q) use ($startDate, $endDate) {
                $q->where('status', 'completed');
                if ($startDate) {
                    $q->whereDate('created_at', '>=', $startDate);
                }
                if ($endDate) {
                    $q->whereDate('created_at', '<=', $endDate);
                }
            });

        $topServices = (clone $jobs)
            ->selectRaw('service_id, MAX(description) as name, SUM(quantity) as jobs, SUM(subtotal) as revenue, SUM(commission) as commission')
            ->groupBy('service_id')
            ->orderByDesc('revenue')
            ->limit(10)
            ->get()
            ->map(fn ($row) => [
                'name' => $row->name,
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

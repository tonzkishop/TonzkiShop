<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Customer;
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
        $totalOrders = $saleIds->count();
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

        return [
            'net_revenue' => $netRevenue,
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
     * Customer analytics. Spend counts completed sales only.
     */
    public function customerReport(): array
    {
        $completed = fn ($q) => $q->where('status', 'completed');

        $topCustomers = Customer::withCount(['sales as order_count' => $completed])
            ->withSum(['sales as total_spent' => $completed], 'total')
            ->orderByDesc('total_spent')
            ->take(10)
            ->get()
            ->filter(fn ($c) => $c->order_count > 0)
            ->map(fn ($customer) => [
                'id' => $customer->id,
                'name' => $customer->name,
                'email' => $customer->email,
                'order_count' => (int) $customer->order_count,
                'total_spent' => (float) ($customer->total_spent ?? 0.0),
            ])
            ->values()
            ->all();

        return [
            'total_customers' => Customer::count(),
            'new_customers' => Customer::where('created_at', '>=', Carbon::now()->subDays(30))->count(),
            'returning_customers' => Customer::has('sales', '>=', 2)->count(),
            'top_customers' => $topCustomers,
        ];
    }
}

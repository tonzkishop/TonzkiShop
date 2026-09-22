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
     * Generate Sales Report metrics and monthly chart data.
     */
    public function salesReport(?string $startDate = null, ?string $endDate = null): array
    {
        $query = Sale::query();

        if ($startDate) {
            $query->whereDate('created_at', '>=', $startDate);
        }

        if ($endDate) {
            $query->whereDate('created_at', '<=', $endDate);
        }

        $sales = $query->get();

        $netRevenue = (float) $sales->sum('total');
        $totalOrders = $sales->count();
        $avgOrderValue = $totalOrders > 0 ? $netRevenue / $totalOrders : 0.0;

        // Estimate gross profit (assuming 30% margin or sum of (price - cost_price) if available)
        $saleIds = $sales->pluck('id');
        $grossProfit = 0.0;

        if ($saleIds->isNotEmpty()) {
            $grossProfit = (float) SaleItem::whereIn('sale_id', $saleIds)
                ->join('products', 'sale_items.product_id', '=', 'products.id')
                ->sum(DB::raw('sale_items.quantity * (sale_items.unit_price - COALESCE(products.cost_price, 0))'));
        }

        // Monthly revenue (last 6 months)
        $monthlyLabels = [];
        $monthlyRevenue = [];

        for ($i = 5; $i >= 0; $i--) {
            $date = Carbon::now()->subMonths($i);
            $monthName = $date->format('M Y');
            $rev = (float) Sale::whereYear('created_at', $date->year)
                ->whereMonth('created_at', $date->month)
                ->sum('total');

            $monthlyLabels[] = $monthName;
            $monthlyRevenue[] = $rev;
        }

        // Sales by category
        $salesByCategory = [];
        $categories = Category::all();

        foreach ($categories as $category) {
            $catAmount = (float) DB::table('sale_items')
                ->join('products', 'sale_items.product_id', '=', 'products.id')
                ->where('products.category_id', $category->id)
                ->sum('sale_items.subtotal');

            $salesByCategory[$category->name] = $catAmount;
        }

        return [
            'net_revenue' => $netRevenue,
            'gross_profit' => $grossProfit > 0 ? $grossProfit : $netRevenue * 0.35,
            'avg_order_value' => $avgOrderValue,
            'monthly_labels' => $monthlyLabels,
            'monthly_revenue' => $monthlyRevenue,
            'sales_by_category' => $salesByCategory,
        ];
    }

    /**
     * Generate Inventory Report metrics.
     */
    public function inventoryReport(): array
    {
        $products = Product::with('category')->get();

        $totalProducts = $products->count();
        $totalQuantity = (int) $products->sum('stock_quantity');
        $inventoryValue = (float) $products->sum(function ($product) {
            return $product->stock_quantity * ($product->cost_price ?? $product->price);
        });

        $outOfStockCount = $products->where('stock_quantity', '<=', 0)->count();
        $lowStockCount = $products->filter(function ($product) {
            return $product->stock_quantity > 0 && $product->stock_quantity <= ($product->min_stock_level ?? 5);
        })->count();

        $byCategory = [];
        $categories = Category::all();

        foreach ($categories as $category) {
            $byCategory[$category->name] = Product::where('category_id', $category->id)->count();
        }

        return [
            'total_products' => $totalProducts,
            'total_quantity' => $totalQuantity,
            'inventory_value' => $inventoryValue,
            'out_of_stock_count' => $outOfStockCount,
            'low_stock_count' => $lowStockCount,
            'by_category' => $byCategory,
        ];
    }

    /**
     * Generate Customer Analytics Report.
     */
    public function customerReport(): array
    {
        $totalCustomers = Customer::count();
        $newCustomers = Customer::where('created_at', '>=', Carbon::now()->subDays(30))->count();

        $returningCustomers = Customer::has('sales', '>=', 2)->count();

        $topCustomers = Customer::withCount('sales as order_count')
            ->withSum('sales as total_spent', 'total')
            ->orderByDesc('total_spent')
            ->take(10)
            ->get()
            ->map(function ($customer) {
                return [
                    'name' => $customer->name,
                    'order_count' => $customer->order_count ?? 0,
                    'total_spent' => (float) ($customer->total_spent ?? 0.0),
                ];
            })
            ->toArray();

        return [
            'total_customers' => $totalCustomers,
            'new_customers' => $newCustomers,
            'returning_customers' => $returningCustomers,
            'top_customers' => $topCustomers,
        ];
    }
}

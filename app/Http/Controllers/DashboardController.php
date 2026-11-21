<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        if ($request->user()->cannot('manage-shop')) {
            return redirect()->route('sales.index');
        }

        $thisMonth = Carbon::now()->startOfMonth();
        $lastMonth = $thisMonth->copy()->subMonth();

        // Revenue (completed sales) this month vs last month
        $revenueThisMonth = $this->revenueBetween($thisMonth, now());
        $revenueLastMonth = $this->revenueBetween($lastMonth, $thisMonth->copy()->subSecond());

        // Orders that weren't cancelled, this month vs last month
        $ordersThisMonth = Sale::orders()->where('status', '!=', 'cancelled')
            ->whereBetween('created_at', [$thisMonth, now()])->count();
        $ordersLastMonth = Sale::orders()->where('status', '!=', 'cancelled')
            ->whereBetween('created_at', [$lastMonth, $thisMonth->copy()->subSecond()])->count();

        $activeProducts = Product::where('is_active', true);
        $productsCount = (clone $activeProducts)->count();
        $lowStockCount = (clone $activeProducts)->where('quantity', '>', 0)
            ->whereColumn('quantity', '<=', 'minimum_stock')->count();
        $outOfStockCount = (clone $activeProducts)->where('quantity', '<=', 0)->count();

        $activeEmployees = Employee::where('is_active', true)->count();
        $commissionEmployees = Employee::where('is_active', true)->where('pay_type', 'commission')->count();

        // Labor (services) billed on completed sales this month
        $laborThisMonth = (float) SaleItem::labor()
            ->whereHas('sale', fn ($q) => $q->where('status', 'completed')->whereBetween('created_at', [$thisMonth, now()]))
            ->sum('subtotal');

        // Revenue for each of the last 12 months, oldest first
        $salesChart = collect(range(11, 0))->map(function (int $monthsAgo) use ($thisMonth) {
            $start = $thisMonth->copy()->subMonths($monthsAgo);

            return [
                'label' => $start->format('M'),
                'full_label' => $start->format('F Y'),
                'value' => $this->revenueBetween($start, $start->copy()->endOfMonth()),
            ];
        });

        $recentSales = Sale::latest()->take(6)->get();

        // Products that need restocking: out of stock first, then the lowest stock
        $lowStockProducts = (clone $activeProducts)
            ->whereColumn('quantity', '<=', 'minimum_stock')
            ->orderBy('quantity')
            ->take(5)
            ->get();

        return view('dashboard.index', [
            'revenueThisMonth' => $revenueThisMonth,
            'revenueTrend' => $this->percentChange($revenueThisMonth, $revenueLastMonth),
            'ordersThisMonth' => $ordersThisMonth,
            'ordersTrend' => $this->percentChange($ordersThisMonth, $ordersLastMonth),
            'productsCount' => $productsCount,
            'lowStockCount' => $lowStockCount,
            'outOfStockCount' => $outOfStockCount,
            'activeEmployees' => $activeEmployees,
            'commissionEmployees' => $commissionEmployees,
            'laborThisMonth' => $laborThisMonth,
            'salesChart' => $salesChart,
            'recentSales' => $recentSales,
            'lowStockProducts' => $lowStockProducts,
        ]);
    }

    private function revenueBetween(Carbon $from, Carbon $to): float
    {
        return (float) Sale::where('status', 'completed')
            ->whereBetween('created_at', [$from, $to])
            ->sum('total');
    }

    /**
     * Percent change from the previous period, or null when there is nothing to
     * compare against (so the view can say so instead of showing a made-up number).
     */
    private function percentChange(float|int $current, float|int $previous): ?float
    {
        if ($previous == 0) {
            return null;
        }

        return ($current - $previous) / $previous * 100;
    }
}

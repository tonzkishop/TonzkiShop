<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $thisMonth = Carbon::now()->startOfMonth();
        $lastMonth = $thisMonth->copy()->subMonth();

        // Revenue (completed sales) this month vs last month
        $revenueThisMonth = $this->revenueBetween($thisMonth, now());
        $revenueLastMonth = $this->revenueBetween($lastMonth, $thisMonth->copy()->subSecond());

        // Orders that weren't cancelled, this month vs last month
        $ordersThisMonth = Sale::where('status', '!=', 'cancelled')
            ->whereBetween('created_at', [$thisMonth, now()])->count();
        $ordersLastMonth = Sale::where('status', '!=', 'cancelled')
            ->whereBetween('created_at', [$lastMonth, $thisMonth->copy()->subSecond()])->count();

        $activeProducts = Product::where('is_active', true);
        $productsCount = (clone $activeProducts)->count();
        $lowStockCount = (clone $activeProducts)->where('quantity', '>', 0)
            ->whereColumn('quantity', '<=', 'minimum_stock')->count();
        $outOfStockCount = (clone $activeProducts)->where('quantity', '<=', 0)->count();

        $customersCount = Customer::count();
        $newCustomers = Customer::where('created_at', '>=', $thisMonth)->count();

        // Revenue for each of the last 12 months, oldest first
        $salesChart = collect(range(11, 0))->map(function (int $monthsAgo) use ($thisMonth) {
            $start = $thisMonth->copy()->subMonths($monthsAgo);

            return [
                'label' => $start->format('M'),
                'full_label' => $start->format('F Y'),
                'value' => $this->revenueBetween($start, $start->copy()->endOfMonth()),
            ];
        });

        $recentSales = Sale::with('customer')->latest()->take(6)->get();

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
            'customersCount' => $customersCount,
            'newCustomers' => $newCustomers,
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

<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;

class DashboardController extends Controller
{
    public function index()
    {
        // Summary Cards
        $totalSales = Sale::where('status', 'completed')->sum('total');
        $ordersCount = Sale::count();
        $productsCount = Product::count();
        $lowStockCount = Product::whereColumn('quantity', '<=', 'minimum_stock')->count();
        $customersCount = Customer::count();

        // Recent Sales
        $recentSales = Sale::with('customer')
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get();

        // We would ideally compute sales per month for the chart here,
        // but for now, we'll pass some mock chart data for visual matching.
        $salesChartData = [
            2300, 2600, 2100, 3400, 2800, 4100, 3600, 4900, 4200, 5600, 5100, 6800,
        ];

        return view('dashboard.index', compact(
            'totalSales',
            'ordersCount',
            'productsCount',
            'lowStockCount',
            'customersCount',
            'recentSales',
            'salesChartData'
        ));
    }
}

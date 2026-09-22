<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Supplier;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function search(Request $request)
    {
        $query = $request->query('query');

        if (strlen($query) < 2) {
            return response()->json([]);
        }

        $results = collect();

        // Search Products
        $products = Product::where('name', 'like', "%{$query}%")
            ->orWhere('sku', 'like', "%{$query}%")
            ->take(5)
            ->get()
            ->map(function ($product) {
                return [
                    'id' => $product->id,
                    'type' => 'Product',
                    'title' => $product->name,
                    'subtitle' => 'SKU: '.$product->sku.' - '.$product->stock_status,
                    'url' => route('inventory.show', $product),
                ];
            });
        $results = $results->merge($products);

        // Search Customers
        $customers = Customer::where('name', 'like', "%{$query}%")
            ->orWhere('email', 'like', "%{$query}%")
            ->take(5)
            ->get()
            ->map(function ($customer) {
                return [
                    'id' => $customer->id,
                    'type' => 'Customer',
                    'title' => $customer->name,
                    'subtitle' => $customer->email,
                    'url' => route('customers.show', $customer),
                ];
            });
        $results = $results->merge($customers);

        // Search Suppliers
        $suppliers = Supplier::where('name', 'like', "%{$query}%")
            ->orWhere('email', 'like', "%{$query}%")
            ->take(3)
            ->get()
            ->map(function ($supplier) {
                return [
                    'id' => $supplier->id,
                    'type' => 'Supplier',
                    'title' => $supplier->name,
                    'subtitle' => $supplier->email,
                    'url' => route('suppliers.show', $supplier),
                ];
            });
        $results = $results->merge($suppliers);

        // Search Sales (Orders)
        $sales = Sale::where('order_number', 'like', "%{$query}%")
            ->take(3)
            ->get()
            ->map(function ($sale) {
                return [
                    'id' => $sale->id,
                    'type' => 'Order',
                    'title' => 'Order #'.$sale->order_number,
                    'subtitle' => 'Total: $'.number_format($sale->total, 2),
                    'url' => route('sales.show', $sale),
                ];
            });
        $results = $results->merge($sales);

        return response()->json($results);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Service;
use App\Models\Supplier;
use App\Support\Money;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function search(Request $request)
    {
        $query = (string) $request->query('query');

        if (strlen($query) < 2) {
            return response()->json([]);
        }

        $like = "%{$query}%";
        $results = collect();

        // Active products only (the OR is grouped so it can't bypass is_active)
        $results = $results->merge(Product::where('is_active', true)
            ->where(fn ($q) => $q->whereLike('name', $like)->orWhereLike('sku', $like))
            ->take(5)
            ->get()
            ->map(fn ($product) => [
                'id' => $product->id,
                'type' => 'Product',
                'title' => $product->name,
                'subtitle' => 'SKU: '.$product->sku.' - '.$product->stock_status,
                'url' => route('inventory.show', $product),
            ]));

        if ($request->user()->can('manage-shop')) {
            $results = $results->merge(Service::where('is_active', true)
                ->whereLike('name', $like)
                ->take(3)
                ->get()
                ->map(fn ($service) => [
                    'id' => $service->id,
                    'type' => 'Service',
                    'title' => $service->name,
                    'subtitle' => Money::format($service->price),
                    'url' => route('services.edit', $service),
                ]));

            $results = $results->merge(Employee::where('is_active', true)
                ->where(fn ($q) => $q->whereLike('name', $like)->orWhereLike('position', $like))
                ->take(3)
                ->get()
                ->map(fn ($employee) => [
                    'id' => $employee->id,
                    'type' => 'Employee',
                    'title' => $employee->name,
                    'subtitle' => $employee->position ?? 'Employee',
                    'url' => route('employees.show', $employee),
                ]));

            $results = $results->merge(Supplier::where('is_active', true)
                ->where(fn ($q) => $q->whereLike('name', $like)->orWhereLike('email', $like))
                ->take(3)
                ->get()
                ->map(fn ($supplier) => [
                    'id' => $supplier->id,
                    'type' => 'Supplier',
                    'title' => $supplier->name,
                    'subtitle' => $supplier->email,
                    'url' => route('suppliers.show', $supplier),
                ]));

        }

        $results = $results->merge(Sale::visibleTo($request->user())
            ->where(fn ($q) => $q->whereLike('order_number', $like)->orWhereLike('customer_name', $like))
            ->latest()
            ->take(3)
            ->get()
            ->map(fn ($sale) => [
                'id' => $sale->id,
                'type' => 'Order',
                'title' => 'Order #'.$sale->order_number,
                'subtitle' => $sale->customer_label.' · '.Money::format($sale->total),
                'url' => route('sales.show', $sale),
            ]));

        return response()->json($results->values());
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->query('tab', 'all');
        $query = Product::with('category')->where('is_active', true);

        if ($tab === 'in_stock') {
            $query->whereColumn('quantity', '>', 'minimum_stock');
        } elseif ($tab === 'low_stock') {
            $query->whereColumn('quantity', '<=', 'minimum_stock')->where('quantity', '>', 0);
        } elseif ($tab === 'out_of_stock') {
            $query->where('quantity', '<=', 0);
        }

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        $products = $query->orderBy('name')->paginate(10)->withQueryString();

        $counts = [
            'all' => Product::where('is_active', true)->count(),
            'in_stock' => Product::where('is_active', true)->whereColumn('quantity', '>', 'minimum_stock')->count(),
            'low_stock' => Product::where('is_active', true)->whereColumn('quantity', '<=', 'minimum_stock')->where('quantity', '>', 0)->count(),
            'out_of_stock' => Product::where('is_active', true)->where('quantity', '<=', 0)->count(),
        ];

        return view('inventory.index', compact('products', 'tab', 'counts'));
    }

    public function create()
    {
        $categories = Category::orderBy('name')->get();

        return view('inventory.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'sku' => 'required|string|max:255|unique:products',
            'category_id' => 'required|exists:categories,id',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'cost' => 'required|numeric|min:0',
            'quantity' => 'required|integer|min:0',
            'minimum_stock' => 'required|integer|min:0',
            'status' => 'required|string',
        ]);

        $validated['is_active'] = $validated['status'] === 'active';

        $product = Product::create($validated);

        return redirect()->route('inventory.show', $product)
            ->with('success', 'Product created successfully.');
    }

    public function show(Product $product)
    {
        if (! $product->is_active) {
            abort(404);
        }
        $product->load(['category', 'images']);

        $soldCount = $product->saleItems()->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->where('sales.status', 'completed')
            ->where('sales.created_at', '>=', now()->subDays(90))
            ->sum('sale_items.quantity');

        return view('inventory.show', compact('product', 'soldCount'));
    }

    public function edit(Product $product)
    {
        if (! $product->is_active) {
            abort(404);
        }
        $categories = Category::orderBy('name')->get();

        return view('inventory.edit', compact('product', 'categories'));
    }

    public function update(Request $request, Product $product)
    {
        if (! $product->is_active) {
            abort(404);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'sku' => 'required|string|max:255|unique:products,sku,'.$product->id,
            'category_id' => 'required|exists:categories,id',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'cost' => 'required|numeric|min:0',
            'quantity' => 'required|integer|min:0',
            'minimum_stock' => 'required|integer|min:0',
            'status' => 'required|string',
        ]);

        $validated['is_active'] = $validated['status'] === 'active';

        // Check if quantity changed to record inventory movement
        if ($product->quantity != $validated['quantity']) {
            $product->inventoryMovements()->create([
                'type' => 'ADJUSTMENT',
                'quantity' => $validated['quantity'] - $product->quantity,
                'previous_quantity' => $product->quantity,
                'new_quantity' => $validated['quantity'],
                'created_by' => auth()->id(),
            ]);
        }

        $product->update($validated);

        return redirect()->route('inventory.show', $product)
            ->with('success', 'Product updated successfully.');
    }

    public function destroy(Product $product)
    {
        $product->update(['is_active' => false]);

        return redirect()->route('inventory.index')
            ->with('success', 'Product deactivated successfully.');
    }

    public function export(Request $request)
    {
        // Simple CSV export
        $products = Product::with('category')->where('is_active', true)->get();

        $filename = 'inventory-export-'.date('Y-m-d').'.csv';
        $headers = [
            'Content-type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=$filename",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $columns = ['SKU', 'Name', 'Category', 'Price', 'Cost', 'Stock', 'Status'];

        $callback = function () use ($products, $columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);

            foreach ($products as $product) {
                $row = [
                    $product->sku,
                    $product->name,
                    $product->category->name ?? '',
                    $product->price,
                    $product->cost,
                    $product->quantity,
                    $product->stock_status,
                ];
                fputcsv($file, $row);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}

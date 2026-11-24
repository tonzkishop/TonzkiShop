<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Support\ShopDate;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function search(Request $request)
    {
        $query = Product::where('is_active', true);

        if ($search = $request->query('q')) {
            $query->where(function ($q) use ($search) {
                $q->whereLike('name', "%{$search}%")
                    ->orWhereLike('sku', "%{$search}%");
            });
        }

        $products = $query->take(10)->get(['id', 'name', 'sku', 'price', 'quantity', 'created_at']);

        return response()->json($products->map(fn (Product $product) => [
            ...$product->toArray(),
            'listed_on' => ShopDate::localDate($product->created_at),
        ]));
    }
}

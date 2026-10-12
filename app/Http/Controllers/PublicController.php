<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Service;
use App\Models\StoreSetting;
use Illuminate\Http\Request;

/**
 * The customer-facing website: services offered and parts availability.
 * No login required, so only public information is shown — never cost,
 * exact stock counts, or supplier details.
 */
class PublicController extends Controller
{
    public function home(Request $request)
    {
        $search = trim((string) $request->query('q'));
        $categoryId = $request->query('category');

        $products = Product::query()
            ->with(['category', 'images'])
            ->where('is_active', true)
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%")))
            ->when(is_numeric($categoryId), fn ($q) => $q->where('category_id', $categoryId))
            ->orderByRaw('quantity <= 0') // in-stock items first
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString()
            ->fragment('parts');

        return view('public.home', [
            'store' => StoreSetting::getSettings(),
            'services' => Service::active()->orderBy('name')->get(),
            'categories' => Category::whereHas('products', fn ($q) => $q->where('is_active', true))->orderBy('name')->get(),
            'products' => $products,
            'search' => $search,
            'categoryId' => $categoryId,
        ]);
    }
}

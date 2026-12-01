<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->query('tab', 'all');
        abort_if(in_array($tab, ['inactive', 'archived'], true) && $request->user()->cannot('manage-shop'), 403);

        $filters = [
            'search' => $request->query('search'),
            'category_id' => $request->query('category_id'),
            'min_price' => $request->query('min_price'),
            'max_price' => $request->query('max_price'),
        ];

        // Base query with the search / category / price filters applied.
        // Shared by the listing and the tab counts so the badges match the results.
        $base = function (bool $active = true, bool $archived = false) use ($filters) {
            $query = Product::where('is_active', $active);

            if ($archived) {
                $query->whereNotNull('archived_at');
            } else {
                $query->whereNull('archived_at');
            }

            if ($filters['search']) {
                $search = $filters['search'];
                $query->where(function ($q) use ($search) {
                    $q->whereLike('name', "%{$search}%")
                        ->orWhereLike('sku', "%{$search}%");
                });
            }

            if (is_numeric($filters['category_id'])) {
                $query->where('category_id', $filters['category_id']);
            }

            if (is_numeric($filters['min_price'])) {
                $query->where('price', '>=', $filters['min_price']);
            }

            if (is_numeric($filters['max_price'])) {
                $query->where('price', '<=', $filters['max_price']);
            }

            return $query;
        };

        $recentCutoff = now()->subDays(7);

        // Apply the same tab filter to the listing and its count.
        $applyTab = function ($query, string $tab) use ($recentCutoff) {
            return match ($tab) {
                'recently_added' => $query->where('created_at', '>=', $recentCutoff),
                'in_stock' => $query->whereColumn('quantity', '>', 'minimum_stock'),
                'low_stock' => $query->whereColumn('quantity', '<=', 'minimum_stock')->where('quantity', '>', 0),
                'out_of_stock' => $query->where('quantity', '<=', 0),
                default => $query,
            };
        };

        $listing = $applyTab($base(! in_array($tab, ['inactive', 'archived'], true), $tab === 'archived')->with(['category', 'images']), $tab);

        if ($tab === 'inactive') {
            $listing->withExists(['saleItems', 'inventoryMovements'])->latest('updated_at')->orderByDesc('id');
        } elseif ($tab === 'archived') {
            $listing->latest('archived_at')->orderByDesc('id');
        } elseif ($tab === 'recently_added') {
            $listing->latest('created_at')->orderByDesc('id');
        } else {
            $listing->orderBy('name');
        }

        $products = $listing->paginate(10)->withQueryString();

        $counts = [
            'all' => $base()->count(),
            'recently_added' => $tab === 'recently_added' ? $products->total() : $applyTab($base(), 'recently_added')->count(),
            'in_stock' => $applyTab($base(), 'in_stock')->count(),
            'low_stock' => $applyTab($base(), 'low_stock')->count(),
            'out_of_stock' => $applyTab($base(), 'out_of_stock')->count(),
            'inactive' => $base(false)->count(),
            'archived' => $base(false, true)->count(),
        ];

        $categories = Category::orderedForSelection()->get();

        // Params the tab links and pagination must carry over.
        $filterParams = array_filter($filters, fn ($v) => $v !== null && $v !== '');

        return view('inventory.index', compact('products', 'tab', 'counts', 'categories', 'filterParams'));
    }

    public function create()
    {
        $categories = Category::orderedForSelection()->get();
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();

        return view('inventory.create', compact('categories', 'suppliers'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'sku' => 'required|string|max:255|unique:products',
            'category_id' => 'required|exists:categories,id',
            'supplier_id' => 'nullable|exists:suppliers,id',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'cost' => 'required|numeric|min:0',
            'quantity' => 'required|integer|min:0',
            'minimum_stock' => 'required|integer|min:0',
            'status' => 'required|string',
            'images' => 'nullable|array|max:6',
            'images.*' => 'image|max:4096',
        ]);

        $validated['is_active'] = $validated['status'] === 'active';

        $product = DB::transaction(function () use ($validated, $request): Product {
            $product = Product::create(Arr::except($validated, 'images'));
            $this->storeImages($request, $product);

            return $product;
        });

        $redirect = $product->is_active
            ? redirect()->route('inventory.show', $product)
            : redirect()->route('inventory.index', ['tab' => 'inactive']);

        return $redirect->with('success', 'Product created successfully.');
    }

    public function show(Request $request, Product $product)
    {
        if (! $product->is_active) {
            abort(404);
        }
        $product->load(['category', 'images', 'supplier']);

        $soldCount = $product->saleItems()->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->where('sales.status', 'completed')
            ->whereNull('sales.deleted_at')
            ->where('sales.created_at', '>=', now()->subDays(90))
            ->sum('sale_items.quantity');

        $stockMovements = $request->user()->can('manage-shop')
            ? $product->inventoryMovements()
                ->with('creator:id,name')
                ->latest('id')
                ->limit(25)
                ->get()
            : collect();

        return view('inventory.show', compact('product', 'soldCount', 'stockMovements'));
    }

    public function edit(Product $product)
    {
        if (! $product->is_active) {
            abort(404);
        }
        $categories = Category::orderedForSelection()->get();
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();

        return view('inventory.edit', compact('product', 'categories', 'suppliers'));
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
            'supplier_id' => 'nullable|exists:suppliers,id',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'cost' => 'required|numeric|min:0',
            'minimum_stock' => 'required|integer|min:0',
            'status' => 'required|string',
            'images' => 'nullable|array|max:6',
            'images.*' => 'image|max:4096',
            'remove_images' => 'nullable|array',
            'remove_images.*' => ['integer', 'distinct', Rule::exists('product_images', 'id')->where('product_id', $product->id)],
            'stock_action' => ['nullable', 'required_with:stock_quantity,stock_reason', Rule::in(['in', 'out'])],
            'stock_quantity' => ['nullable', 'required_with:stock_action', 'integer', 'min:1', 'max:1000000'],
            'stock_reason' => ['nullable', 'required_with:stock_action', 'string', 'max:255'],
            'original_quantity' => 'sometimes|required|integer|min:0',
        ], [
            'stock_action.required_with' => 'Choose Stock in or Stock out to record a stock adjustment.',
            'stock_action.in' => 'Choose either Stock in or Stock out.',
            'stock_quantity.required_with' => 'Enter the quantity to adjust.',
            'stock_quantity.min' => 'Stock adjustment quantity must be at least 1.',
            'stock_reason.required_with' => 'Provide a reason for the stock adjustment.',
        ]);

        $validated['is_active'] = $validated['status'] === 'active';

        $product = DB::transaction(function () use ($product, $validated, $request): Product {
            $product = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
            abort_unless($product->is_active, 404);

            $stockAction = Arr::pull($validated, 'stock_action');
            $stockQuantity = Arr::pull($validated, 'stock_quantity');
            $stockReason = Arr::pull($validated, 'stock_reason');
            $originalQuantity = Arr::pull($validated, 'original_quantity');
            $originalQuantity = $originalQuantity === null ? null : (int) $originalQuantity;

            if ($stockAction !== null) {
                $stockQuantity = (int) $stockQuantity;

                if ($originalQuantity !== $product->quantity) {
                    // Redisplay live stock and preserve other edits when validation redirects back.
                    $request->merge(['original_quantity' => $product->quantity]);
                    throw ValidationException::withMessages([
                        'stock_quantity' => "Stock is now {$product->quantity}. Review the stock adjustment and save again.",
                    ]);
                }

                if ($stockAction === 'out' && $stockQuantity > $product->quantity) {
                    throw ValidationException::withMessages([
                        'stock_quantity' => "Cannot stock out {$stockQuantity}; only {$product->quantity} on hand.",
                    ]);
                }

                $previousQuantity = $product->quantity;
                $delta = $stockAction === 'in' ? $stockQuantity : -$stockQuantity;
                $newQuantity = $previousQuantity + $delta;

                $product->inventoryMovements()->create([
                    'type' => $stockAction === 'in' ? InventoryMovement::TYPE_STOCK_IN : InventoryMovement::TYPE_STOCK_OUT,
                    'quantity' => $delta,
                    'previous_quantity' => $previousQuantity,
                    'new_quantity' => $newQuantity,
                    'reason' => trim((string) $stockReason),
                    'created_by' => auth()->id(),
                ]);
                $product->quantity = $newQuantity;
            }

            $product->update(Arr::except($validated, ['images', 'remove_images']));
            $legacyPaths = [];
            foreach ($product->images()->whereIn('id', $validated['remove_images'] ?? [])->get() as $image) {
                if (! $image->isStoredInDatabase()) {
                    $legacyPaths[] = $image->storage_path;
                }

                $image->delete();
            }

            if (! $product->images()->where('is_primary', true)->exists()) {
                $product->images()->orderBy('id')->first()?->update(['is_primary' => true]);
            }

            $this->storeImages($request, $product);

            if ($legacyPaths !== []) {
                DB::afterCommit(fn () => Storage::disk('public')->delete($legacyPaths));
            }

            return $product;
        });

        if (! $product->is_active) {
            return redirect()->route('inventory.index', ['tab' => 'inactive'])
                ->with('success', 'Product moved to Inactive products.');
        }

        return redirect()->route('inventory.show', $product)->with('success', 'Product updated successfully.');
    }

    public function destroy(Product $product)
    {
        $product->update(['is_active' => false, 'status' => 'inactive']);

        return redirect()->route('inventory.index', ['tab' => 'inactive'])
            ->with('success', 'Product deactivated successfully.');
    }

    public function reactivate(Product $product): RedirectResponse
    {
        $updated = Product::whereKey($product->id)->whereNull('archived_at')
            ->update(['is_active' => true, 'status' => 'active']);

        if (! $updated) {
            return redirect()->route('inventory.index', ['tab' => 'archived'])
                ->with('error', 'Restore an archived product before reactivating it.');
        }

        return redirect()->route('inventory.show', $product)
            ->with('success', "{$product->name} is active again.");
    }

    public function archive(Product $product): RedirectResponse
    {
        $updated = Product::whereKey($product->id)->where('is_active', false)->whereNull('archived_at')
            ->update(['archived_at' => now()]);

        $redirect = redirect()->route('inventory.index', ['tab' => 'inactive']);

        return $updated
            ? $redirect->with('success', 'Product moved to Archived products. Its sales and stock history is preserved.')
            : $redirect->with('error', 'Only inactive products can be archived.');
    }

    public function restore(Product $product): RedirectResponse
    {
        $updated = Product::whereKey($product->id)->where('is_active', false)->whereNotNull('archived_at')
            ->update(['archived_at' => null]);

        $redirect = redirect()->route('inventory.index', ['tab' => 'inactive']);

        return $updated
            ? $redirect->with('success', 'Product restored to Inactive products.')
            : $redirect->with('error', 'Only archived products can be restored.');
    }

    public function permanentlyDelete(Product $product): RedirectResponse
    {
        return DB::transaction(function () use ($product): RedirectResponse {
            $product = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
            $redirect = redirect()->route('inventory.index', ['tab' => 'inactive']);

            if ($product->is_active) {
                return $redirect->with('error', 'Set the product to inactive before deleting it.');
            }

            if ($product->archived_at !== null) {
                return redirect()->route('inventory.index', ['tab' => 'archived'])
                    ->with('error', 'Restore the product to Inactive products before deleting it.');
            }

            if ($product->saleItems()->exists() || $product->inventoryMovements()->exists()) {
                return $redirect->with('error', 'This product has sales or stock history. Archive it to remove it from Inactive products.');
            }

            $paths = $product->images()->pluck('storage_path')->all();
            $product->delete();
            DB::afterCommit(function () use ($paths): void {
                Storage::disk('public')->delete($paths);
            });

            return $redirect->with('success', 'Product permanently deleted.');
        });
    }

    public function export(Request $request)
    {
        // Simple CSV export
        $products = Product::with(['category', 'supplier'])->where('is_active', true)->get();

        $filename = 'inventory-export-'.date('Y-m-d').'.csv';
        $headers = [
            'Content-type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=$filename",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $columns = ['SKU', 'Name', 'Category', 'Supplier', 'Price', 'Cost', 'Stock', 'Status'];

        $callback = function () use ($products, $columns) {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel reads accented names correctly
            fputcsv($file, $columns);

            foreach ($products as $product) {
                $row = [
                    $product->sku,
                    $product->name,
                    $product->category->name ?? '',
                    $product->supplier->name ?? '',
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

    /**
     * Store photo bytes in the shared database, separately from catalog metadata.
     */
    private function storeImages(Request $request, Product $product): void
    {
        if (! $request->hasFile('images')) {
            return;
        }

        $primary = $product->images()->where('is_primary', true)->first();

        if ($primary && ! $primary->isStoredInDatabase() && ! Storage::disk('public')->exists($primary->storage_path)) {
            $primary->update(['is_primary' => false]);
            $primary = null;
        }

        $hasPrimary = $primary !== null;

        foreach ($request->file('images') as $file) {
            $filename = $file->hashName();

            $image = $product->images()->create([
                'storage_path' => 'products/'.$filename,
                'url' => 'product-photos/'.$filename,
                'alt_text' => $product->name,
                'is_primary' => ! $hasPrimary,
            ]);

            DB::table('product_image_files')->insert([
                'product_image_id' => $image->id,
                'mime_type' => $file->getMimeType(),
                'contents' => base64_encode($file->get()),
            ]);

            $hasPrimary = true;
        }
    }
}

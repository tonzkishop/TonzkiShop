<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status') === 'inactive' ? 'inactive' : 'active';

        $counts = [
            'active' => Supplier::whereNull('removed_at')->where('is_active', true)->count(),
            'inactive' => Supplier::whereNull('removed_at')->where('is_active', false)->count(),
        ];

        $query = Supplier::whereNull('removed_at')->where('is_active', $status === 'active');

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->whereLike('name', "%{$search}%")
                    ->orWhereLike('email', "%{$search}%")
                    ->orWhereLike('contact_person', "%{$search}%");
            });
        }

        $suppliers = $query->withCount(['products' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('name')->paginate(10)->withQueryString();

        return view('suppliers.index', compact('suppliers', 'status', 'counts'));
    }

    public function create()
    {
        return view('suppliers.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:255',
            'address' => 'nullable|string',
            'contact_person' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'status' => 'required|in:active,inactive',
        ]);

        $validated['is_active'] = $validated['status'] === 'active';

        $supplier = Supplier::create($validated);

        return redirect()->route('suppliers.show', $supplier)
            ->with('success', 'Supplier created successfully.');
    }

    public function show(Supplier $supplier)
    {
        $products = $supplier->products()
            ->with('category')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        // What they supply at a glance, e.g. Brakes (3), Tires (2)
        $categories = $products->groupBy(fn ($p) => $p->category->name ?? 'Uncategorized')
            ->map->count()
            ->sortDesc();

        return view('suppliers.show', compact('supplier', 'products', 'categories'));
    }

    public function edit(Supplier $supplier)
    {
        abort_if($supplier->removed_at !== null, 404);

        return view('suppliers.edit', compact('supplier'));
    }

    public function update(Request $request, Supplier $supplier)
    {
        abort_if($supplier->removed_at !== null, 404);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:255',
            'address' => 'nullable|string',
            'contact_person' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'status' => 'required|in:active,inactive',
        ]);

        $validated['is_active'] = $validated['status'] === 'active';

        unset($validated['status']);
        $updated = Supplier::whereKey($supplier->id)->whereNull('removed_at')->update($validated);
        abort_unless($updated, 404);

        return redirect()->route('suppliers.show', $supplier)
            ->with('success', 'Supplier updated successfully.');
    }

    public function destroy(Supplier $supplier)
    {
        $supplier->update(['is_active' => false]);

        return redirect()->route('suppliers.index')
            ->with('success', 'Supplier deactivated successfully.');
    }

    public function reactivate(Supplier $supplier)
    {
        $updated = Supplier::whereKey($supplier->id)->whereNull('removed_at')->update(['is_active' => true]);
        abort_unless($updated, 404);

        return redirect()->route('suppliers.show', $supplier)
            ->with('success', "{$supplier->name} is active again.");
    }

    public function remove(Supplier $supplier): RedirectResponse
    {
        $updated = Supplier::whereKey($supplier->id)->where('is_active', false)->whereNull('removed_at')
            ->update(['removed_at' => now()]);

        $redirect = redirect()->route('suppliers.index', ['status' => 'inactive']);

        return $updated
            ? $redirect->with('success', 'Supplier removed from the list. Existing product links are preserved.')
            : $redirect->with('error', 'Only inactive suppliers can be removed.');
    }
}

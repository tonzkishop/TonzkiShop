<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSaleRequest;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Services\SaleService;
use Exception;
use Illuminate\Http\Request;

class SaleController extends Controller
{
    public function index(Request $request)
    {
        $query = Sale::with(['customer', 'creator']);

        if ($search = $request->query('search')) {
            // Grouped so the OR can't escape the status filter below
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($c) use ($search) {
                        $c->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $sales = $query->orderBy('created_at', 'desc')
            ->paginate(10)
            ->withQueryString();

        $counts = [
            'all' => Sale::count(),
            'completed' => Sale::where('status', 'completed')->count(),
            'pending' => Sale::where('status', 'pending')->count(),
            'cancelled' => Sale::where('status', 'cancelled')->count(),
        ];

        return view('sales.index', compact('sales', 'counts'));
    }

    public function create(Request $request)
    {
        $customers = Customer::where('is_active', true)->orderBy('name')->get();
        // optionally load a pre-selected product
        $preselectedProduct = null;
        if ($sku = $request->query('product')) {
            $preselectedProduct = Product::where('sku', $sku)->first();
        }

        return view('sales.create', compact('customers', 'preselectedProduct'));
    }

    public function store(StoreSaleRequest $request, SaleService $saleService)
    {
        try {
            $sale = $saleService->createSale(
                $request->validated(),
                $request->user()->id
            );

            return redirect()->route('sales.show', $sale)
                ->with('success', 'Sale created successfully.');
        } catch (Exception $e) {
            return back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function show(Sale $sale)
    {
        $sale->load(['customer', 'creator', 'items.product']);

        return view('sales.show', compact('sale'));
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSaleRequest;
use App\Http\Requests\StoreSaleReturnRequest;
use App\Models\Employee;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Service;
use App\Services\SaleService;
use App\Support\Money;
use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SaleController extends Controller
{
    public function index(Request $request)
    {
        $sales = $this->filtered($request)
            ->with('creator')
            ->withCount(['items as service_count' => fn ($q) => $q->labor()])
            ->orderBy('created_at', 'desc')
            ->paginate(10)
            ->withQueryString();

        $visible = Sale::visibleTo($request->user());
        $counts = [
            'all' => (clone $visible)->count(),
            'completed' => (clone $visible)->orders()->where('status', 'completed')->count(),
            'return' => (clone $visible)->where('type', 'return')->count(),
            'exchange' => (clone $visible)->where('type', 'exchange')->count(),
        ];

        return view('sales.index', compact('sales', 'counts'));
    }

    public function create(Request $request)
    {
        $preselectedProduct = null;

        if ($sku = $request->query('product')) {
            $preselectedProduct = Product::where('sku', $sku)->where('is_active', true)->first();
        }

        $serviceFields = $request->user()->can('manage-shop')
            ? ['id', 'name', 'price', 'default_commission']
            : ['id', 'name', 'price'];
        $services = Service::active()->orderBy('name')->get($serviceFields);
        $employees = Employee::active()->where('pay_type', 'commission')->orderBy('name')->get(['id', 'name', 'position']);

        return view('sales.create', compact('preselectedProduct', 'services', 'employees'));
    }

    public function store(StoreSaleRequest $request, SaleService $saleService)
    {
        $data = $request->validated();

        try {
            $sale = $saleService->createSale(
                $data,
                $request->user()->id
            );

            return redirect()->route('sales.show', $sale)
                ->with('success', 'Sale created successfully.');
        } catch (Exception $e) {
            return back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function createReturn(Request $request)
    {
        if (! $request->filled('sale_item_id')) {
            return redirect()->route('sales.index')->with('error', 'Start a return from the original sale.');
        }

        $saleItem = null;
        if ($request->has('sale_item_id')) {
            $saleItem = SaleItem::with(['sale', 'product'])
                ->whereHas('sale', fn ($query) => $query->visibleTo($request->user())->orders()->where('status', 'completed'))
                ->whereHas('product')
                ->where('quantity', '>', 0)
                ->findOrFail($request->query('sale_item_id'));
        }

        if ($saleItem->returnable_quantity === 0) {
            return redirect()->route('sales.show', $saleItem->sale)->with('error', 'This item has already been fully returned or exchanged.');
        }

        $selectedProduct = $saleItem ? [
            'id' => $saleItem->product_id,
            'name' => $saleItem->product->name,
            'sku' => $saleItem->product->sku,
            'price' => (float) $saleItem->unit_price,
            'quantity' => $saleItem->product->quantity,
            'listedOn' => $saleItem->product->created_at->toDateString(),
        ] : null;

        return view('sales.return', ['reasons' => Sale::RETURN_REASONS, 'saleItem' => $saleItem, 'selectedProduct' => $selectedProduct]);
    }

    public function storeReturn(StoreSaleReturnRequest $request, SaleService $saleService)
    {
        try {
            $sale = $saleService->createReturn($request->validated(), $request->user()->id);

            return redirect()->route('sales.show', $sale)
                ->with('success', $sale->type_label.' recorded.');
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        } catch (Exception $e) {
            return back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function show(Sale $sale)
    {
        abort_unless(Gate::allows('view-sale', $sale), 404);

        $sale->load(['creator', 'items.product', 'items.service', 'items.employee']);
        if (! $sale->isReturnOrExchange()) {
            $sale->items->load('returns.sale:id,type');
        }

        return view('sales.show', compact('sale'));
    }

    public function destroy(Request $request, Sale $sale, SaleService $saleService): RedirectResponse
    {
        try {
            $saleService->deleteSale($sale, $request->user()->id);
        } catch (ValidationException $exception) {
            return redirect()->route('sales.index')->with('error', $exception->validator->errors()->first());
        }

        return redirect()->route('sales.index')
            ->with('success', 'Transaction moved to Recently Deleted. Its stock and financial effects were reversed.');
    }

    /**
     * Download the filtered sales (same filters as the list) as a CSV that opens in Excel.
     */
    public function export(Request $request): StreamedResponse
    {
        $sales = $this->filtered($request)
            ->with(['creator', 'items'])
            ->orderBy('created_at')
            ->get();

        $from = $request->query('from');
        $to = $request->query('to');
        $name = 'sales'.($from ? "_from_{$from}" : '').($to ? "_to_{$to}" : '').'.csv';
        $currency = Money::CODE;

        return response()->streamDownload(function () use ($sales, $currency) {
            $out = fopen('php://output', 'w');

            // UTF-8 BOM so Excel shows names and symbols correctly
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'Order number', 'Type', 'Reason', 'Date', 'Time', 'Customer', 'Phone', 'Status',
                'Parts', 'Services', "Subtotal ({$currency})", 'Tax rate', "Tax ({$currency})",
                "Total ({$currency})", 'Commission paid', 'Recorded by',
            ]);

            foreach ($sales as $sale) {
                fputcsv($out, [
                    $sale->order_number,
                    $sale->type_label,
                    $sale->return_reason_label,
                    $sale->created_at->copy()->setTimezone('Asia/Manila')->format('Y-m-d'),
                    $sale->created_at->copy()->setTimezone('Asia/Manila')->format('H:i'),
                    $sale->customer_name ?? 'Walk-in',
                    $sale->customer_phone,
                    ucfirst($sale->display_status),
                    $sale->items->whereNotNull('product_id')->sum('quantity'),
                    $sale->items->filter(fn (SaleItem $item) => $item->isService())->sum('quantity'),
                    number_format((float) $sale->subtotal, 2, '.', ''),
                    rtrim(rtrim(number_format($sale->tax_rate * 100, 2, '.', ''), '0'), '.').'%',
                    number_format((float) $sale->tax_amount, 2, '.', ''),
                    number_format((float) $sale->total, 2, '.', ''),
                    number_format((float) $sale->items->sum('commission'), 2, '.', ''),
                    $sale->creator->name ?? '',
                ]);
            }

            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Sales matching the list filters: search, status, and from/to dates.
     */
    private function filtered(Request $request): Builder
    {
        $query = Sale::visibleTo($request->user());

        if ($search = $request->query('search')) {
            // Grouped so the OR can't escape the status filter below
            $query->where(function ($q) use ($search) {
                $q->whereLike('order_number', "%{$search}%")
                    ->orWhereLike('customer_name', "%{$search}%")
                    ->orWhereLike('customer_phone', "%{$search}%");
            });
        }

        if ($status = $request->query('status')) {
            if ($status === 'completed') {
                $query->orders()->where('status', $status);
            } else {
                $query->where(in_array($status, ['return', 'exchange'], true) ? 'type' : 'status', $status);
            }
        }

        if ($from = $this->date($request->query('from'))) {
            $query->where('created_at', '>=', $from->startOfDay());
        }

        if ($to = $this->date($request->query('to'))) {
            $query->where('created_at', '<=', $to->endOfDay());
        }

        return $query;
    }

    private function date(?string $value): ?Carbon
    {
        if (! $value) {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }
}

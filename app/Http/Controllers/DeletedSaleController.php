<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Services\SaleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DeletedSaleController extends Controller
{
    public function index(): View
    {
        $sales = Sale::onlyTrashed()->latest('deleted_at')->orderByDesc('id')->paginate(15);

        return view('sales.deleted', compact('sales'));
    }

    public function restore(Request $request, Sale $sale, SaleService $saleService): RedirectResponse
    {
        try {
            $saleService->restoreSale($sale, $request->user()->id);
        } catch (ValidationException $exception) {
            return to_route('sales.deleted.index')->with('error', $exception->validator->errors()->first());
        }

        return to_route('sales.deleted.index')->with('success', 'Transaction restored.');
    }

    public function restoreAll(Request $request, SaleService $saleService): RedirectResponse
    {
        try {
            DB::transaction(function () use ($request, $saleService): void {
                // Original sales must be active before their adjustments can be restored.
                foreach (Sale::onlyTrashed()->orders()->lazyById() as $sale) {
                    $saleService->restoreSale($sale, $request->user()->id);
                }
                foreach (Sale::onlyTrashed()->whereIn('type', ['return', 'exchange'])->lazyById() as $sale) {
                    $saleService->restoreSale($sale, $request->user()->id);
                }
            }, attempts: 3);
        } catch (ValidationException $exception) {
            return to_route('sales.deleted.index')->with('error', $exception->validator->errors()->first());
        }

        return to_route('sales.deleted.index')->with('success', 'All deleted transactions restored.');
    }

    public function purge(Sale $sale, SaleService $saleService): RedirectResponse
    {
        try {
            $saleService->purgeSale($sale);
        } catch (ValidationException $exception) {
            return to_route('sales.deleted.index')->with('error', $exception->validator->errors()->first());
        }

        return to_route('sales.deleted.index')->with('success', 'Transaction permanently deleted.');
    }

    public function purgeAll(SaleService $saleService): RedirectResponse
    {
        try {
            DB::transaction(function () use ($saleService): void {
                // Remove linked adjustments before the original sales they reference.
                foreach (Sale::onlyTrashed()->whereIn('type', ['return', 'exchange'])->lazyById() as $sale) {
                    $saleService->purgeSale($sale);
                }
                foreach (Sale::onlyTrashed()->orders()->lazyById() as $sale) {
                    $saleService->purgeSale($sale);
                }
            }, attempts: 3);
        } catch (ValidationException $exception) {
            return to_route('sales.deleted.index')->with('error', $exception->validator->errors()->first());
        }

        return to_route('sales.deleted.index')->with('success', 'All deleted transactions permanently removed.');
    }
}

<?php

namespace App\Services;

use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Service;
use App\Models\StoreSetting;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaleService
{
    /**
     * Sales tax as a fraction (0.08 = 8%), set in Settings. The New Sale screen
     * reads this too, so the total shown at the counter matches what's charged.
     */
    public static function taxRate(): float
    {
        return (float) StoreSetting::getSettings()->tax_rate;
    }

    public function deleteSale(Sale $sale, int $userId): void
    {
        DB::transaction(function () use ($sale, $userId): void {
            $this->lockOriginalSales($sale);
            $sale = Sale::whereKey($sale->id)->lockForUpdate()->firstOrFail();
            if (SaleItem::whereIn('original_sale_item_id', $sale->items()->select('id'))->whereHas('sale')->exists()) {
                throw ValidationException::withMessages([
                    'sale' => 'Delete the linked returns or exchanges before deleting the original sale.',
                ]);
            }

            $this->applySaleStock($sale, $userId, restoring: false);
            $sale->delete();
        }, attempts: 3);
    }

    public function restoreSale(Sale $sale, int $userId): void
    {
        DB::transaction(function () use ($sale, $userId): void {
            $this->lockOriginalSales($sale);
            $sale = Sale::onlyTrashed()->whereKey($sale->id)->lockForUpdate()->firstOrFail();
            $adjustments = $sale->items()->whereNotNull('original_sale_item_id')->get()->groupBy('original_sale_item_id');

            foreach ($adjustments as $originalId => $entries) {
                $originalItem = SaleItem::with('sale')->findOrFail($originalId);
                if (! $originalItem->sale) {
                    throw ValidationException::withMessages([
                        'sale' => "Restore the original sale before restoring {$sale->order_number}.",
                    ]);
                }
                $quantity = -(int) $entries->sum('quantity');
                $remainingQuantity = $originalItem->returnable_quantity;
                if ($quantity > $remainingQuantity) {
                    throw ValidationException::withMessages([
                        'sale' => "Cannot restore {$sale->order_number}: the original sale no longer has enough quantity available to return.",
                    ]);
                }

                $refundTax = $this->recordedRefundTaxCents($sale, (float) $entries->sum('subtotal'));
                $remainingTax = $this->remainingRefundTaxCents($originalItem);
                if ($refundTax > $remainingTax || ($quantity === $remainingQuantity && $refundTax !== $remainingTax)) {
                    throw ValidationException::withMessages([
                        'sale' => "Cannot restore {$sale->order_number} because its recorded refund conflicts with the tax remaining on the original receipt.",
                    ]);
                }
            }

            $this->applySaleStock($sale, $userId, restoring: true);
            $sale->restore();
        }, attempts: 3);
    }

    public function purgeSale(Sale $sale): void
    {
        DB::transaction(function () use ($sale): void {
            $this->lockOriginalSales($sale);
            $sale = Sale::onlyTrashed()->whereKey($sale->id)->lockForUpdate()->firstOrFail();
            if (SaleItem::whereIn('original_sale_item_id', $sale->items()->select('id'))->exists()) {
                throw ValidationException::withMessages([
                    'sale' => 'Permanently delete the linked returns or exchanges before permanently deleting the original sale.',
                ]);
            }

            InventoryMovement::where('reference_type', Sale::class)->where('reference_id', $sale->id)->delete();
            $sale->forceDelete();
        }, attempts: 3);
    }

    private function lockOriginalSales(Sale $sale): void
    {
        Sale::withTrashed()
            ->whereHas('items', fn ($query) => $query->whereIn('id', $sale->items()->whereNotNull('original_sale_item_id')->select('original_sale_item_id')))
            ->orderBy('id')->lockForUpdate()->get(['id']);
    }

    private function applySaleStock(Sale $sale, int $userId, bool $restoring): void
    {
        $movements = InventoryMovement::where('reference_type', Sale::class)
            ->where('reference_id', $sale->id)->get();
        $changes = $movements->groupBy('product_id')->map(fn ($rows) => (int) $rows->sum('quantity'));
        $products = Product::whereIn('id', $changes->keys())->orderBy('id')->lockForUpdate()->get();

        foreach ($products as $product) {
            $change = $restoring ? $changes[$product->id] : -$changes[$product->id];
            if ($product->quantity + $change < 0) {
                $message = $restoring
                    ? "Cannot restore this transaction: reapplying it would make stock negative for {$product->name}."
                    : "Cannot delete this transaction: reversing it would make stock negative for {$product->name}.";

                throw ValidationException::withMessages(['sale' => $message]);
            }

            if ($change !== 0) {
                $this->moveStock($product, $change, $restoring ? 'SALE_RESTORATION' : 'SALE_DELETION', null, $userId);
            }
        }
    }

    /**
     * Record a sale of parts (`items`) and/or services (`services`).
     */
    public function createSale(array $data, int $userId): Sale
    {
        return DB::transaction(function () use ($data, $userId) {
            $subtotal = 0;
            $lines = [];

            // ---- Parts: lock rows, check stock, decrement ----
            $partItems = $data['items'] ?? [];
            $products = Product::whereIn('id', collect($partItems)->pluck('product_id'))
                ->lockForUpdate()->get()->keyBy('id');

            foreach ($partItems as $itemData) {
                $product = $products->get($itemData['product_id']);

                if (! $product) {
                    throw new Exception("Product ID {$itemData['product_id']} not found.");
                }

                if ($product->quantity < $itemData['quantity']) {
                    throw new Exception("Insufficient stock for {$product->name}. Available: {$product->quantity}");
                }

                $lineTotal = $product->price * $itemData['quantity'];
                $subtotal += $lineTotal;

                $lines[] = [
                    'product_id' => $product->id,
                    'quantity' => $itemData['quantity'],
                    'unit_price' => $product->price,
                    'unit_cost' => $product->cost,
                    'subtotal' => $lineTotal,
                    'commission' => 0,
                ];

                $product->quantity -= $itemData['quantity'];
                $product->save();
            }

            // ---- Services: price and commission as entered at the counter ----
            $serviceItems = $data['services'] ?? [];
            $services = Service::whereIn('id', collect($serviceItems)->pluck('service_id'))->get()->keyBy('id');

            foreach ($serviceItems as $serviceData) {
                $serviceId = $serviceData['service_id'] ?? null;
                $service = $serviceId ? $services->get($serviceId) : null;

                if ($serviceId && ! $service) {
                    throw new Exception("Service ID {$serviceId} not found.");
                }

                $quantity = (int) ($serviceData['quantity'] ?? 1);
                $price = (float) ($serviceData['price'] ?? $service?->price ?? 0);
                $commission = (float) ($serviceData['commission'] ?? $service?->default_commission ?? 0);
                $lineTotal = $price * $quantity;
                $subtotal += $lineTotal;

                $lines[] = [
                    'service_id' => $service?->id,
                    'employee_id' => $serviceData['employee_id'] ?? null,
                    'description' => $service?->name ?? $this->clean($serviceData['description'] ?? null) ?? 'Labor',
                    'quantity' => $quantity,
                    'unit_price' => $price,
                    // The commission paid out is this job's labor cost, so profit reflects it
                    'unit_cost' => $quantity > 0 ? round($commission / $quantity, 2) : 0,
                    'subtotal' => $lineTotal,
                    'commission' => $commission,
                ];
            }

            if (empty($lines)) {
                throw new Exception('Add at least one part or service to the sale.');
            }

            $taxRate = self::taxRate();
            $taxAmount = round($subtotal * $taxRate, 2);

            $sale = Sale::create([
                'order_number' => $this->generateOrderNumber(),
                'customer_name' => $this->clean($data['customer_name'] ?? null),
                'customer_phone' => $this->clean($data['customer_phone'] ?? null),
                'subtotal' => $subtotal,
                'tax_rate' => $taxRate,
                'tax_amount' => $taxAmount,
                'total' => $subtotal + $taxAmount,
                'status' => 'completed',
                'created_by' => $userId,
            ]);

            foreach ($lines as $line) {
                $sale->items()->create($line);

                if (isset($line['product_id'])) {
                    $product = $products->get($line['product_id']);

                    InventoryMovement::create([
                        'product_id' => $product->id,
                        'type' => 'SALE',
                        'quantity' => -$line['quantity'],
                        'previous_quantity' => $product->quantity + $line['quantity'],
                        'new_quantity' => $product->quantity,
                        'reference_type' => Sale::class,
                        'reference_id' => $sale->id,
                        'created_by' => $userId,
                    ]);
                }
            }

            return $sale;
        });
    }

    /**
     * Record a return or exchange as its own ledger entry.
     *
     * The returned item is a negative line (refunded), an exchanged item a positive
     * one, so the entry's total is what the shop pays back (negative) or collects
     * (positive), and revenue and profit adjust by exactly that amount.
     *
     * Only change-of-mind returns go back on the shelf; defective and warranty
     * items aren't sellable, so stock is left alone for those.
     */
    public function createReturn(array $data, int $userId): Sale
    {
        return DB::transaction(function () use ($data, $userId) {
            $type = $data['type'];
            $quantity = (int) ($data['quantity'] ?? 1);
            $exchangeId = $type === 'exchange' ? ($data['exchange_product_id'] ?? null) : null;

            $itemId = $data['sale_item_id'] ?? null;
            $originalSale = Sale::whereKey(SaleItem::whereKey($itemId)->value('sale_id'))->lockForUpdate()->first();
            $originalItem = $originalSale?->items()->whereKey($itemId)->lockForUpdate()->first();
            if (! $originalItem || $originalItem->product_id !== (int) $data['product_id']
                || $originalItem->quantity <= 0 || $originalSale->status !== 'completed'
                || $originalSale->isReturnOrExchange()) {
                throw ValidationException::withMessages(['sale_item_id' => 'Choose a product from a completed sale.']);
            }
            $originalItem->setRelation('sale', $originalSale);
            $remainingQuantity = $originalItem->returnable_quantity;
            if ($quantity < 1 || $quantity > $remainingQuantity) {
                throw ValidationException::withMessages(['quantity' => 'The quantity exceeds the remaining quantity available to return.']);
            }

            $products = Product::whereIn('id', array_filter([$data['product_id'], $exchangeId]))
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            $returned = $products->get($data['product_id']);
            if (! $returned) {
                throw new Exception('The returned item was not found.');
            }

            $exchanged = $exchangeId ? $products->get($exchangeId) : null;
            if ($type === 'exchange' && ! $exchanged) {
                throw new Exception('Choose the item the customer is taking in exchange.');
            }

            // Refund the price recorded on the original sale.
            $paid = [
                'price' => (float) $originalItem->unit_price,
                'cost' => (float) $originalItem->unit_cost,
            ];
            $lines = [[
                'original_sale_item_id' => $originalItem->id,
                'product_id' => $returned->id,
                'quantity' => -$quantity,
                'unit_price' => $paid['price'],
                'unit_cost' => $paid['cost'],
                'subtotal' => -round($paid['price'] * $quantity, 2),
                'commission' => 0,
            ]];

            if ($exchanged) {
                $lines[] = [
                    'product_id' => $exchanged->id,
                    'quantity' => $quantity,
                    'unit_price' => $exchanged->price,
                    'unit_cost' => $exchanged->cost,
                    'subtotal' => round($exchanged->price * $quantity, 2),
                    'commission' => 0,
                ];
            }

            $subtotal = round(array_sum(array_column($lines, 'subtotal')), 2);
            $taxRate = $exchanged ? self::taxRate() : (float) $originalSale->tax_rate;
            $refundedTaxCents = round($this->remainingRefundTaxCents($originalItem) * $quantity / $remainingQuantity);
            $replacementTaxCents = $exchanged ? round($lines[1]['subtotal'] * 100 * $taxRate) : 0;
            $taxAmount = ($replacementTaxCents - $refundedTaxCents) / 100;

            $sale = Sale::create([
                'order_number' => $this->generateOrderNumber($type === 'exchange' ? 'EXC' : 'RET'),
                'type' => $type,
                'customer_name' => $this->clean($data['customer_name'] ?? null),
                'customer_phone' => $this->clean(array_key_exists('customer_phone', $data)
                    ? $data['customer_phone']
                    : $originalSale->customer_phone),
                'subtotal' => $subtotal,
                'tax_rate' => $taxRate,
                'tax_amount' => $taxAmount,
                'total' => $subtotal + $taxAmount,
                'status' => 'completed',
                'return_reason' => $data['reason'],
                'purchase_date' => $data['purchase_date'],
                'created_by' => $userId,
            ]);

            foreach ($lines as $line) {
                $sale->items()->create($line);
            }

            // Restock first so a change-of-mind swap for the same item nets out
            if ($data['reason'] === 'change_of_mind') {
                $this->moveStock($returned, $quantity, 'RETURN', $sale, $userId);
            }

            if ($exchanged) {
                if ($exchanged->quantity < $quantity) {
                    throw new Exception("Insufficient stock for {$exchanged->name}. Available: {$exchanged->quantity}");
                }

                $this->moveStock($exchanged, -$quantity, 'EXCHANGE', $sale, $userId);
            }

            return $sale;
        }, attempts: 3);
    }

    /**
     * Allocate the receipt's recorded tax in line order so the last cent is
     * refunded exactly once, even across separate item and partial returns.
     */
    public function remainingRefundTaxCents(SaleItem $item): int
    {
        $receipt = $item->sale;
        if ((float) $receipt->subtotal <= 0 || (float) $receipt->tax_amount <= 0) {
            return 0;
        }

        $receiptTaxCents = (int) round((float) $receipt->tax_amount * 100);
        $before = (float) $receipt->items()->where('id', '<', $item->id)->sum('subtotal');
        $cumulativeTax = fn (float $subtotal): int => (int) round($receiptTaxCents * $subtotal / (float) $receipt->subtotal);
        $lineTax = $cumulativeTax($before + (float) $item->subtotal) - $cumulativeTax($before);

        $alreadyRefunded = $item->returns()->with('sale')->get()->sum(
            fn (SaleItem $adjustment): int => $this->recordedRefundTaxCents($adjustment->sale, (float) $adjustment->subtotal)
        );

        return max(0, $lineTax - $alreadyRefunded);
    }

    private function recordedRefundTaxCents(Sale $adjustment, float $returnedSubtotal): int
    {
        $replacementSubtotal = (float) $adjustment->subtotal - $returnedSubtotal;
        $replacementTax = (int) round($replacementSubtotal * 100 * (float) $adjustment->tax_rate);

        return $replacementTax - (int) round((float) $adjustment->tax_amount * 100);
    }

    private function moveStock(Product $product, int $change, string $type, ?Sale $sale, int $userId): void
    {
        $previous = $product->quantity;
        $product->quantity += $change;
        $product->save();

        InventoryMovement::create([
            'product_id' => $product->id,
            'type' => $type,
            'quantity' => $change,
            'previous_quantity' => $previous,
            'new_quantity' => $product->quantity,
            'reference_type' => $sale ? Sale::class : null,
            'reference_id' => $sale?->id,
            'created_by' => $userId,
        ]);
    }

    private function clean(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function generateOrderNumber(string $prefix = 'ORD'): string
    {
        return $prefix.'-'.date('Ymd').'-'.strtoupper(substr(uniqid(), -5));
    }
}

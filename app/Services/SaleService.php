<?php

namespace App\Services;

use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Service;
use App\Models\StoreSetting;
use Exception;
use Illuminate\Support\Facades\DB;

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
                $service = $services->get($serviceData['service_id']);

                if (! $service) {
                    throw new Exception("Service ID {$serviceData['service_id']} not found.");
                }

                $quantity = (int) ($serviceData['quantity'] ?? 1);
                $price = (float) ($serviceData['price'] ?? $service->price);
                $commission = (float) ($serviceData['commission'] ?? $service->default_commission);
                $lineTotal = $price * $quantity;
                $subtotal += $lineTotal;

                $lines[] = [
                    'service_id' => $service->id,
                    'employee_id' => $serviceData['employee_id'] ?? null,
                    'description' => $service->name,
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

    private function clean(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function generateOrderNumber(): string
    {
        return 'ORD-'.date('Ymd').'-'.strtoupper(substr(uniqid(), -5));
    }
}

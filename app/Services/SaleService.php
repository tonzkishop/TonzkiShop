<?php

namespace App\Services;

use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\Sale;
use Exception;
use Illuminate\Support\Facades\DB;

class SaleService
{
    /**
     * Sales tax applied to every order. The New Sale screen reads this too,
     * so the total shown at the counter always matches what's charged.
     */
    public const TAX_RATE = 0.08;

    public function createSale(array $data, int $userId): Sale
    {
        return DB::transaction(function () use ($data, $userId) {
            $subtotal = 0;

            // Extract items and sort out totals
            $items = [];

            // Lock the products
            $productIds = collect($data['items'])->pluck('product_id')->toArray();
            $products = Product::whereIn('id', $productIds)->lockForUpdate()->get()->keyBy('id');

            foreach ($data['items'] as $itemData) {
                $product = $products->get($itemData['product_id']);

                if (! $product) {
                    throw new Exception("Product ID {$itemData['product_id']} not found.");
                }

                if ($product->quantity < $itemData['quantity']) {
                    throw new Exception("Insufficient stock for {$product->name}. Available: {$product->quantity}");
                }

                $itemSubtotal = $product->price * $itemData['quantity'];
                $subtotal += $itemSubtotal;

                $items[] = [
                    'product_id' => $product->id,
                    'quantity' => $itemData['quantity'],
                    'unit_price' => $product->price,
                    'unit_cost' => $product->cost,
                    'subtotal' => $itemSubtotal,
                ];

                // Decrement inventory
                $previousQuantity = $product->quantity;
                $product->quantity -= $itemData['quantity'];
                $product->save();

                // We'll create inventory movements after we have the sale ID
            }

            $taxRate = self::TAX_RATE;
            $taxAmount = $subtotal * $taxRate;
            $total = $subtotal + $taxAmount;

            // Create Sale
            $sale = Sale::create([
                'order_number' => $this->generateOrderNumber(),
                'customer_id' => $data['customer_id'] ?? null,
                'subtotal' => $subtotal,
                'tax_rate' => $taxRate,
                'tax_amount' => $taxAmount,
                'total' => $total,
                'status' => 'completed',
                'created_by' => $userId,
            ]);

            // Create Sale Items and Inventory Movements
            foreach ($items as $item) {
                $sale->items()->create($item);

                $product = $products->get($item['product_id']);

                InventoryMovement::create([
                    'product_id' => $product->id,
                    'type' => 'SALE',
                    'quantity' => -$item['quantity'],
                    'previous_quantity' => $product->quantity + $item['quantity'], // reconstructed
                    'new_quantity' => $product->quantity,
                    'reference_type' => Sale::class,
                    'reference_id' => $sale->id,
                    'created_by' => $userId,
                ]);
            }

            return $sale;
        });
    }

    private function generateOrderNumber(): string
    {
        $prefix = 'ORD-';
        $date = date('Ymd');
        $random = strtoupper(substr(uniqid(), -5));

        return $prefix.$date.'-'.$random;
    }
}

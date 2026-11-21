<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Collection;

/**
 * Alerts for the header bell, worked out from the shop's current state rather than
 * stored: stock problems, orders still pending, and recent returns/exchanges.
 *
 * Each alert has a `key` that changes when the situation changes (e.g. stock drops
 * further), so the bell can tell which ones the user has already seen.
 */
class NotificationService
{
    /**
     * @return Collection<int, array{key: string, tone: string, icon: string, title: string, body: string, url: string, time: ?string}>
     */
    public function all(?User $user = null): Collection
    {
        $alerts = collect();

        $stock = Product::where('is_active', true)
            ->whereColumn('quantity', '<=', 'minimum_stock')
            ->orderBy('quantity')
            ->orderBy('name')
            ->get(['id', 'name', 'sku', 'quantity', 'minimum_stock']);

        foreach ($stock as $product) {
            $out = $product->quantity <= 0;

            $alerts->push([
                'key' => ($out ? 'out' : 'low')."-{$product->id}-{$product->quantity}",
                'tone' => $out ? 'danger' : 'warning',
                'icon' => 'stock',
                'title' => $out ? "{$product->name} is out of stock" : "{$product->name} is low on stock",
                'body' => $out
                    ? "Restock soon · alert at {$product->minimum_stock}"
                    : "{$product->quantity} left · alert at {$product->minimum_stock}",
                'url' => route('inventory.show', $product),
                'time' => null,
            ]);
        }

        $sales = $user ? Sale::visibleTo($user) : Sale::query();
        $pending = (clone $sales)->orders()->where('status', 'pending')->latest()->get(['id', 'order_number', 'customer_name', 'total', 'created_at']);

        foreach ($pending as $sale) {
            $alerts->push([
                'key' => "pending-{$sale->id}",
                'tone' => 'accent',
                'icon' => 'order',
                'title' => "Order {$sale->order_number} is pending",
                'body' => $sale->customer_label.' · '.Money::format($sale->total),
                'url' => route('sales.show', $sale),
                'time' => $sale->created_at->diffForHumans(),
            ]);
        }

        $returns = (clone $sales)->whereIn('type', ['return', 'exchange'])
            ->where('created_at', '>=', now()->subDays(7))
            ->latest()
            ->get(['id', 'order_number', 'type', 'customer_name', 'return_reason', 'total', 'created_at']);

        foreach ($returns as $sale) {
            $alerts->push([
                'key' => "return-{$sale->id}",
                'tone' => 'neutral',
                'icon' => 'return',
                'title' => "{$sale->type_label} {$sale->order_number}",
                'body' => $sale->customer_label.' · '.$sale->return_reason_label.' · '.Money::format($sale->total),
                'url' => route('sales.show', $sale),
                'time' => $sale->created_at->diffForHumans(),
            ]);
        }

        $preferences = $user?->notification_preferences ?? [];

        return $alerts->filter(fn (array $alert): bool => $preferences[
            $alert['icon'] === 'stock' ? 'low_stock_alerts' : 'transaction_alerts'
        ] ?? true)->values();
    }
}

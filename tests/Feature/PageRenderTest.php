<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Smoke test: every page renders with real data in the database.
 * Catches Blade / component errors and queries that only fail once rows exist.
 */
class PageRenderTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_page_renders_with_data(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $customer = Customer::factory()->create();
        $product = Product::factory()->create();
        Product::factory()->lowStock()->create();
        Product::factory()->outOfStock()->create();
        $supplier = Supplier::create(['name' => 'Metro Moto Parts', 'is_active' => true]);

        $sale = Sale::factory()->for($customer)->create(['created_by' => $user->id]);
        SaleItem::factory()->for($sale)->for($product)->create();
        Sale::factory()->pending()->create(['created_by' => $user->id]);
        Sale::factory()->cancelled()->create(['created_by' => $user->id]);

        $pages = [
            route('dashboard'),
            route('inventory.index'),
            route('inventory.index', ['tab' => 'low_stock']),
            route('inventory.create'),
            route('inventory.show', $product),
            route('inventory.edit', $product),
            route('sales.index'),
            route('sales.index', ['status' => 'pending']),
            route('sales.create'),
            route('sales.show', $sale),
            route('customers.index'),
            route('customers.create'),
            route('customers.show', $customer),
            route('customers.edit', $customer),
            route('suppliers.index'),
            route('suppliers.create'),
            route('suppliers.show', $supplier),
            route('suppliers.edit', $supplier),
            route('reports.index', ['tab' => 'sales']),
            route('reports.index', ['tab' => 'inventory']),
            route('reports.index', ['tab' => 'customers']),
            route('settings.index'),
            route('profile.edit'),
        ];

        foreach ($pages as $url) {
            $this->actingAs($user)->get($url)->assertOk();
        }
    }
}

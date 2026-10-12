<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Service;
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
        $supplier = Supplier::create(['name' => 'Metro Moto Parts', 'is_active' => true]);
        $product = Product::factory()->create(['supplier_id' => $supplier->id]);
        Product::factory()->lowStock()->create();
        Product::factory()->outOfStock()->create();
        $mechanic = Employee::factory()->commission()->create();
        $cashier = Employee::factory()->create(['pay_frequency' => 'daily', 'salary' => 25]);
        $service = Service::factory()->create();

        $sale = Sale::factory()->create(['customer_name' => 'Ana Reyes', 'created_by' => $user->id]);
        SaleItem::factory()->for($sale)->for($product)->create();
        SaleItem::factory()->for($sale)->create(['product_id' => null, 'service_id' => $service->id, 'employee_id' => $mechanic->id, 'description' => $service->name, 'commission' => 10]);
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
            route('sales.index', ['status' => 'pending', 'from' => now()->subMonth()->toDateString(), 'to' => now()->toDateString()]),
            route('sales.create'),
            route('sales.show', $sale),
            route('services.index'),
            route('services.create'),
            route('services.edit', $service),
            route('employees.index'),
            route('employees.create'),
            route('employees.show', $mechanic),
            route('employees.show', $cashier),
            route('employees.edit', $cashier),
            route('employees.payroll'),
            route('suppliers.index'),
            route('suppliers.create'),
            route('suppliers.show', $supplier),
            route('suppliers.edit', $supplier),
            route('reports.index', ['tab' => 'sales']),
            route('reports.index', ['tab' => 'inventory']),
            route('reports.index', ['tab' => 'labor']),
            route('settings.index'),
            route('profile.edit'),
        ];

        foreach ($pages as $url) {
            $this->actingAs($user)->get($url)->assertOk();
        }
    }

    public function test_public_site_renders_for_guests(): void
    {
        Product::factory()->create();
        Service::factory()->create();

        $this->get(route('home'))->assertOk();
        $this->get(route('home', ['q' => 'x', 'category' => 1, 'page' => 2]))->assertOk();
    }
}

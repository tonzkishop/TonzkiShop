<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Service;
use App\Models\Supplier;
use App\Models\User;
use App\Support\ShopDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class RolePermissionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_cannot_access_management_pages_or_submit_management_actions(): void
    {
        $product = Product::factory()->create();
        $employee = Employee::factory()->create();
        $supplier = Supplier::factory()->create();
        $service = Service::factory()->create();
        $sale = Sale::factory()->create();
        $this->actingAs(User::factory()->create());

        foreach (['inventory' => $product, 'employees' => $employee, 'suppliers' => $supplier, 'services' => $service] as $resource => $model) {
            $this->get(route($resource.'.create'))->assertForbidden();
            $this->get(route($resource.'.edit', $model))->assertForbidden();
            $this->post(route($resource.'.store'), [])->assertForbidden();
            $this->put(route($resource.'.update', $model), [])->assertForbidden();
            $this->delete(route($resource.'.destroy', $model))->assertForbidden();
        }

        foreach (['employees' => $employee, 'suppliers' => $supplier] as $resource => $model) {
            $this->get(route($resource.'.index'))->assertForbidden();
            $this->get(route($resource.'.show', $model))->assertForbidden();
            $this->patch(route($resource.'.reactivate', $model))->assertForbidden();
            $this->delete(route($resource.'.remove', $model))->assertForbidden();
        }

        foreach (['inventory.reactivate', 'inventory.archive', 'inventory.restore'] as $route) {
            $this->patch(route($route, $product))->assertForbidden();
        }

        foreach (['services.index', 'employees.payroll', 'reports.index', 'register', 'inventory.export', 'sales.export'] as $route) {
            $this->get(route($route))->assertForbidden();
        }

        $this->put(route('settings.update'), ['store_name' => 'Unauthorized change'])->assertForbidden();
        $this->post(route('register.store'), ['role' => 'admin'])->assertForbidden();
        $this->delete(route('inventory.delete', $product))->assertForbidden();
        $this->delete(route('sales.destroy', $sale))->assertForbidden();

        $this->assertDatabaseCount('sales', 1);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'is_active' => true]);
        $this->assertDatabaseHas('employees', ['id' => $employee->id, 'is_active' => true]);
        $this->assertDatabaseHas('suppliers', ['id' => $supplier->id, 'is_active' => true]);
    }

    public function test_staff_product_lookup_exposes_prices_and_stock_without_management_information(): void
    {
        $product = Product::factory()->create(['name' => 'Staff lookup part', 'cost' => 61.37]);
        $this->actingAs(User::factory()->create());

        $this->get(route('inventory.index'))->assertOk()
            ->assertSee('Staff lookup part')
            ->assertDontSee(route('inventory.edit', $product), false)
            ->assertDontSee(route('inventory.create'), false)
            ->assertDontSee(route('inventory.export'), false)
            ->assertDontSee(route('employees.index'), false)
            ->assertDontSee(route('reports.index'), false)
            ->assertSee(route('settings.index'), false);
        $this->get(route('inventory.show', $product))->assertOk()
            ->assertDontSee('Unit cost')->assertDontSee('Margin')
            ->assertDontSee('61.37')->assertDontSee(route('inventory.edit', $product), false);
        $this->get(route('api.products.search', ['q' => 'Staff lookup']))->assertOk()
            ->assertJsonPath('0.name', 'Staff lookup part')
            ->assertJsonMissingPath('0.cost')
            ->assertJsonMissingPath('0.supplier_id');
        $this->get(route('inventory.index', ['tab' => 'inactive']))->assertForbidden();
        $this->get(route('inventory.index', ['tab' => 'archived']))->assertForbidden();
    }

    public function test_staff_can_only_read_their_own_sales_across_lists_receipts_search_and_notifications(): void
    {
        $staff = User::factory()->create();
        $own = Sale::factory()->create(['created_by' => $staff->id, 'order_number' => 'MATCH-OWN']);
        $other = Sale::factory()->create(['order_number' => 'MATCH-SECRET', 'customer_name' => 'Secret Customer', 'status' => 'pending']);
        Sale::factory()->create(['order_number' => 'RET-SECRET', 'customer_name' => 'Secret Return Customer', 'type' => 'return']);
        $item = SaleItem::factory()->for($other)->create();
        $this->actingAs($staff);

        $this->get(route('dashboard'))->assertRedirect(route('sales.index'));
        $this->get(route('sales.index'))->assertOk()->assertSee('MATCH-OWN')
            ->assertDontSee('MATCH-SECRET')->assertDontSee('RET-SECRET')->assertDontSee('Secret Customer')
            ->assertViewHas('counts', ['all' => 1, 'completed' => 1, 'return' => 0, 'exchange' => 0]);
        $this->get(route('sales.show', $own))->assertOk()->assertSee('Print receipt');
        $this->get(route('sales.show', $other))->assertNotFound();
        $this->get(route('api.search', ['query' => 'MATCH']))->assertOk()->assertJsonCount(1)->assertJsonPath('0.title', 'Order #MATCH-OWN');
        $this->get(route('sales.returns.create', ['sale_item_id' => $item->id]))->assertNotFound();
        $this->post(route('sales.returns.store'), [
            'customer_name' => 'Juan Dela Cruz',
            'customer_phone' => '0917 123 4567', 'sale_item_id' => $item->id])->assertNotFound();
        $this->assertDatabaseCount('sales', 3);
    }

    public function test_staff_can_record_sales_and_returns_with_optional_commissions(): void
    {
        $staff = User::factory()->create();
        $product = Product::factory()->create(['price' => 100, 'quantity' => 5]);
        $service = Service::factory()->create(['default_commission' => 17.89]);
        $this->actingAs($staff);

        $this->get(route('sales.create'))->assertOk()
            ->assertSee('Add labor')->assertDontSee('17.89')
            ->assertSee('Commission (optional)')->assertSee('job_commission_')->assertDontSee('Manage services');

        $this->post(route('sales.store'), [
            'customer_name' => 'Juan Dela Cruz',
            'customer_phone' => '0917 123 4567',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'services' => [['service_id' => $service->id, 'price' => 50]],
        ])->assertSessionHasNoErrors()->assertRedirect();
        $sale = Sale::firstOrFail();
        $item = $sale->items()->whereNotNull('product_id')->firstOrFail();
        $this->assertSame($staff->id, $sale->created_by);
        $this->assertDatabaseHas('sale_items', ['sale_id' => $sale->id, 'service_id' => $service->id, 'commission' => 17.89]);
        $this->get(route('sales.show', $sale))->assertDontSee('Commission paid');
        $this->get(route('sales.returns.create', ['sale_item_id' => $item->id]))->assertOk();

        $this->post(route('sales.returns.store'), [
            'customer_name' => 'Juan Dela Cruz',
            'customer_phone' => '0917 123 4567',
            'sale_item_id' => $item->id,
            'product_id' => $product->id,
            'purchase_date' => ShopDate::localDate($sale->created_at),
            'reason' => 'change_of_mind',
            'type' => 'return',
            'quantity' => 1,
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('sales', ['type' => 'return', 'created_by' => $staff->id]);
    }

    #[TestWith([['commission' => 35.5], 35.5])]
    #[TestWith([['commission' => 0], 0.0])]
    #[TestWith([['commission' => null], 0.0])]
    #[TestWith([['commission' => ''], 0.0])]
    #[TestWith([[], 0.0])]
    public function test_staff_can_save_custom_labor_with_optional_commission(array $commission, float $expected): void
    {
        $staff = User::factory()->create();
        $employee = Employee::factory()->commission()->create();

        $this->actingAs($staff)->post(route('sales.store'), [
            'customer_name' => 'Juan Dela Cruz',
            'customer_phone' => '0917 123 4567',
            'services' => [array_merge([
                'description' => 'Chain adjustment',
                'employee_id' => $employee->id,
                'price' => 150,
            ], $commission)],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $sale = Sale::firstOrFail();
        $this->assertSame($staff->id, $sale->created_by);
        $this->assertDatabaseHas('sale_items', [
            'sale_id' => $sale->id,
            'employee_id' => $employee->id,
            'description' => 'Chain adjustment',
            'commission' => $expected,
            'unit_cost' => $expected,
        ]);
    }

    public function test_staff_can_override_a_saved_service_commission(): void
    {
        $service = Service::factory()->create(['default_commission' => 17.89]);

        $this->actingAs(User::factory()->create())->post(route('sales.store'), [
            'customer_name' => 'Juan Dela Cruz',
            'customer_phone' => '0917 123 4567',
            'services' => [['service_id' => $service->id, 'price' => 100, 'commission' => 25]],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseHas('sale_items', ['service_id' => $service->id, 'commission' => 25, 'unit_cost' => 25]);
    }

    #[TestWith([-1])]
    #[TestWith(['invalid'])]
    public function test_staff_cannot_save_invalid_commissions(int|string $commission): void
    {
        $this->actingAs(User::factory()->create())->post(route('sales.store'), [
            'customer_name' => 'Juan Dela Cruz',
            'customer_phone' => '0917 123 4567',
            'services' => [['description' => 'Labor', 'price' => 100, 'commission' => $commission]],
        ])->assertSessionHasErrors('services.0.commission');

        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseCount('sale_items', 0);
    }

    public function test_staff_search_does_not_expose_employee_supplier_or_service_management_results(): void
    {
        Employee::factory()->create(['name' => 'Private Match Employee']);
        Supplier::factory()->create(['name' => 'Private Match Supplier']);
        Service::factory()->create(['name' => 'Private Match Service']);

        $this->actingAs(User::factory()->create())->get(route('api.search', ['query' => 'Private Match']))
            ->assertOk()->assertExactJson([]);
    }

    #[TestWith(['staff'])]
    #[TestWith(['admin'])]
    public function test_disabled_accounts_cannot_sign_in_or_use_existing_shop_sessions(string $role): void
    {
        $disabled = User::factory()->create(['role' => $role, 'is_active' => false]);

        $this->post(route('login'), ['email' => $disabled->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->actingAs($disabled)->get(route('sales.index'))->assertForbidden();
        $this->get(route('api.products.search'))->assertForbidden();
    }

    public function test_admin_can_access_all_sales_and_management_pages(): void
    {
        $admin = User::factory()->admin()->create();
        $otherSale = Sale::factory()->create();
        $this->actingAs($admin);

        foreach (['dashboard', 'inventory.create', 'services.index', 'employees.payroll', 'suppliers.index', 'reports.index', 'settings.index', 'register'] as $route) {
            $this->get(route($route))->assertOk();
        }
        $this->get(route('sales.show', $otherSale))->assertOk();
        $this->get(route('sales.export'))->assertOk();
    }
}

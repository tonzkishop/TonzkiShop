<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Employee;
use App\Models\Product;
use App\Models\SaleItem;
use App\Models\Supplier;
use App\Models\User;
use App\Services\PayrollService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ReactivationTest extends TestCase
{
    use RefreshDatabase;

    public function test_inactive_products_are_listed_separately_with_a_reactivate_button(): void
    {
        $active = Product::factory()->create(['is_active' => true]);
        $inactive = Product::factory()->create(['is_active' => false, 'status' => 'inactive']);
        $this->actingAs(User::factory()->admin()->create());

        $this->get(route('inventory.index', ['tab' => 'inactive']))
            ->assertOk()
            ->assertSee($inactive->sku)
            ->assertDontSee($active->sku)
            ->assertSee(route('inventory.reactivate', $inactive), false)
            ->assertDontSee('href="'.route('inventory.show', $inactive).'"', false)
            ->assertViewHas('counts', ['all' => 1, 'recently_added' => 1, 'in_stock' => 1, 'low_stock' => 0, 'out_of_stock' => 0, 'inactive' => 1, 'archived' => 0]);

        $this->get(route('inventory.index'))
            ->assertSee($active->sku)
            ->assertDontSee($inactive->sku)
            ->assertDontSee(route('inventory.reactivate', $active), false);
    }

    public function test_inactive_inventory_respects_search_category_and_price_filters(): void
    {
        $category = Category::factory()->create();
        $match = Product::factory()->for($category)->create(['name' => 'Brake rotor', 'price' => 100, 'is_active' => false]);
        $expensive = Product::factory()->for($category)->create(['name' => 'Brake premium', 'price' => 500, 'is_active' => false]);
        $otherCategory = Product::factory()->create(['name' => 'Brake kit', 'price' => 100, 'is_active' => false]);
        $otherName = Product::factory()->for($category)->create(['name' => 'Tire', 'sku' => 'TIRE-ONLY', 'price' => 100, 'is_active' => false]);

        $this->actingAs(User::factory()->admin()->create())->get(route('inventory.index', [
            'tab' => 'inactive', 'search' => 'Brake', 'category_id' => $category->id, 'min_price' => 50, 'max_price' => 200,
        ]))
            ->assertOk()
            ->assertSee($match->sku)
            ->assertDontSee($expensive->sku)
            ->assertDontSee($otherCategory->sku)
            ->assertDontSee($otherName->sku)
            ->assertViewHas('counts', ['all' => 0, 'recently_added' => 0, 'in_stock' => 0, 'low_stock' => 0, 'out_of_stock' => 0, 'inactive' => 1, 'archived' => 0]);
    }

    public function test_inactive_product_can_be_reactivated_and_edited_again(): void
    {
        $product = Product::factory()->create(['is_active' => false, 'status' => 'inactive', 'quantity' => 7]);

        $this->actingAs(User::factory()->admin()->create())->patch(route('inventory.reactivate', $product))
            ->assertRedirect(route('inventory.show', $product))
            ->assertSessionHas('success', "{$product->name} is active again.");

        $this->assertDatabaseHas('products', ['id' => $product->id, 'is_active' => true, 'status' => 'active', 'quantity' => 7]);
        $this->get(route('inventory.show', $product))->assertOk();
        $this->get(route('inventory.edit', $product))->assertOk();
        $this->get(route('inventory.index'))->assertSee($product->sku);
        $this->get(route('inventory.index', ['tab' => 'inactive']))->assertDontSee($product->sku);
    }

    public function test_guests_cannot_reactivate_products(): void
    {
        $product = Product::factory()->create(['is_active' => false, 'status' => 'inactive']);

        $this->patch(route('inventory.reactivate', $product))->assertRedirect(route('login'));

        $this->assertDatabaseHas('products', ['id' => $product->id, 'is_active' => false, 'status' => 'inactive']);
    }

    public function test_inactive_suppliers_are_listed_under_the_inactive_tab(): void
    {
        $active = Supplier::factory()->create(['is_active' => true]);
        $inactive = Supplier::factory()->create(['is_active' => false]);

        $this->actingAs(User::factory()->admin()->create())->get(route('suppliers.index', ['status' => 'inactive']))
            ->assertOk()
            ->assertSee(route('suppliers.show', $inactive), false)
            ->assertDontSee(route('suppliers.show', $active), false)
            ->assertSee(route('suppliers.reactivate', $inactive), false);
    }

    public function test_inactive_supplier_page_opens_and_can_be_reactivated(): void
    {
        $user = User::factory()->admin()->create();
        $supplier = Supplier::factory()->create(['is_active' => false]);

        $this->actingAs($user)->get(route('suppliers.show', $supplier))
            ->assertOk()
            ->assertSee(route('suppliers.reactivate', $supplier), false)
            ->assertDontSee('Deactivate supplier');
        $this->actingAs($user)->get(route('suppliers.edit', $supplier))->assertOk();

        $this->actingAs($user)->patch(route('suppliers.reactivate', $supplier))
            ->assertRedirect(route('suppliers.show', $supplier));

        $this->assertTrue($supplier->fresh()->is_active);
        $this->actingAs($user)->get(route('suppliers.index'))
            ->assertSee(route('suppliers.show', $supplier), false);
    }

    public function test_inactive_employees_are_listed_under_the_inactive_tab(): void
    {
        $active = Employee::factory()->create(['is_active' => true]);
        $inactive = Employee::factory()->create(['is_active' => false]);

        $this->actingAs(User::factory()->admin()->create())->get(route('employees.index', ['status' => 'inactive']))
            ->assertOk()
            ->assertSee(route('employees.show', $inactive), false)
            ->assertDontSee(route('employees.show', $active), false)
            ->assertSee(route('employees.reactivate', $inactive), false);
    }

    public function test_inactive_employee_can_be_reactivated(): void
    {
        $user = User::factory()->admin()->create();
        $employee = Employee::factory()->create(['is_active' => false]);

        $this->actingAs($user)->get(route('employees.show', $employee))
            ->assertOk()
            ->assertSee(route('employees.reactivate', $employee), false);

        $this->actingAs($user)->patch(route('employees.reactivate', $employee))
            ->assertRedirect(route('employees.show', $employee));

        $this->assertTrue($employee->fresh()->is_active);
        $this->actingAs($user)->get(route('employees.index'))
            ->assertSee(route('employees.show', $employee), false);
    }

    public function test_active_record_pages_show_no_reactivate_button(): void
    {
        $user = User::factory()->admin()->create();
        $supplier = Supplier::factory()->create(['is_active' => true]);
        $employee = Employee::factory()->create(['is_active' => true]);

        $this->actingAs($user)->get(route('suppliers.show', $supplier))
            ->assertOk()->assertDontSee(route('suppliers.reactivate', $supplier), false);
        $this->actingAs($user)->get(route('employees.show', $employee))
            ->assertOk()->assertDontSee(route('employees.reactivate', $employee), false);
    }

    #[TestWith([Employee::class, 'employees'])]
    #[TestWith([Supplier::class, 'suppliers'])]
    public function test_inactive_rows_offer_remove_instead_of_edit(string $model, string $resource): void
    {
        $inactive = $model::factory()->create(['is_active' => false]);
        $index = route($resource.'.index', ['status' => 'inactive']);

        $this->actingAs(User::factory()->admin()->create())->get($index)
            ->assertSee(route($resource.'.remove', $inactive), false)
            ->assertDontSee(route($resource.'.edit', $inactive), false);

        $this->post(route($resource.'.remove', $inactive), ['_method' => 'DELETE'])
            ->assertRedirect($index)->assertSessionHas('success');

        $this->get($index)
            ->assertDontSee(route($resource.'.show', $inactive), false)
            ->assertViewHas('counts', ['active' => 0, 'inactive' => 0]);
        $this->assertNotNull($inactive->fresh()->removed_at);
        $this->patch(route($resource.'.reactivate', $inactive))->assertNotFound();
        $this->get(route($resource.'.edit', $inactive))->assertNotFound();
    }

    #[TestWith([Employee::class, 'employees'])]
    #[TestWith([Supplier::class, 'suppliers'])]
    public function test_remove_rejects_active_records_and_guests(string $model, string $resource): void
    {
        $active = $model::factory()->create(['is_active' => true]);

        $this->delete(route($resource.'.remove', $active))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->admin()->create())->delete(route($resource.'.remove', $active))
            ->assertSessionHas('error');
        $this->get(route($resource.'.index'))
            ->assertSee(route($resource.'.edit', $active), false)
            ->assertDontSee(route($resource.'.remove', $active), false);
        $this->assertDatabaseHas($resource, ['id' => $active->id, 'is_active' => true, 'removed_at' => null]);
    }

    public function test_removing_an_employee_preserves_job_names_and_payroll_commission(): void
    {
        $this->freezeTime();
        $employee = Employee::factory()->commission()->create(['is_active' => false, 'name' => 'Former Mechanic']);
        $job = SaleItem::factory()->create(['employee_id' => $employee->id, 'commission' => 75]);

        $this->actingAs(User::factory()->admin()->create())->delete(route('employees.remove', $employee))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('sale_items', ['id' => $job->id, 'employee_id' => $employee->id, 'commission' => 75]);
        $this->assertSame('Former Mechanic', $job->fresh()->employee->name);
        $row = app(PayrollService::class)->forPeriod(now()->startOfMonth(), now()->endOfMonth())
            ->firstWhere('employee.id', $employee->id);
        $this->assertSame(75.0, $row['commission']);
    }

    public function test_removing_a_supplier_keeps_product_links(): void
    {
        $supplier = Supplier::factory()->create(['is_active' => false, 'name' => 'Original Supplier']);
        $product = Product::factory()->create(['supplier_id' => $supplier->id]);

        $this->actingAs(User::factory()->admin()->create())->delete(route('suppliers.remove', $supplier))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('products', ['id' => $product->id, 'supplier_id' => $supplier->id]);
        $this->assertSame('Original Supplier', $product->fresh()->supplier->name);
    }
}

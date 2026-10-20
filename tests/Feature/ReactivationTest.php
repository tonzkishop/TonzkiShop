<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReactivationTest extends TestCase
{
    use RefreshDatabase;

    public function test_inactive_suppliers_are_listed_under_the_inactive_tab(): void
    {
        $active = Supplier::factory()->create(['is_active' => true]);
        $inactive = Supplier::factory()->create(['is_active' => false]);

        $this->actingAs(User::factory()->create())->get(route('suppliers.index', ['status' => 'inactive']))
            ->assertOk()
            ->assertSee(route('suppliers.show', $inactive), false)
            ->assertDontSee(route('suppliers.show', $active), false)
            ->assertSee(route('suppliers.reactivate', $inactive), false);
    }

    public function test_inactive_supplier_page_opens_and_can_be_reactivated(): void
    {
        $user = User::factory()->create();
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

        $this->actingAs(User::factory()->create())->get(route('employees.index', ['status' => 'inactive']))
            ->assertOk()
            ->assertSee(route('employees.show', $inactive), false)
            ->assertDontSee(route('employees.show', $active), false)
            ->assertSee(route('employees.reactivate', $inactive), false);
    }

    public function test_inactive_employee_can_be_reactivated(): void
    {
        $user = User::factory()->create();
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
        $user = User::factory()->create();
        $supplier = Supplier::factory()->create(['is_active' => true]);
        $employee = Employee::factory()->create(['is_active' => true]);

        $this->actingAs($user)->get(route('suppliers.show', $supplier))
            ->assertOk()->assertDontSee(route('suppliers.reactivate', $supplier), false);
        $this->actingAs($user)->get(route('employees.show', $employee))
            ->assertOk()->assertDontSee(route('employees.reactivate', $employee), false);
    }
}

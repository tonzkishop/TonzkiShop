<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Service;
use App\Models\User;
use App\Services\PayrollService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class EmployeeTest extends TestCase
{
    use RefreshDatabase;

    private function job(Employee $employee, float $commission, string $date, string $status = 'completed'): void
    {
        $sale = Sale::factory()->create(['status' => $status, 'created_by' => User::factory(), 'created_at' => $date]);
        $service = Service::factory()->create();
        SaleItem::factory()->for($sale)->create([
            'product_id' => null, 'service_id' => $service->id, 'employee_id' => $employee->id,
            'description' => $service->name, 'unit_price' => 50, 'subtotal' => 50, 'commission' => $commission,
        ]);
    }

    public function test_fixed_employee_requires_salary_and_frequency(): void
    {
        $user = User::factory()->admin()->create();

        $this->actingAs($user)->post(route('employees.store'), [
            'name' => 'Liza Santos', 'pay_type' => 'fixed', 'status' => 'active',
        ])->assertSessionHasErrors(['salary', 'pay_frequency']);

        $this->actingAs($user)->post(route('employees.store'), [
            'name' => 'Liza Santos', 'position' => 'Cashier', 'pay_type' => 'fixed',
            'salary' => 1200, 'pay_frequency' => 'monthly', 'status' => 'active',
        ])->assertRedirect();

        $employee = Employee::firstOrFail();
        $this->assertSame('fixed', $employee->pay_type);
        $this->assertEqualsWithDelta(1200.0, (float) $employee->salary, 0.001);
        $this->assertTrue($employee->is_active);
    }

    public function test_commission_employee_does_not_keep_a_salary(): void
    {
        $user = User::factory()->admin()->create();

        $this->actingAs($user)->post(route('employees.store'), [
            'name' => 'Mark Reyes', 'pay_type' => 'commission',
            'salary' => 999, 'pay_frequency' => 'monthly', 'status' => 'active',
        ])->assertRedirect();

        $employee = Employee::firstOrFail();
        $this->assertTrue($employee->isCommission());
        $this->assertNull($employee->salary);
        $this->assertNull($employee->pay_frequency);
    }

    public function test_deactivating_hides_from_team_but_keeps_jobs(): void
    {
        $user = User::factory()->admin()->create();
        $employee = Employee::factory()->commission()->create(['name' => 'Jun Cruz']);
        $this->job($employee, 5, now()->toDateTimeString());

        $this->actingAs($user)->delete(route('employees.destroy', $employee))->assertRedirect(route('employees.index'));

        $this->assertFalse($employee->fresh()->is_active);
        $this->assertSame(1, $employee->jobs()->count());
        // The confirmation message names them, so check the list row's link instead
        $this->actingAs($user)->get(route('employees.index'))->assertOk()->assertDontSee(route('employees.show', $employee), false);
    }

    public function test_commission_pay_is_the_sum_of_completed_jobs_in_range(): void
    {
        $mark = Employee::factory()->commission()->create(['hired_at' => '2026-09-01']);
        $this->job($mark, 5, '2026-10-03 10:00:00');
        $this->job($mark, 15, '2026-10-20 10:00:00');
        $this->job($mark, 100, '2026-10-21 10:00:00', 'cancelled'); // not paid
        $this->job($mark, 50, '2026-09-30 10:00:00');               // outside range

        $row = app(PayrollService::class)
            ->forPeriod(Carbon::parse('2026-10-01'), Carbon::parse('2026-10-31'))
            ->firstWhere('employee.id', $mark->id);

        $this->assertSame(2, $row['jobs']);
        $this->assertEqualsWithDelta(20.0, $row['commission'], 0.001);
        $this->assertEqualsWithDelta(20.0, $row['total'], 0.001);
    }

    public function test_fixed_salary_is_prorated_to_the_period(): void
    {
        $payroll = app(PayrollService::class);
        $employed = Employee::factory()->state(['hired_at' => '2026-09-01']);
        $monthly = $employed->create(['salary' => 3100, 'pay_frequency' => 'monthly']);
        $daily = $employed->create(['salary' => 25, 'pay_frequency' => 'daily']);
        $weekly = $employed->create(['salary' => 700, 'pay_frequency' => 'weekly']);

        $oct = [Carbon::parse('2026-10-01'), Carbon::parse('2026-10-31')];
        $this->assertEqualsWithDelta(3100.0, $payroll->proratedSalary($monthly, ...$oct), 0.01, 'a whole month is exact');
        $this->assertEqualsWithDelta(775.0, $payroll->proratedSalary($daily, ...$oct), 0.01, '25/day × 31 days');
        $this->assertEqualsWithDelta(3100.0, $payroll->proratedSalary($weekly, ...$oct), 0.01, '700/week × 31/7 weeks');

        // 15 of October's 31 days, and two whole months
        $this->assertEqualsWithDelta(1500.0, $payroll->proratedSalary($monthly, Carbon::parse('2026-10-01'), Carbon::parse('2026-10-15')), 0.01);
        $this->assertEqualsWithDelta(6200.0, $payroll->proratedSalary($monthly, Carbon::parse('2026-09-01'), Carbon::parse('2026-10-31')), 0.01);
    }

    public function test_payroll_page_shows_each_employee_total(): void
    {
        $user = User::factory()->admin()->create();
        $mark = Employee::factory()->commission()->create(['name' => 'Mark Reyes', 'hired_at' => '2026-09-01']);
        Employee::factory()->create(['name' => 'Liza Santos', 'salary' => 3100, 'pay_frequency' => 'monthly', 'hired_at' => '2026-09-01']);
        $this->job($mark, 42, '2026-10-05 10:00:00');

        $response = $this->actingAs($user)->get(route('employees.payroll', ['from' => '2026-10-01', 'to' => '2026-10-31']))
            ->assertOk()
            ->assertSee('Mark Reyes')
            ->assertSee('Liza Santos');

        $this->assertEqualsWithDelta(3142.0, $response->viewData('totals')['total'], 0.01);
    }

    public function test_a_fixed_salary_absence_deducts_one_days_pay_and_can_be_cleared(): void
    {
        $this->travelTo(Carbon::parse('2026-11-01 10:00:00'));
        $employee = Employee::factory()->create([
            'salary' => 3100, 'pay_frequency' => 'monthly', 'hired_at' => '2026-09-01',
        ]);
        $this->actingAs(User::factory()->admin()->create());
        $data = ['absent_on' => '2026-10-31'];
        $period = ['from' => '2026-10-01', 'to' => '2026-10-31'];

        $this->post(route('employees.absences.store', $employee), $data)->assertSessionHasNoErrors();
        $this->post(route('employees.absences.store', $employee), $data)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('employee_absences', 1);
        $this->get(route('employees.show', ['employee' => $employee, ...$period]))
            ->assertSee('Oct 31, 2026 · Absent')
            ->assertSee('Days absent')
            ->assertSee('Salary for this month')
            ->assertDontSee('Jobs done')
            ->assertDontSee('Labor billed')
            ->assertViewHas('salaryThisMonth', 3100.0);
        $this->get(route('employees.payroll', $period))->assertViewHas('rows', fn ($rows) => $rows->first()['total'] === 3000.0);
        $this->get(route('employees.payroll', ['from' => '2026-11-01', 'to' => '2026-11-30']))
            ->assertViewHas('rows', fn ($rows) => $rows->first()['total'] === 3100.0);

        $this->delete(route('employees.absences.destroy', $employee), $data)->assertSessionHas('success');
        $this->assertDatabaseCount('employee_absences', 0);
        $this->get(route('employees.payroll', $period))->assertViewHas('rows', fn ($rows) => $rows->first()['total'] === 3100.0);
    }

    public function test_attendance_changes_require_an_admin_and_a_fixed_salary_employee(): void
    {
        $fixed = Employee::factory()->create();
        $commission = Employee::factory()->commission()->create();
        $data = ['absent_on' => now('Asia/Manila')->toDateString()];

        $this->actingAs(User::factory()->create(['role' => 'staff']))
            ->post(route('employees.absences.store', $fixed), $data)->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('employees.absences.store', $commission), $data)->assertNotFound();
        $this->post(route('employees.absences.store', $fixed), ['absent_on' => now('Asia/Manila')->addDay()->toDateString()])
            ->assertSessionHasErrors('absent_on');
        $this->assertDatabaseCount('employee_absences', 0);
    }

    public function test_monthly_payroll_starts_on_the_hire_date(): void
    {
        Employee::factory()->create(['salary' => 500, 'pay_frequency' => 'daily', 'hired_at' => '2026-11-20']);

        $this->actingAs(User::factory()->admin()->create())->get(route('employees.payroll', [
            'from' => '2026-11-01', 'to' => '2026-11-30',
        ]))->assertOk()->assertSee('₱5,500.00')->assertViewHas('totals', fn ($totals) => $totals['total'] === 5500.0);
    }

    public function test_historical_pay_survives_deactivation_reactivation_and_removal(): void
    {
        $this->travelTo(Carbon::parse('2026-11-23 16:30:00', 'UTC')); // November 24 in the shop.
        $employee = Employee::factory()->create(['salary' => 500, 'pay_frequency' => 'daily', 'hired_at' => '2026-11-20']);
        $this->actingAs(User::factory()->admin()->create());

        $this->delete(route('employees.destroy', $employee))->assertSessionHas('success');
        $range = ['from' => '2026-11-01', 'to' => '2026-11-30'];
        $this->get(route('employees.payroll', $range))->assertSee($employee->name)
            ->assertViewHas('totals', fn ($totals) => $totals['total'] === 2500.0);

        $this->travelTo(Carbon::parse('2026-11-27 11:00:00', 'Asia/Manila'));
        $this->patch(route('employees.reactivate', $employee))->assertSessionHas('success');
        $this->post(route('employees.absences.store', $employee), ['absent_on' => '2026-11-26'])
            ->assertSessionHasErrors('absent_on');
        $this->get(route('employees.payroll', $range))->assertViewHas('totals', fn ($totals) => $totals['total'] === 4500.0);

        $this->travelTo(Carbon::parse('2026-11-30 11:00:00', 'Asia/Manila'));
        $this->delete(route('employees.destroy', $employee))->assertSessionHas('success');
        $this->delete(route('employees.remove', $employee))->assertSessionHas('success');
        $this->get(route('employees.payroll', $range))->assertSee($employee->name)
            ->assertViewHas('totals', fn ($totals) => $totals['total'] === 4500.0);
    }

    public function test_rate_changes_keep_old_pay_and_absences_at_the_rate_on_each_date(): void
    {
        $this->travelTo(Carbon::parse('2026-11-23 12:00:00', 'Asia/Manila'));
        $employee = Employee::factory()->create(['salary' => 500, 'pay_frequency' => 'daily', 'hired_at' => '2026-11-20']);
        $this->actingAs(User::factory()->admin()->create());
        $this->post(route('employees.absences.store', $employee), ['absent_on' => '2026-11-21'])->assertSessionHasNoErrors();

        foreach ([550, 600] as $salary) {
            $this->put(route('employees.update', $employee), [
                'name' => $employee->name, 'status' => 'active', 'hired_at' => '2026-11-20',
                'pay_type' => 'fixed', 'pay_frequency' => 'daily', 'salary' => $salary,
            ])->assertSessionHasNoErrors();
        }
        $this->delete(route('employees.destroy', $employee))->assertSessionHas('success');
        $this->patch(route('employees.reactivate', $employee))->assertSessionHas('success');

        $report = $this->get(route('employees.payroll', ['from' => '2026-11-01', 'to' => '2026-11-30']))->assertOk();
        $row = $report->viewData('rows')->sole();
        $this->assertEqualsWithDelta(500.0, $row['absence_deduction'], 0.001);
        $this->assertEqualsWithDelta(5800.0, $row['total'], 0.001);
    }

    public function test_switching_to_commission_preserves_earned_fixed_pay(): void
    {
        $this->travelTo(Carbon::parse('2026-11-25 10:00:00', 'Asia/Manila'));
        $employee = Employee::factory()->create(['salary' => 500, 'pay_frequency' => 'daily', 'hired_at' => '2026-11-20']);
        $this->job($employee, 30, '2026-11-23 08:00:00');
        $this->actingAs(User::factory()->admin()->create())->put(route('employees.update', $employee), [
            'name' => $employee->name, 'pay_type' => 'commission', 'status' => 'active', 'hired_at' => '2026-11-20',
        ])->assertSessionHasNoErrors();
        $this->job($employee, 100, '2026-11-24 16:30:00'); // November 25 in the shop.

        $report = $this->get(route('employees.payroll', ['from' => '2026-11-01', 'to' => '2026-11-30']))->assertOk();
        $row = $report->viewData('rows')->sole();
        $this->assertEqualsWithDelta(2500.0, $row['fixed'], 0.001);
        $this->assertEqualsWithDelta(2600.0, $row['total'], 0.001);
    }

    public function test_weekly_pay_rounds_after_combining_absences(): void
    {
        $this->travelTo(Carbon::parse('2026-11-27 11:00:00', 'Asia/Manila'));
        $employee = Employee::factory()->create(['salary' => 100, 'pay_frequency' => 'weekly', 'hired_at' => '2026-11-20']);
        $this->actingAs(User::factory()->admin()->create());
        foreach (['2026-11-21', '2026-11-22'] as $absentOn) {
            $this->post(route('employees.absences.store', $employee), ['absent_on' => $absentOn])->assertSessionHasNoErrors();
        }

        $report = $this->get(route('employees.payroll', ['from' => '2026-11-20', 'to' => '2026-11-26']))->assertOk();
        $row = $report->viewData('rows')->sole();
        $this->assertSame(28.57, $row['absence_deduction']);
        $this->assertSame(71.43, $row['total']);
    }

    public function test_switching_to_fixed_pay_preserves_commission_earned_earlier_that_shop_day(): void
    {
        $this->travelTo(Carbon::parse('2026-11-25 07:30:00', 'Asia/Manila'));
        $employee = Employee::factory()->commission()->create(['hired_at' => '2026-11-20']);
        $service = Service::factory()->create();
        $this->actingAs(User::factory()->admin()->create())->post(route('sales.store'), [
            'customer_name' => 'Juan Dela Cruz', 'customer_phone' => '0917 123 4567',
            'services' => [['service_id' => $service->id, 'employee_id' => $employee->id, 'price' => 200, 'commission' => 75]],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('sale_items', ['employee_id' => $employee->id, 'commission' => 75]);

        $this->travelTo(Carbon::parse('2026-11-25 15:00:00', 'Asia/Manila'));
        $this->put(route('employees.update', $employee), [
            'name' => $employee->name, 'status' => 'active', 'hired_at' => '2026-11-20',
            'pay_type' => 'fixed', 'pay_frequency' => 'daily', 'salary' => 500,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $report = $this->get(route('employees.payroll', ['from' => '2026-11-25', 'to' => '2026-11-25']))->assertOk();
        $row = $report->viewData('rows')->sole();
        $this->assertSame(500.0, $row['fixed']);
        $this->assertSame(75.0, $row['commission']);
        $this->assertSame(575.0, $row['total']);
    }

    public function test_payroll_history_upgrade_keeps_active_pay_and_flags_unknown_inactive_history(): void
    {
        $this->travelTo(Carbon::parse('2026-11-30 12:00:00', 'Asia/Manila'));
        $migration = require database_path('migrations/2026_11_23_072618_create_employee_payroll_periods_table.php');
        $migration->down();
        $factory = Employee::factory()->state(['salary' => 500, 'pay_frequency' => 'daily', 'hired_at' => '2026-11-20']);
        $active = Employee::withoutEvents(fn () => $factory->create());
        $inactive = Employee::withoutEvents(fn () => $factory->create(['is_active' => false]));
        $incomplete = Employee::withoutEvents(fn () => $factory->create(['salary' => null, 'pay_frequency' => null]));
        $migration->up();

        $report = $this->actingAs(User::factory()->admin()->create())->get(route('employees.payroll', [
            'from' => '2026-11-01', 'to' => '2026-11-30',
        ]))->assertOk()->assertSee('Known total pay')->assertSee('Incomplete history')->assertSee('Unavailable');
        $rows = $report->viewData('rows');
        $this->assertEqualsWithDelta(5500.0, $rows->firstWhere('employee.id', $active->id)['total'], 0.001);
        $this->assertTrue($rows->firstWhere('employee.id', $inactive->id)['history_unknown']);
        $this->assertTrue($rows->firstWhere('employee.id', $incomplete->id)['history_unknown']);
        $this->assertEqualsWithDelta(5500.0, $report->viewData('totals')['total'], 0.001);
    }
}

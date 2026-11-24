<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_users_can_access_reports_sales_tab(): void
    {
        $user = User::factory()->admin()->create();

        $response = $this->actingAs($user)->get(route('reports.index', ['tab' => 'sales']));

        $response->assertStatus(200);
        $response->assertViewHas(['tab', 'report']);
    }

    public function test_authenticated_users_can_access_reports_inventory_tab(): void
    {
        $user = User::factory()->admin()->create();

        $response = $this->actingAs($user)->get(route('reports.index', ['tab' => 'inventory']));

        $response->assertStatus(200);
        $response->assertViewHas(['tab', 'report']);
    }

    public function test_authenticated_users_can_access_reports_labor_tab(): void
    {
        $user = User::factory()->admin()->create();

        $response = $this->actingAs($user)->get(route('reports.index', ['tab' => 'labor']));

        $response->assertStatus(200);
        $response->assertViewHas(['tab', 'report']);
    }

    public function test_labor_and_sales_reports_include_the_same_jobs_on_a_philippine_date(): void
    {
        $service = Service::factory()->create();
        foreach (['2026-11-22 17:00:00' => 150, '2026-11-23 17:00:00' => 250] as $time => $price) {
            $sale = Sale::factory()->create(['created_at' => $time]);
            SaleItem::factory()->for($sale)->create([
                'service_id' => $service->id, 'product_id' => null, 'quantity' => 1,
                'unit_price' => $price, 'subtotal' => $price,
            ]);
        }

        $this->actingAs(User::factory()->admin()->create());
        foreach (['labor', 'sales'] as $tab) {
            $report = $this->get(route('reports.index', [
                'tab' => $tab, 'start_date' => '2026-11-23', 'end_date' => '2026-11-23',
            ]))->assertOk()->viewData('report');
            $this->assertSame(150.0, $report['labor_revenue']);
        }
    }

    /*
     * The tests above only ever ran against an empty database, which hid a crash:
     * ReportService queried columns that don't exist as soon as a sale existed.
     */

    public function test_sales_report_counts_completed_sales_and_real_profit(): void
    {
        $user = User::factory()->admin()->create();
        $product = Product::factory()->create();

        $sale = Sale::factory()->create(['subtotal' => 200, 'tax_amount' => 16, 'total' => 216, 'created_by' => $user->id]);
        SaleItem::factory()->for($sale)->for($product)->create(['quantity' => 2, 'unit_price' => 100, 'unit_cost' => 60]);

        // Cancelled orders must not count toward revenue
        Sale::factory()->cancelled()->create(['total' => 999, 'created_by' => $user->id]);

        $report = $this->actingAs($user)->get(route('reports.index', ['tab' => 'sales']))
            ->assertOk()
            ->viewData('report');

        $this->assertEqualsWithDelta(216.0, $report['net_revenue'], 0.001);
        $this->assertSame(1, $report['total_orders']);
        // 2 × (100 − 60), from the cost recorded on the sale — not a percentage guess
        $this->assertEqualsWithDelta(80.0, $report['gross_profit'], 0.001);
        $this->assertSame($product->name, $report['top_products'][0]['name']);
    }

    public function test_sales_report_respects_the_date_range(): void
    {
        $user = User::factory()->admin()->create();
        Sale::factory()->create(['total' => 50, 'created_by' => $user->id, 'created_at' => now()->subDays(40)]);
        Sale::factory()->create(['total' => 70, 'created_by' => $user->id, 'created_at' => now()->subDay()]);

        $report = $this->actingAs($user)->get(route('reports.index', [
            'tab' => 'sales',
            'start_date' => now()->subDays(7)->toDateString(),
        ]))->assertOk()->viewData('report');

        $this->assertEqualsWithDelta(70.0, $report['net_revenue'], 0.001);
    }

    public function test_inventory_report_uses_real_stock_columns(): void
    {
        $user = User::factory()->admin()->create();
        Product::factory()->create(['quantity' => 10, 'minimum_stock' => 5, 'cost' => 6, 'price' => 10]);
        Product::factory()->lowStock()->create(['cost' => 5, 'price' => 8]);
        Product::factory()->outOfStock()->create();

        $report = $this->actingAs($user)->get(route('reports.index', ['tab' => 'inventory']))
            ->assertOk()
            ->viewData('report');

        $this->assertSame(3, $report['total_products']);
        $this->assertSame(12, $report['total_quantity']);
        $this->assertEqualsWithDelta(10 * 6 + 2 * 5, $report['inventory_value'], 0.001);
        $this->assertSame(1, $report['low_stock_count']);
        $this->assertSame(1, $report['out_of_stock_count']);
        $this->assertCount(2, $report['reorder']);
    }

    public function test_labor_report_totals_services_and_commission_per_employee(): void
    {
        $user = User::factory()->admin()->create();
        $mark = Employee::factory()->commission()->create(['name' => 'Mark Reyes']);
        $jun = Employee::factory()->commission()->create(['name' => 'Jun Cruz']);
        $oil = Service::factory()->create(['name' => 'Oil change']);
        $tune = Service::factory()->create(['name' => 'Tune-up']);

        $sale = Sale::factory()->create(['created_by' => $user->id]);
        SaleItem::factory()->for($sale)->create(['product_id' => null, 'service_id' => $oil->id, 'employee_id' => $mark->id, 'description' => 'Oil change', 'unit_price' => 15, 'subtotal' => 15, 'commission' => 5]);
        SaleItem::factory()->for($sale)->create(['product_id' => null, 'service_id' => $tune->id, 'employee_id' => $mark->id, 'description' => 'Tune-up', 'unit_price' => 45, 'subtotal' => 45, 'commission' => 15]);
        SaleItem::factory()->for($sale)->create(['product_id' => null, 'service_id' => $oil->id, 'employee_id' => $jun->id, 'description' => 'Oil change', 'unit_price' => 15, 'subtotal' => 15, 'commission' => 5]);

        // Labor on a cancelled sale doesn't count
        $cancelled = Sale::factory()->cancelled()->create(['created_by' => $user->id]);
        SaleItem::factory()->for($cancelled)->create(['product_id' => null, 'service_id' => $oil->id, 'employee_id' => $jun->id, 'description' => 'Oil change', 'unit_price' => 999, 'subtotal' => 999, 'commission' => 999]);

        $report = $this->actingAs($user)->get(route('reports.index', ['tab' => 'labor']))
            ->assertOk()
            ->assertSee('Mark Reyes')
            ->viewData('report');

        $this->assertEqualsWithDelta(75.0, $report['labor_revenue'], 0.001);
        $this->assertSame(3, $report['jobs']);
        $this->assertEqualsWithDelta(25.0, $report['commission'], 0.001);
        $this->assertSame('Tune-up', $report['top_services'][0]['name']);
        $this->assertSame('Mark Reyes', $report['by_employee'][0]['name']);
        $this->assertEqualsWithDelta(20.0, $report['by_employee'][0]['commission'], 0.001);
    }
}

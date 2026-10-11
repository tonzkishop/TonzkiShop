<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_users_can_access_reports_sales_tab(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('reports.index', ['tab' => 'sales']));

        $response->assertStatus(200);
        $response->assertViewHas(['tab', 'report']);
    }

    public function test_authenticated_users_can_access_reports_inventory_tab(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('reports.index', ['tab' => 'inventory']));

        $response->assertStatus(200);
        $response->assertViewHas(['tab', 'report']);
    }

    public function test_authenticated_users_can_access_reports_customers_tab(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('reports.index', ['tab' => 'customers']));

        $response->assertStatus(200);
        $response->assertViewHas(['tab', 'report']);
    }

    /*
     * The tests above only ever ran against an empty database, which hid a crash:
     * ReportService queried columns that don't exist as soon as a sale existed.
     */

    public function test_sales_report_counts_completed_sales_and_real_profit(): void
    {
        $user = User::factory()->create();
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
        $user = User::factory()->create();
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
        $user = User::factory()->create();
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

    public function test_customer_report_ranks_by_completed_spend(): void
    {
        $user = User::factory()->create();
        $big = Customer::factory()->create(['name' => 'Big Spender']);
        $small = Customer::factory()->create(['name' => 'Small Spender']);

        Sale::factory()->for($big)->create(['total' => 500, 'created_by' => $user->id]);
        Sale::factory()->for($small)->create(['total' => 100, 'created_by' => $user->id]);
        Sale::factory()->for($small)->cancelled()->create(['total' => 9000, 'created_by' => $user->id]);

        $top = $this->actingAs($user)->get(route('reports.index', ['tab' => 'customers']))
            ->assertOk()
            ->assertSee('Big Spender')
            ->viewData('report')['top_customers'];

        $this->assertSame('Big Spender', $top[0]['name']);
        $this->assertEqualsWithDelta(100.0, $top[1]['total_spent'], 0.001);
    }
}

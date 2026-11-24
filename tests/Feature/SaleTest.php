<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Service;
use App\Models\StoreSetting;
use App\Models\User;
use App\Services\ReportService;
use App\Services\SaleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Js;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class SaleTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['abc'])]
    #[TestWith(['0917abc4567'])]
    #[TestWith(['+63+9171234567'])]
    #[TestWith(['---'])]
    public function test_sales_reject_invalid_phone_characters(string $phone): void
    {
        $product = Product::factory()->create(['quantity' => 3]);

        $this->actingAs(User::factory()->create())->post(route('sales.store'), [
            'customer_phone' => $phone,
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertSessionHasErrors([
            'customer_phone' => 'Enter a phone number using digits, spaces or hyphens, with an optional + at the start.',
        ]);

        $this->assertDatabaseCount('sales', 0);
        $this->assertSame(3, $product->fresh()->quantity);
    }

    #[TestWith(['09171234567'])]
    #[TestWith(['0917 123 4567'])]
    #[TestWith(['+63 917-123-4567'])]
    public function test_sales_accept_formatted_phone_numbers(string $phone): void
    {
        $product = Product::factory()->create(['quantity' => 3]);

        $this->actingAs(User::factory()->create())->post(route('sales.store'), [
            'customer_phone' => $phone,
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseHas('sales', ['customer_phone' => $phone]);
    }

    #[TestWith(['staff', []])]
    #[TestWith(['admin', []])]
    #[TestWith(['staff', ['customer_name' => '', 'customer_phone' => '   ']])]
    #[TestWith(['admin', ['customer_name' => null, 'customer_phone' => null]])]
    public function test_sales_allow_missing_customer_name_and_phone(string $role, array $customer): void
    {
        $product = Product::factory()->create(['quantity' => 3]);

        $this->actingAs(User::factory()->create(['role' => $role]))->post(route('sales.store'), array_merge([
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ], $customer))->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseHas('sales', ['customer_name' => null, 'customer_phone' => null]);
        $this->assertDatabaseCount('sale_items', 1);
        $this->assertSame(2, $product->fresh()->quantity);
    }

    #[TestWith(['staff'])]
    #[TestWith(['admin'])]
    public function test_sales_accept_optional_customer_details(string $role): void
    {
        $product = Product::factory()->create(['quantity' => 3]);
        $this->actingAs(User::factory()->create(['role' => $role]));

        $this->get(route('sales.create'))->assertOk()
            ->assertSee('id="customer_name"', false)->assertSee('id="customer_phone"', false)
            ->assertSee('Optional — leave blank for a walk-in.');
        $this->post(route('sales.store'), [
            'customer_name' => 'Juan Dela Cruz',
            'customer_phone' => '0917 123 4567',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseHas('sales', ['customer_name' => 'Juan Dela Cruz', 'customer_phone' => '0917 123 4567']);
        $this->assertSame(2, $product->fresh()->quantity);
    }

    public function test_deleting_a_sale_reverses_its_stock_and_financial_effects_once(): void
    {
        $user = User::factory()->admin()->create();
        $product = Product::factory()->create(['quantity' => 10, 'price' => 100]);
        $service = app(SaleService::class);
        $sale = $service->createSale(['items' => [['product_id' => $product->id, 'quantity' => 2]]], $user->id);
        $other = $service->createSale(['items' => [['product_id' => $product->id, 'quantity' => 1]]], $user->id);
        $this->actingAs($user);
        $this->get(route('sales.index'))->assertSee('aria-label="Delete '.$sale->order_number.'"', false);

        $this->delete(route('sales.destroy', $sale))->assertRedirect(route('sales.index'))->assertSessionHas('success');

        $this->assertSoftDeleted($sale);
        $this->assertDatabaseHas('sale_items', ['sale_id' => $sale->id]);
        $this->assertDatabaseHas('inventory_movements', ['reference_type' => Sale::class, 'reference_id' => $sale->id]);
        $this->assertSame(9, $product->fresh()->quantity);
        $this->assertDatabaseHas('sales', ['id' => $other->id]);
        $this->assertEqualsWithDelta((float) $other->total, app(ReportService::class)->salesReport()['net_revenue'], 0.001);
        $this->delete(route('sales.destroy', $sale))->assertNotFound();
        $this->assertSame(9, $product->fresh()->quantity);
    }

    public function test_deleting_an_exchange_reverses_both_recorded_stock_changes(): void
    {
        $user = User::factory()->admin()->create();
        $returned = Product::factory()->create(['quantity' => 3]);
        $replacement = Product::factory()->create(['quantity' => 8]);
        $item = SaleItem::factory()->for($returned)->create(['quantity' => 2]);
        $exchange = app(SaleService::class)->createReturn([
            'sale_item_id' => $item->id,
            'type' => 'exchange', 'product_id' => $returned->id, 'exchange_product_id' => $replacement->id,
            'quantity' => 2, 'reason' => 'change_of_mind', 'purchase_date' => now()->toDateString(),
        ], $user->id);

        $this->actingAs($user)->delete(route('sales.destroy', $exchange))->assertSessionHas('success');

        $this->assertSame(3, $returned->fresh()->quantity);
        $this->assertSame(8, $replacement->fresh()->quantity);
        $this->assertSoftDeleted($exchange);
    }

    public function test_deleting_a_defective_return_does_not_change_stock(): void
    {
        $user = User::factory()->admin()->create();
        $product = Product::factory()->create(['quantity' => 4]);
        $item = SaleItem::factory()->for($product)->create(['quantity' => 2]);
        $return = app(SaleService::class)->createReturn([
            'sale_item_id' => $item->id,
            'type' => 'return', 'product_id' => $product->id, 'quantity' => 2,
            'reason' => 'defect', 'purchase_date' => now()->toDateString(),
        ], $user->id);

        $this->actingAs($user)->delete(route('sales.destroy', $return))->assertSessionHas('success');

        $this->assertSame(4, $product->fresh()->quantity);
        $this->assertSame(0, InventoryMovement::count());
        $this->assertSoftDeleted($return);
        $this->assertEqualsWithDelta((float) $item->sale->total, app(ReportService::class)->salesReport()['net_revenue'], 0.001);
    }

    public function test_deletion_is_blocked_if_reversing_a_return_would_make_stock_negative(): void
    {
        $user = User::factory()->admin()->create();
        $product = Product::factory()->create(['name' => 'Brake pad', 'quantity' => 0]);
        $service = app(SaleService::class);
        $item = SaleItem::factory()->for($product)->create(['quantity' => 2]);
        $return = $service->createReturn([
            'sale_item_id' => $item->id,
            'type' => 'return', 'product_id' => $product->id, 'quantity' => 2,
            'reason' => 'change_of_mind', 'purchase_date' => now()->toDateString(),
        ], $user->id);
        $service->createSale(['items' => [['product_id' => $product->id, 'quantity' => 2]]], $user->id);
        $before = app(ReportService::class)->salesReport()['net_revenue'];

        $this->actingAs($user)->delete(route('sales.destroy', $return))
            ->assertSessionHas('error', 'Cannot delete this transaction: reversing it would make stock negative for Brake pad.');

        $this->assertDatabaseHas('sales', ['id' => $return->id]);
        $this->assertDatabaseHas('sale_items', ['sale_id' => $return->id]);
        $this->assertDatabaseHas('inventory_movements', ['reference_type' => Sale::class, 'reference_id' => $return->id]);
        $this->assertSame(0, $product->fresh()->quantity);
        $this->assertEqualsWithDelta($before, app(ReportService::class)->salesReport()['net_revenue'], 0.001);
    }

    public function test_deleting_service_only_sales_excludes_the_commission_from_reports(): void
    {
        $sale = Sale::factory()->create();
        $item = SaleItem::factory()->for($sale)->create(['product_id' => null, 'service_id' => Service::factory(), 'commission' => 50]);

        $this->actingAs(User::factory()->admin()->create())->delete(route('sales.destroy', $sale))->assertSessionHas('success');

        $this->assertDatabaseHas('sale_items', ['id' => $item->id]);
        $this->assertSoftDeleted($sale);
        $this->assertSame(0.0, app(ReportService::class)->laborReport()['commission']);
    }

    public function test_guests_cannot_delete_sales(): void
    {
        $sale = Sale::factory()->create();

        $this->delete(route('sales.destroy', $sale))->assertRedirect(route('login'));

        $this->assertDatabaseHas('sales', ['id' => $sale->id]);
    }

    public function test_fixed_salary_employees_are_not_available_in_the_labor_picker(): void
    {
        $fixed = Employee::factory()->create(['name' => 'Fixed Salary Employee']);
        $mechanic = Employee::factory()->commission()->create(['name' => 'Commission Mechanic']);
        $this->actingAs(User::factory()->admin()->create());

        $this->get(route('sales.create'))->assertSee($mechanic->name)->assertDontSee($fixed->name);
        $this->post(route('sales.store'), [
            'services' => [['description' => 'Labor', 'employee_id' => $fixed->id, 'price' => 100, 'commission' => 0]],
        ])->assertSessionHasErrors('services.0.employee_id');
        $this->assertDatabaseCount('sales', 0);
    }

    public function test_new_sale_page_ships_its_cart_script(): void
    {
        $user = User::factory()->admin()->create();

        // The cart logic is pushed to the 'scripts' stack. The layout once had no
        // @stack('scripts'), so the script was dropped and the page couldn't sell anything.
        $this->actingAs($user)->get(route('sales.create'))
            ->assertOk()
            ->assertSee("Alpine.data('saleCart'", false)
            ->assertSee('x-data="saleCart()"', false);
    }

    public function test_part_search_results_are_not_clipped_by_their_card(): void
    {
        $user = User::factory()->admin()->create();

        $html = $this->actingAs($user)->get(route('sales.create'))->assertOk()->getContent();

        // The results dropdown lives in the first card; an overflow-hidden card cut it off
        // so no products were visible. That card must not clip.
        // Card element → body wrapper → the search label
        preg_match('/<div class="(t-card[^"]*)">\s*<div class="[^"]*">\s*<label for="product_search"/', $html, $card);
        $this->assertNotEmpty($card, 'search card not found');
        $this->assertStringNotContainsString('overflow-hidden', $card[1]);
    }

    public function test_new_sale_page_preselects_a_product_from_the_query_string(): void
    {
        $user = User::factory()->admin()->create();
        $product = Product::factory()->create(['sku' => 'BP-4402']);

        // Expect exactly what the view's @js() emits for this product
        $payload = (string) Js::from($product->only(['id', 'name', 'sku', 'price', 'quantity']));

        $this->actingAs($user)->get(route('sales.create', ['product' => $product->sku]))
            ->assertOk()
            ->assertSee('this.addToCart('.$payload.')', false);
    }

    public function test_a_parts_sale_records_the_typed_customer_and_settings_tax(): void
    {
        $user = User::factory()->admin()->create();
        StoreSetting::getSettings()->update(['tax_rate' => 0.12]);
        $product = Product::factory()->create(['price' => 100, 'quantity' => 5]);

        $this->actingAs($user)->post(route('sales.store'), [
            'customer_name' => '  Juan Dela Cruz  ',
            'customer_phone' => '0917 123 4567',
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ])->assertRedirect();

        $sale = Sale::latest('id')->firstOrFail();
        $this->assertSame('Juan Dela Cruz', $sale->customer_name, 'name is trimmed');
        $this->assertSame('0917 123 4567', $sale->customer_phone);
        $this->assertEqualsWithDelta(200.0, (float) $sale->subtotal, 0.001);
        $this->assertEqualsWithDelta(0.12, (float) $sale->tax_rate, 0.00001, 'tax rate comes from Settings');
        $this->assertEqualsWithDelta(224.0, (float) $sale->total, 0.001);
        $this->assertSame(3, $product->fresh()->quantity, 'stock is decremented');
    }

    public function test_a_sale_can_include_labor_with_employee_and_commission(): void
    {
        $user = User::factory()->admin()->create();
        StoreSetting::getSettings()->update(['tax_rate' => 0]);
        $mechanic = Employee::factory()->commission()->create();
        $service = Service::factory()->create(['name' => 'Oil change', 'price' => 15, 'default_commission' => 5]);
        $product = Product::factory()->create(['price' => 100, 'cost' => 60, 'quantity' => 5]);

        $this->actingAs($user)->post(route('sales.store'), [
            'customer_name' => 'Juan Dela Cruz',
            'customer_phone' => '0917 123 4567',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            // Price and commission as entered at the counter, overriding the defaults
            'services' => [['service_id' => $service->id, 'employee_id' => $mechanic->id, 'price' => 20, 'commission' => 7]],
        ])->assertRedirect();

        $sale = Sale::latest('id')->firstOrFail();
        $this->assertSame('Juan Dela Cruz', $sale->customer_name);
        $this->assertEqualsWithDelta(120.0, (float) $sale->total, 0.001);

        $job = $sale->items()->whereNotNull('service_id')->firstOrFail();
        $this->assertSame($mechanic->id, $job->employee_id);
        $this->assertSame('Oil change', $job->description);
        $this->assertEqualsWithDelta(20.0, (float) $job->subtotal, 0.001);
        $this->assertEqualsWithDelta(7.0, (float) $job->commission, 0.001);
        $this->assertEqualsWithDelta(7.0, (float) $job->unit_cost, 0.001, 'commission counts as the labor cost');

        $this->actingAs($user)->get(route('sales.show', $sale))
            ->assertOk()
            ->assertSee('Oil change')
            ->assertSee('by '.$mechanic->name)
            ->assertSee('Juan Dela Cruz');
    }

    public function test_a_labor_only_sale_is_allowed_but_an_empty_one_is_not(): void
    {
        $user = User::factory()->admin()->create();
        $service = Service::factory()->create();

        $this->actingAs($user)->post(route('sales.store'), [
            'customer_name' => 'Juan Dela Cruz',
            'customer_phone' => '0917 123 4567',
            'services' => [['service_id' => $service->id, 'price' => 50, 'commission' => 10]],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(1, Sale::count());

        $this->actingAs($user)->post(route('sales.store'), [])
            ->assertSessionHasErrors(['items', 'services']);
        $this->assertSame(1, Sale::count());
    }

    public function test_labor_can_be_sold_without_a_saved_service(): void
    {
        $user = User::factory()->admin()->create();
        StoreSetting::getSettings()->update(['tax_rate' => 0.12]);

        $this->actingAs($user)->get(route('sales.create'))
            ->assertOk()->assertSee('Add labor')->assertSee('Labor charge');

        $this->post(route('sales.store'), [
            'customer_name' => 'Juan Dela Cruz',
            'customer_phone' => '0917 123 4567',
            'services' => [['service_id' => '', 'price' => 250, 'commission' => 0]],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $sale = Sale::firstOrFail();
        $item = $sale->items()->firstOrFail();
        $this->assertNull($item->service_id);
        $this->assertNull($item->product_id);
        $this->assertSame('Labor', $item->description);
        $this->assertSame('280.00', $sale->total);
        $this->assertSame(0, Service::count());
        $this->assertSame(0, InventoryMovement::count());
        $this->get(route('sales.show', $sale))->assertOk()->assertSee('Labor');
        $this->get(route('sales.index'))->assertViewHas('sales', fn ($sales) => $sales->first()->service_count === 1);
        $this->assertSame(250.0, app(ReportService::class)->salesReport()['labor_revenue']);
        $this->assertSame(250.0, app(ReportService::class)->laborReport()['labor_revenue']);

        $rows = array_map('str_getcsv', explode("\n", trim($this->get(route('sales.export'))->streamedContent())));
        $this->assertSame('1', $rows[1][9]);
    }

    public function test_custom_labor_can_accompany_parts_and_record_employee_commission(): void
    {
        $user = User::factory()->admin()->create();
        $employee = Employee::factory()->commission()->create();
        $product = Product::factory()->create(['price' => 100, 'quantity' => 3]);
        StoreSetting::getSettings()->update(['tax_rate' => 0]);

        $this->actingAs($user)->post(route('sales.store'), [
            'customer_name' => 'Juan Dela Cruz',
            'customer_phone' => '0917 123 4567',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'services' => [['description' => 'Chain adjustment', 'price' => 150, 'commission' => 50, 'employee_id' => $employee->id]],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $sale = Sale::firstOrFail();
        $this->assertSame('250.00', $sale->total);
        $this->assertSame(2, $product->fresh()->quantity);
        $this->assertDatabaseHas('sale_items', ['sale_id' => $sale->id, 'description' => 'Chain adjustment', 'employee_id' => $employee->id, 'commission' => 50, 'unit_cost' => 50]);
        $report = app(ReportService::class)->laborReport();
        $this->assertSame(50.0, $report['commission']);
        $this->assertSame('Chain adjustment', $report['top_services'][0]['name']);
        $this->assertSame($employee->id, $report['by_employee'][0]['id']);
    }

    public function test_custom_labor_rejects_missing_or_negative_prices_and_invalid_services(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        foreach ([['commission' => 0], ['price' => -1, 'commission' => 0]] as $labor) {
            $this->post(route('sales.store'), ['customer_name' => 'Juan Dela Cruz', 'customer_phone' => '0917 123 4567', 'services' => [$labor]])->assertSessionHasErrors('services.0.price');
        }

        $this->post(route('sales.store'), ['customer_name' => 'Juan Dela Cruz', 'customer_phone' => '0917 123 4567', 'services' => [['service_id' => 999, 'price' => 100, 'commission' => 0]]])
            ->assertSessionHasErrors('services.0.service_id');
        $this->assertSame(0, Sale::count());
    }

    public function test_receipt_shows_real_order_details_only(): void
    {
        $user = User::factory()->admin()->create(['name' => 'Rhea Santos']);
        $sale = Sale::factory()->cancelled()->create(['created_by' => $user->id]);
        SaleItem::factory()->for($sale)->create();

        $this->actingAs($user)->get(route('sales.show', $sale))
            ->assertOk()
            ->assertSee($sale->order_number)
            ->assertSee('Rhea Santos')
            ->assertSee('Cancelled')
            // These used to be hardcoded on every sale, even cancelled ones
            ->assertDontSee('Cash/Card')
            ->assertDontSee('Payment Status');
    }

    public function test_status_tab_still_filters_when_searching(): void
    {
        $user = User::factory()->admin()->create();
        $sale = Sale::factory()->cancelled()->create(['order_number' => 'ORD-777', 'created_by' => $user->id]);
        $link = route('sales.show', $sale);

        // The search box echoes "ORD-777", so look for the row's link rather than the text
        $this->actingAs($user)->get(route('sales.index', ['status' => 'completed', 'search' => 'ORD-777']))
            ->assertOk()
            ->assertDontSee($link, false);

        $this->actingAs($user)->get(route('sales.index', ['status' => 'cancelled', 'search' => 'ORD-777']))
            ->assertOk()
            ->assertSee($link, false);
    }

    public function test_sales_can_be_searched_by_customer_name_and_filtered_by_date(): void
    {
        $user = User::factory()->admin()->create();
        $old = Sale::factory()->create(['customer_name' => 'Ana Reyes', 'created_by' => $user->id, 'created_at' => '2026-01-10 10:00:00']);
        $new = Sale::factory()->create(['customer_name' => 'Ana Reyes', 'created_by' => $user->id, 'created_at' => '2026-03-10 10:00:00']);

        $this->actingAs($user)->get(route('sales.index', ['search' => 'Reyes', 'from' => '2026-03-01', 'to' => '2026-03-31']))
            ->assertOk()
            ->assertSee(route('sales.show', $new), false)
            ->assertDontSee(route('sales.show', $old), false);
    }

    public function test_return_and_exchange_tabs_filter_transactions_and_exports_by_type(): void
    {
        $user = User::factory()->admin()->create();
        $sale = Sale::factory()->create(['created_by' => $user->id]);
        $return = Sale::factory()->create(['type' => 'return', 'created_by' => $user->id]);
        $exchange = Sale::factory()->create(['type' => 'exchange', 'created_by' => $user->id]);

        foreach (['return' => [$return, $exchange], 'exchange' => [$exchange, $return]] as $type => [$matching, $other]) {
            $this->actingAs($user)->get(route('sales.index', ['status' => $type]))
                ->assertOk()
                ->assertSee($type === 'return' ? 'Returned' : 'Exchanged')
                ->assertSee(route('sales.show', $matching), false)
                ->assertViewHas('sales', fn ($sales) => $sales->getCollection()->modelKeys() === [$matching->id])
                ->assertDontSee('status=pending', false)
                ->assertDontSee('status=cancelled', false)
                ->assertViewHas('counts', ['all' => 3, 'completed' => 1, 'return' => 1, 'exchange' => 1]);

            $csv = $this->get(route('sales.export', ['status' => $type]))->streamedContent();

            $this->assertStringContainsString($matching->order_number, $csv);
            $this->assertStringContainsString($type === 'return' ? ',Returned,' : ',Exchanged,', $csv);
            $this->assertStringNotContainsString($other->order_number, $csv);
            $this->assertStringNotContainsString($sale->order_number, $csv);
        }
    }

    public function test_sales_export_is_an_excel_ready_csv_limited_to_the_date_range(): void
    {
        $user = User::factory()->admin()->create();
        Sale::factory()->create(['order_number' => 'ORD-JAN', 'customer_name' => 'Ana', 'total' => 108, 'created_by' => $user->id, 'created_at' => '2026-01-15 09:00:00']);
        Sale::factory()->create(['order_number' => 'ORD-FEB', 'customer_name' => 'Ben', 'total' => 216, 'created_by' => $user->id, 'created_at' => '2026-02-15 09:00:00']);

        $response = $this->actingAs($user)->get(route('sales.export', ['from' => '2026-02-01', 'to' => '2026-02-28']));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('sales_from_2026-02-01_to_2026-02-28.csv', $response->headers->get('Content-Disposition'));

        $csv = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv, 'BOM so Excel reads UTF-8');
        $this->assertStringContainsString('ORD-FEB', $csv);
        $this->assertStringContainsString('216.00', $csv);
        $this->assertStringNotContainsString('ORD-JAN', $csv);
    }

    public function test_sales_filter_and_export_match_the_receipts_philippine_date(): void
    {
        $admin = User::factory()->admin()->create();
        $localDay = Sale::factory()->create(['created_at' => '2026-11-22 17:00:00']);
        $nextDay = Sale::factory()->create(['created_at' => '2026-11-23 16:00:00']);
        $params = ['from' => '2026-11-23', 'to' => '2026-11-23'];

        $this->actingAs($admin)->get(route('sales.index', $params))
            ->assertSee($localDay->order_number)->assertDontSee($nextDay->order_number);
        $csv = $this->get(route('sales.export', $params))->streamedContent();
        $this->assertStringContainsString($localDay->order_number, $csv);
        $this->assertStringNotContainsString($nextDay->order_number, $csv);
    }
}

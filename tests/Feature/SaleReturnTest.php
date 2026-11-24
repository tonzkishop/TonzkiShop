<?php

namespace Tests\Feature;

use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StoreSetting;
use App\Models\User;
use App\Services\ReportService;
use App\Services\SaleService;
use App\Support\ShopDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class SaleReturnTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['return', '0917abc4567'])]
    #[TestWith(['exchange', '0917abc4567'])]
    #[TestWith(['return', '---'])]
    #[TestWith(['exchange', '+63+9171234567'])]
    public function test_returns_and_exchanges_reject_invalid_phone_characters(string $type, string $phone): void
    {
        $user = User::factory()->create();
        $sale = Sale::factory()->create(['created_by' => $user->id]);
        $item = SaleItem::factory()->for($sale)->create();

        $this->actingAs($user)->post(route('sales.returns.store'), [
            'sale_item_id' => $item->id,
            'type' => $type,
            'customer_name' => 'Ana',
            'customer_phone' => $phone,
            'product_id' => $item->product_id,
            'exchange_product_id' => $item->product_id,
            'purchase_date' => ShopDate::localDate($sale->created_at),
            'reason' => 'change_of_mind',
        ])->assertSessionHasErrors([
            'customer_phone' => 'Enter a phone number using digits, spaces or hyphens, with an optional + at the start.',
        ]);

        $this->assertDatabaseCount('sales', 1);
        $this->assertDatabaseCount('inventory_movements', 0);
    }

    #[TestWith(['return'])]
    #[TestWith(['exchange'])]
    public function test_partial_returns_share_a_limit_and_fully_returned_items_cannot_be_returned_again(string $type): void
    {
        $item = SaleItem::factory()->create(['quantity' => 3]);
        $stock = $item->product->quantity;
        $this->actingAs(User::factory()->admin()->create());
        $data = [
            'sale_item_id' => $item->id,
            'type' => $type,
            'product_id' => $item->product_id,
            'exchange_product_id' => $item->product_id,
            'customer_name' => 'Ana',
            'customer_phone' => '0917 123 4567',
            'purchase_date' => ShopDate::localDate($item->sale->created_at),
            'reason' => 'change_of_mind',
            'quantity' => 2,
        ];

        $this->post(route('sales.returns.store'), $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('sale_items', ['original_sale_item_id' => $item->id, 'quantity' => -2]);
        $this->get(route('sales.show', $item->sale))
            ->assertSee($type === 'return' ? 'Returned 2 of 3' : 'Exchanged 2 of 3');
        $this->get(route('sales.returns.create', ['sale_item_id' => $item->id]))
            ->assertSee('1 available to return')->assertSee('max="1"', false);
        $this->post(route('sales.returns.store'), $data)->assertSessionHasErrors('quantity');
        $data['quantity'] = 1;
        $data['type'] = 'return';
        $this->post(route('sales.returns.store'), $data)->assertSessionHasNoErrors();
        $this->post(route('sales.returns.store'), $data)->assertSessionHasErrors('quantity');

        $this->assertDatabaseCount('sales', 3);
        $this->assertSame($stock + ($type === 'return' ? 3 : 1), $item->product->fresh()->quantity);
        $this->get(route('sales.show', $item->sale))->assertDontSee('Return / exchange');
        $this->get(route('sales.returns.create', ['sale_item_id' => $item->id]))
            ->assertRedirect(route('sales.show', $item->sale));
    }

    public function test_return_without_original_sale_is_rejected(): void
    {
        $product = Product::factory()->create();
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('sales.returns.store'), [
                'type' => 'return', 'product_id' => $product->id,
                'customer_name' => 'Ana', 'customer_phone' => '0917 123 4567',
                'purchase_date' => now(ShopDate::TIMEZONE)->toDateString(), 'reason' => 'defect',
            ])->assertSessionHasErrors('sale_item_id');

        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseCount('inventory_movements', 0);
        $this->get(route('sales.returns.create'))->assertRedirect(route('sales.index'));
    }

    public function test_return_limit_is_per_sale_item_and_deleting_a_return_restores_eligibility(): void
    {
        $user = User::factory()->admin()->create();
        $item = SaleItem::factory()->create(['quantity' => 1]);
        $other = SaleItem::factory()->for($item->product)->create(['quantity' => 1]);
        $data = [
            'sale_item_id' => $item->id, 'type' => 'return', 'product_id' => $item->product_id,
            'purchase_date' => ShopDate::localDate($item->sale->created_at), 'reason' => 'defect',
        ];
        $return = app(SaleService::class)->createReturn($data, $user->id);
        $this->actingAs($user);

        $this->get(route('sales.returns.create', ['sale_item_id' => $other->id]))->assertOk();
        $this->delete(route('sales.destroy', $item->sale))->assertSessionHas('error');
        $this->assertModelExists($item->sale);
        $this->delete(route('sales.destroy', $return))->assertSessionHas('success');
        $this->get(route('sales.returns.create', ['sale_item_id' => $item->id]))
            ->assertOk()->assertSee('1 available to return');
    }

    public function test_service_rechecks_return_limit_without_request_validation(): void
    {
        $item = SaleItem::factory()->create(['quantity' => 1]);
        $user = User::factory()->admin()->create();
        $data = [
            'sale_item_id' => $item->id, 'type' => 'return', 'product_id' => $item->product_id,
            'purchase_date' => ShopDate::localDate($item->sale->created_at), 'reason' => 'defect',
        ];
        $service = app(SaleService::class);
        $service->createReturn($data, $user->id);

        try {
            $service->createReturn($data, $user->id);
            $this->fail('A second refund must be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('quantity', $exception->errors());
        }

        $this->assertDatabaseCount('sales', 2);
        $this->assertDatabaseCount('inventory_movements', 0);
    }

    #[TestWith(['return', 'staff', []])]
    #[TestWith(['exchange', 'staff', []])]
    #[TestWith(['return', 'admin', []])]
    #[TestWith(['exchange', 'admin', []])]
    #[TestWith(['return', 'staff', ['customer_name' => ' ', 'customer_phone' => '']])]
    #[TestWith(['exchange', 'admin', ['customer_name' => null, 'customer_phone' => null]])]
    public function test_returns_and_exchanges_require_customer_name_and_phone(string $type, string $role, array $customer): void
    {
        $user = User::factory()->create(['role' => $role]);
        $sale = Sale::factory()->create(['created_by' => $user->id, 'customer_name' => 'Ana', 'customer_phone' => '0917 123 4567']);
        $item = SaleItem::factory()->for($sale)->create();
        $quantity = $item->product->quantity;

        $this->actingAs($user)->post(route('sales.returns.store'), array_merge([
            'sale_item_id' => $item->id,
            'type' => $type,
            'product_id' => $item->product_id,
            'exchange_product_id' => $item->product_id,
            'purchase_date' => ShopDate::localDate($sale->created_at),
            'reason' => 'change_of_mind',
        ], $customer))->assertSessionHasErrors(['customer_name', 'customer_phone']);

        $this->assertDatabaseCount('sales', 1);
        $this->assertDatabaseCount('inventory_movements', 0);
        $this->assertSame($quantity, $item->product->fresh()->quantity);
    }

    #[TestWith(['return', 'staff'])]
    #[TestWith(['exchange', 'staff'])]
    #[TestWith(['return', 'admin'])]
    #[TestWith(['exchange', 'admin'])]
    public function test_returns_and_exchanges_keep_the_original_customer_phone(string $type, string $role): void
    {
        $user = User::factory()->create(['role' => $role]);
        $sale = Sale::factory()->create(['created_by' => $user->id, 'customer_phone' => '0917 123 4567']);
        $item = SaleItem::factory()->for($sale)->create();
        $this->actingAs($user);

        $this->get(route('sales.returns.create', ['sale_item_id' => $item->id, 'type' => $type]))
            ->assertOk()->assertSee('name="customer_phone" value="0917 123 4567"', false);
        $this->post(route('sales.returns.store'), [
            'customer_name' => 'Juan Dela Cruz',
            'customer_phone' => '0917 123 4567',
            'sale_item_id' => $item->id,
            'type' => $type,
            'product_id' => $item->product_id,
            'exchange_product_id' => $item->product_id,
            'purchase_date' => ShopDate::localDate($sale->created_at),
            'reason' => 'change_of_mind',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $adjustment = Sale::where('type', $type)->firstOrFail();
        $this->assertSame('0917 123 4567', $adjustment->customer_phone);
        $this->assertSame('0917 123 4567', $sale->fresh()->customer_phone);
        $this->get(route('sales.show', $adjustment))->assertOk()->assertSee('0917 123 4567');
        $this->get(route('sales.index', ['status' => $type]))->assertOk()->assertSee('0917 123 4567');
    }

    #[TestWith(['return', '  +63 917 765 4321  ', '+63 917 765 4321'])]
    #[TestWith(['exchange', '  +63 917 765 4321  ', '+63 917 765 4321'])]
    public function test_returns_and_exchanges_save_the_phone_entered_on_the_form(string $type, ?string $phone, ?string $expected): void
    {
        $sale = Sale::factory()->create(['customer_phone' => '0917 123 4567']);
        $item = SaleItem::factory()->for($sale)->create();

        $this->actingAs(User::factory()->admin()->create())->post(route('sales.returns.store'), [
            'customer_name' => 'Juan Dela Cruz',
            'sale_item_id' => $item->id,
            'type' => $type,
            'customer_phone' => $phone,
            'product_id' => $item->product_id,
            'exchange_product_id' => $item->product_id,
            'purchase_date' => ShopDate::localDate($sale->created_at),
            'reason' => 'change_of_mind',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseHas('sales', ['type' => $type, 'customer_phone' => $expected]);
        $this->assertSame('0917 123 4567', $sale->fresh()->customer_phone);
    }

    public function test_returns_validate_the_customer_phone(): void
    {
        $item = SaleItem::factory()->create();

        $this->actingAs(User::factory()->admin()->create())->post(route('sales.returns.store'), [
            'customer_name' => 'Juan Dela Cruz',
            'sale_item_id' => $item->id,
            'type' => 'return',
            'customer_phone' => str_repeat('1', 51),
            'product_id' => $item->product_id,
            'purchase_date' => ShopDate::localDate($item->sale->created_at),
            'reason' => 'change_of_mind',
        ])->assertSessionHasErrors('customer_phone');

        $this->assertSame(0, Sale::where('type', 'return')->count());
    }

    public function test_returns_start_from_each_product_on_a_completed_sale(): void
    {
        $sale = Sale::factory()->create(['customer_name' => 'Ana']);
        $item = SaleItem::factory()->for($sale)->create();
        $second = SaleItem::factory()->for($sale)->create();
        $this->actingAs(User::factory()->admin()->create());

        $this->get(route('sales.index'))->assertDontSee('Return / exchange');
        $this->get(route('sales.show', $sale))
            ->assertSee(route('sales.returns.create', ['sale_item_id' => $item->id]), false)
            ->assertSee(route('sales.returns.create', ['sale_item_id' => $second->id]), false);
        $this->get(route('sales.returns.create', ['sale_item_id' => $item->id]))
            ->assertOk()
            ->assertSee('value="Ana"', false)
            ->assertSee('name="sale_item_id" value="'.$item->id.'"', false)
            ->assertViewHas('saleItem', fn ($selected) => $selected->id === $item->id)
            ->assertViewHas('selectedProduct', fn ($selected) => $selected['id'] === $item->product_id);
    }

    public function test_pending_sales_do_not_offer_item_returns(): void
    {
        $sale = Sale::factory()->pending()->create();
        $item = SaleItem::factory()->for($sale)->create();
        $this->actingAs(User::factory()->admin()->create());

        $this->get(route('sales.show', $sale))->assertDontSee('Return / exchange');
        $this->get(route('sales.returns.create', ['sale_item_id' => $item->id]))->assertNotFound();
    }

    public function test_selected_receipt_determines_the_refund_price(): void
    {
        StoreSetting::getSettings()->update(['tax_rate' => 0]);
        $product = Product::factory()->create();
        $original = Sale::factory()->create(['subtotal' => 80, 'tax_rate' => 0, 'tax_amount' => 0, 'total' => 80]);
        $item = SaleItem::factory()->for($original)->for($product)->create(['unit_price' => 80, 'subtotal' => 80]);
        SaleItem::factory()->for($product)->create(['unit_price' => 200]);

        $this->actingAs(User::factory()->admin()->create())->post(route('sales.returns.store'), [
            'customer_name' => 'Juan Dela Cruz',
            'customer_phone' => '0917 123 4567',
            'sale_item_id' => $item->id, 'type' => 'return', 'product_id' => $product->id,
            'purchase_date' => ShopDate::localDate($item->sale->created_at), 'reason' => 'defect', 'quantity' => 1,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $return = Sale::where('type', 'return')->firstOrFail();
        $this->assertEqualsWithDelta(-80, (float) $return->total, 0.001);
    }

    public function test_return_context_rejects_a_different_product_date_or_excess_quantity(): void
    {
        $item = SaleItem::factory()->create();
        $other = Product::factory()->create();

        $this->actingAs(User::factory()->admin()->create())->post(route('sales.returns.store'), [
            'customer_name' => 'Juan Dela Cruz',
            'customer_phone' => '0917 123 4567',
            'sale_item_id' => $item->id, 'type' => 'return', 'product_id' => $other->id,
            'purchase_date' => now(ShopDate::TIMEZONE)->subDay()->toDateString(), 'reason' => 'defect', 'quantity' => 2,
        ])->assertSessionHasErrors(['product_id', 'purchase_date', 'quantity']);

        $this->assertSame(0, Sale::where('type', 'return')->count());
    }

    public function test_return_page_renders(): void
    {
        $item = SaleItem::factory()->create();
        $this->actingAs(User::factory()->admin()->create())->get(route('sales.returns.create', ['sale_item_id' => $item->id]))
            ->assertOk()
            ->assertSee("Alpine.data('saleReturn'", false)
            ->assertSee('Change of mind');
    }

    #[TestWith(['return', 0.0, '-12.00', '-112.00'])]
    #[TestWith(['exchange', 0.10, '3.00', '53.00'])]
    public function test_adjustment_reverses_receipt_tax_after_the_store_rate_changes(string $type, float $currentRate, string $expectedTax, string $expectedTotal): void
    {
        $user = User::factory()->admin()->create();
        $product = Product::factory()->create(['price' => 100]);
        $replacement = Product::factory()->create(['price' => 150]);
        $settings = StoreSetting::getSettings();
        $settings->update(['tax_rate' => 0.12]);
        $order = app(SaleService::class)->createSale(['items' => [['product_id' => $product->id, 'quantity' => 1]]], $user->id);
        $item = $order->items()->sole();
        $settings->update(['tax_rate' => $currentRate]);

        $this->actingAs($user)->get(route('sales.returns.create', ['sale_item_id' => $item->id]))
            ->assertViewHas('selectedProduct', fn (array $selected) => $selected['refundableTaxCents'] === 1200 && $selected['returnableQuantity'] === 1);
        $this->post(route('sales.returns.store'), [
            'type' => $type, 'sale_item_id' => $item->id, 'product_id' => $product->id,
            'exchange_product_id' => $replacement->id, 'reason' => 'change_of_mind',
            'customer_name' => 'Ana', 'customer_phone' => '0917 123 4567', 'purchase_date' => ShopDate::localDate($order->created_at),
        ])->assertSessionHasNoErrors()->assertRedirect();

        $adjustment = Sale::where('type', $type)->sole();
        $this->assertSame($expectedTax, $adjustment->tax_amount);
        $this->assertSame($expectedTotal, $adjustment->total);
    }

    public function test_partial_returns_of_multiple_items_refund_each_cent_on_the_receipt_once(): void
    {
        $user = User::factory()->admin()->create();
        $settings = StoreSetting::getSettings();
        $settings->update(['tax_rate' => 0.12]);
        $first = Product::factory()->create(['price' => 0.04]);
        $second = Product::factory()->create(['price' => 0.04]);
        $service = app(SaleService::class);
        $receipt = $service->createSale(['items' => [
            ['product_id' => $first->id, 'quantity' => 1],
            ['product_id' => $second->id, 'quantity' => 2],
        ]], $user->id);
        $settings->update(['tax_rate' => 0]);

        foreach ($receipt->items()->orderByDesc('id')->get() as $item) {
            for ($i = 0; $i < $item->quantity; $i++) {
                $service->createReturn([
                    'type' => 'return', 'sale_item_id' => $item->id, 'product_id' => $item->product_id,
                    'reason' => 'change_of_mind', 'quantity' => 1, 'purchase_date' => ShopDate::localDate($receipt->created_at),
                ], $user->id);
            }
        }

        $this->assertSame('0.01', $receipt->tax_amount);
        $this->assertEqualsWithDelta(-0.01, Sale::where('type', 'return')->sum('tax_amount'), 0.00001);
        $this->assertEqualsWithDelta(0.0, Sale::sum('total'), 0.00001);
    }

    #[TestWith([true])]
    #[TestWith([false])]
    public function test_restoring_an_exchange_must_reconcile_the_last_cent_of_receipt_tax(bool $restoreFirst): void
    {
        $admin = User::factory()->admin()->create();
        StoreSetting::getSettings()->update(['tax_rate' => 0.10]);
        $product = Product::factory()->create(['price' => 0.05, 'quantity' => 5]);
        $replacement = Product::factory()->create(['price' => 1, 'quantity' => 5]);
        $service = app(SaleService::class);
        $receipt = $service->createSale(['items' => [['product_id' => $product->id, 'quantity' => 2]]], $admin->id);
        $data = [
            'sale_item_id' => $receipt->items()->sole()->id, 'product_id' => $product->id,
            'reason' => 'change_of_mind', 'quantity' => 1, 'purchase_date' => ShopDate::localDate($receipt->created_at),
        ];
        $exchange = $data + ['type' => 'exchange', 'exchange_product_id' => $replacement->id];
        $first = $service->createReturn($exchange, $admin->id);
        $second = $service->createReturn($exchange, $admin->id);
        $this->assertSame('0.01', $receipt->tax_amount);
        $this->assertSame('0.09', $first->tax_amount);
        $this->assertSame('0.10', $second->tax_amount);

        [$conflicting, $compatible] = $restoreFirst ? [$first, $second] : [$second, $first];
        $service->deleteSale($conflicting, $admin->id);
        $service->createReturn($data + ['type' => 'return'], $admin->id);
        $service->deleteSale($compatible, $admin->id);

        $this->actingAs($admin)->patch(route('sales.deleted.restore', $conflicting))->assertSessionHas('error');
        $this->assertSoftDeleted($conflicting);
        $this->assertSame(4, $product->fresh()->quantity);
        $this->assertSame(5, $replacement->fresh()->quantity);

        $this->patch(route('sales.deleted.restore', $compatible))->assertSessionHas('success');
        $this->assertSame($compatible->tax_amount, $compatible->fresh()->tax_amount);
        $this->assertSame(5, $product->fresh()->quantity);
        $this->assertSame(4, $replacement->fresh()->quantity);
        $this->assertEqualsWithDelta(1.10, Sale::sum('total'), 0.00001);
    }

    public function test_a_return_refunds_the_price_paid_and_lowers_revenue(): void
    {
        $user = User::factory()->admin()->create();
        StoreSetting::getSettings()->update(['tax_rate' => 0]);
        $product = Product::factory()->create(['price' => 100, 'cost' => 60, 'quantity' => 5]);

        $this->actingAs($user)->post(route('sales.store'), [
            'customer_name' => 'Juan Dela Cruz',
            'customer_phone' => '0917 123 4567',
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ]);
        $item = SaleItem::where('product_id', $product->id)->firstOrFail();
        $product->update(['price' => 150]); // price went up since the purchase

        $this->actingAs($user)->post(route('sales.returns.store'), [
            'customer_phone' => '0917 123 4567',
            'sale_item_id' => $item->id,
            'type' => 'return',
            'customer_name' => 'Ana',
            'purchase_date' => now(ShopDate::TIMEZONE)->toDateString(),
            'product_id' => $product->id,
            'reason' => 'change_of_mind',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $return = Sale::where('type', 'return')->firstOrFail();
        $this->assertStringStartsWith('RET-', $return->order_number);
        $this->assertEqualsWithDelta(-100.0, (float) $return->total, 0.001, 'refunds what was paid, quantity defaults to 1');
        $this->assertSame('change_of_mind', $return->return_reason);
        $this->assertSame(4, $product->fresh()->quantity, 'change of mind goes back on the shelf');

        $report = app(ReportService::class)->salesReport();
        $this->assertEqualsWithDelta(100.0, $report['net_revenue'], 0.001);
        $this->assertEqualsWithDelta(40.0, $report['gross_profit'], 0.001);
        $this->assertSame(1, $report['total_orders'], 'a return is not a new order');

        $this->actingAs($user)->get(route('sales.show', $return))
            ->assertOk()
            ->assertSee('Refunded to customer')
            ->assertSee('Change of mind');
    }

    public function test_defective_returns_are_not_restocked(): void
    {
        $user = User::factory()->admin()->create();
        $product = Product::factory()->create(['quantity' => 5, 'created_at' => now()->subMonth()]);

        $original = Sale::factory()->create(['created_at' => now()->subWeek()]);
        $item = SaleItem::factory()->for($original)->for($product)->create(['quantity' => 2]);

        $this->actingAs($user)->post(route('sales.returns.store'), [
            'sale_item_id' => $item->id,
            'customer_name' => 'Juan Dela Cruz',
            'customer_phone' => '0917 123 4567',
            'type' => 'return',
            'purchase_date' => now(ShopDate::TIMEZONE)->subWeek()->toDateString(),
            'product_id' => $product->id,
            'quantity' => 2,
            'reason' => 'defect',
        ])->assertSessionHasNoErrors();

        $this->assertSame(5, $product->fresh()->quantity);
        $this->assertSame(0, InventoryMovement::count());
    }

    public function test_an_exchange_charges_the_difference_and_moves_stock(): void
    {
        $user = User::factory()->admin()->create();
        StoreSetting::getSettings()->update(['tax_rate' => 0.12]);
        $old = Product::factory()->create(['price' => 100, 'quantity' => 0, 'created_at' => now()->subMonth()]);
        $new = Product::factory()->create(['price' => 150, 'quantity' => 3]);

        $original = Sale::factory()->create(['created_at' => now()->subDay(), 'subtotal' => 200, 'tax_rate' => 0.12, 'tax_amount' => 24, 'total' => 224]);
        $item = SaleItem::factory()->for($original)->for($old)->create(['quantity' => 2, 'subtotal' => 200]);

        $this->actingAs($user)->post(route('sales.returns.store'), [
            'sale_item_id' => $item->id,
            'customer_name' => 'Juan Dela Cruz',
            'customer_phone' => '0917 123 4567',
            'type' => 'exchange',
            'purchase_date' => now(ShopDate::TIMEZONE)->subDay()->toDateString(),
            'product_id' => $old->id,
            'exchange_product_id' => $new->id,
            'quantity' => 2,
            'reason' => 'warranty',
        ])->assertSessionHasNoErrors();

        $exchange = Sale::where('type', 'exchange')->firstOrFail();
        $this->assertEqualsWithDelta(100.0, (float) $exchange->subtotal, 0.001, '2×150 − 2×100');
        $this->assertEqualsWithDelta(112.0, (float) $exchange->total, 0.001);
        $this->assertSame(1, $new->fresh()->quantity);
        $this->assertSame(0, $old->fresh()->quantity, 'warranty item not restocked');
    }

    public function test_an_exchange_needs_a_replacement_in_stock(): void
    {
        $user = User::factory()->admin()->create();
        $old = Product::factory()->create(['quantity' => 0]);
        $new = Product::factory()->create(['quantity' => 0]);

        $original = Sale::factory()->create(['created_at' => now()]);
        $item = SaleItem::factory()->for($original)->for($old)->create(['quantity' => 2]);

        $this->actingAs($user)->post(route('sales.returns.store'), [
            'sale_item_id' => $item->id,
            'customer_name' => 'Juan Dela Cruz',
            'customer_phone' => '0917 123 4567',
            'type' => 'exchange',
            'purchase_date' => now(ShopDate::TIMEZONE)->toDateString(),
            'product_id' => $old->id,
            'reason' => 'defect',
        ])->assertSessionHasErrors('exchange_product_id');

        $this->actingAs($user)->post(route('sales.returns.store'), [
            'sale_item_id' => $item->id,
            'customer_name' => 'Juan Dela Cruz',
            'customer_phone' => '0917 123 4567',
            'type' => 'exchange',
            'purchase_date' => now(ShopDate::TIMEZONE)->toDateString(),
            'product_id' => $old->id,
            'exchange_product_id' => $new->id,
            'reason' => 'defect',
        ])->assertSessionHasErrors('error');

        $this->assertSame(0, Sale::where('type', 'return')->orWhere('type', 'exchange')->count(), 'nothing is recorded when it fails');
    }

    public function test_purchase_date_cannot_be_before_the_product_was_added(): void
    {
        $user = User::factory()->admin()->create();
        $product = Product::factory()->create(['name' => 'Brake pad', 'created_at' => '2026-10-13 09:00:00']);
        $original = Sale::factory()->create(['created_at' => Carbon::parse('2026-10-13')]);
        $item = SaleItem::factory()->for($original)->for($product)->create(['quantity' => 2]);

        $return = fn (string $date) => $this->actingAs($user)->post(route('sales.returns.store'), [
            'sale_item_id' => $item->id,
            'customer_name' => 'Juan Dela Cruz',
            'customer_phone' => '0917 123 4567',
            'type' => 'return',
            'purchase_date' => $date,
            'product_id' => $product->id,
            'reason' => 'defect',
        ]);

        $return('2026-10-12')->assertSessionHasErrors('purchase_date');
        $this->assertSame(0, Sale::where('type', 'return')->orWhere('type', 'exchange')->count());

        $return('2026-10-13')->assertSessionHasNoErrors();
        $this->assertSame(1, Sale::where('type', 'return')->count(), 'the day it was added is allowed');
    }

    public function test_return_form_and_submission_use_the_philippine_date_at_local_midnight(): void
    {
        $this->travelTo(Carbon::parse('2026-11-22 16:15:00', 'UTC'));
        $user = User::factory()->admin()->create();
        $product = Product::factory()->create(['sku' => 'MIDNIGHT-SKU']);
        $sale = Sale::factory()->create(['created_by' => $user->id]);
        $item = SaleItem::factory()->for($sale)->for($product)->create();

        $this->actingAs($user)->getJson(route('api.products.search', ['q' => 'MIDNIGHT-SKU']))
            ->assertJsonPath('0.listed_on', '2026-11-23')
            ->assertJsonPath('0.created_at', '2026-11-22T16:15:00.000000Z');
        $this->get(route('sales.returns.create', ['sale_item_id' => $item->id]))
            ->assertSee('max="2026-11-23"', false)
            ->assertViewHas('selectedProduct', fn (array $selected) => $selected['listedOn'] === '2026-11-23');
        $data = [
            'sale_item_id' => $item->id, 'product_id' => $product->id, 'type' => 'return',
            'reason' => 'defect', 'customer_name' => 'Ana', 'customer_phone' => '0917 123 4567',
        ];
        $this->post(route('sales.returns.store'), $data + ['purchase_date' => '2026-11-22'])->assertSessionHasErrors('purchase_date');
        $this->post(route('sales.returns.store'), $data + ['purchase_date' => '2026-11-23'])->assertSessionHasNoErrors();
        $this->assertSame('2026-11-23', Sale::where('type', 'return')->sole()->purchase_date->toDateString());
    }

    public function test_purchase_date_must_be_a_real_calendar_date(): void
    {
        $product = Product::factory()->create(['created_at' => now()->subYear()]);

        $original = Sale::factory()->create(['created_at' => now()]);
        $item = SaleItem::factory()->for($original)->for($product)->create(['quantity' => 2]);

        $this->actingAs(User::factory()->admin()->create())->post(route('sales.returns.store'), [
            'sale_item_id' => $item->id,
            'customer_name' => 'Juan Dela Cruz',
            'customer_phone' => '0917 123 4567',
            'type' => 'return',
            'purchase_date' => 'last tuesday',
            'product_id' => $product->id,
            'reason' => 'defect',
        ])->assertSessionHasErrors('purchase_date');
    }

    public function test_part_search_gives_the_form_the_date_each_product_was_added(): void
    {
        Product::factory()->create(['name' => 'Brake pad', 'created_at' => '2026-10-13 09:00:00']);

        $this->actingAs(User::factory()->admin()->create())->getJson(route('api.products.search', ['q' => 'Brake']))
            ->assertOk()
            ->assertJsonPath('0.created_at', fn ($value) => str_starts_with($value, '2026-10-13'));
    }
}

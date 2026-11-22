<?php

namespace Tests\Feature;

use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StoreSetting;
use App\Models\User;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
            'purchase_date' => $sale->created_at->toDateString(),
            'reason' => 'change_of_mind',
        ])->assertSessionHasErrors([
            'customer_phone' => 'Enter a phone number using digits, spaces or hyphens, with an optional + at the start.',
        ]);

        $this->assertDatabaseCount('sales', 1);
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
            'purchase_date' => $sale->created_at->toDateString(),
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
            'purchase_date' => $sale->created_at->toDateString(),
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
            'purchase_date' => $sale->created_at->toDateString(),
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
            'purchase_date' => $item->sale->created_at->toDateString(),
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
        $item = SaleItem::factory()->for($product)->create(['unit_price' => 80]);
        SaleItem::factory()->for($product)->create(['unit_price' => 200]);

        $this->actingAs(User::factory()->admin()->create())->post(route('sales.returns.store'), [
            'customer_name' => 'Juan Dela Cruz',
            'customer_phone' => '0917 123 4567',
            'sale_item_id' => $item->id, 'type' => 'return', 'product_id' => $product->id,
            'purchase_date' => $item->sale->created_at->toDateString(), 'reason' => 'defect', 'quantity' => 1,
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
            'purchase_date' => now()->subDay()->toDateString(), 'reason' => 'defect', 'quantity' => 2,
        ])->assertSessionHasErrors(['product_id', 'purchase_date', 'quantity']);

        $this->assertSame(0, Sale::where('type', 'return')->count());
    }

    public function test_return_page_renders(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get(route('sales.returns.create'))
            ->assertOk()
            ->assertSee("Alpine.data('saleReturn'", false)
            ->assertSee('Change of mind');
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
        $product->update(['price' => 150]); // price went up since the purchase

        $this->actingAs($user)->post(route('sales.returns.store'), [
            'customer_phone' => '0917 123 4567',
            'type' => 'return',
            'customer_name' => 'Ana',
            'purchase_date' => now()->toDateString(),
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

        $this->actingAs($user)->post(route('sales.returns.store'), [
            'customer_name' => 'Juan Dela Cruz',
            'customer_phone' => '0917 123 4567',
            'type' => 'return',
            'purchase_date' => now()->subWeek()->toDateString(),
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

        $this->actingAs($user)->post(route('sales.returns.store'), [
            'customer_name' => 'Juan Dela Cruz',
            'customer_phone' => '0917 123 4567',
            'type' => 'exchange',
            'purchase_date' => now()->subDay()->toDateString(),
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

        $this->actingAs($user)->post(route('sales.returns.store'), [
            'customer_name' => 'Juan Dela Cruz',
            'customer_phone' => '0917 123 4567',
            'type' => 'exchange',
            'purchase_date' => now()->toDateString(),
            'product_id' => $old->id,
            'reason' => 'defect',
        ])->assertSessionHasErrors('exchange_product_id');

        $this->actingAs($user)->post(route('sales.returns.store'), [
            'customer_name' => 'Juan Dela Cruz',
            'customer_phone' => '0917 123 4567',
            'type' => 'exchange',
            'purchase_date' => now()->toDateString(),
            'product_id' => $old->id,
            'exchange_product_id' => $new->id,
            'reason' => 'defect',
        ])->assertSessionHasErrors('error');

        $this->assertSame(0, Sale::count(), 'nothing is recorded when it fails');
    }

    public function test_purchase_date_cannot_be_before_the_product_was_added(): void
    {
        $user = User::factory()->admin()->create();
        $product = Product::factory()->create(['name' => 'Brake pad', 'created_at' => '2026-10-13 09:00:00']);
        $return = fn (string $date) => $this->actingAs($user)->post(route('sales.returns.store'), [
            'customer_name' => 'Juan Dela Cruz',
            'customer_phone' => '0917 123 4567',
            'type' => 'return',
            'purchase_date' => $date,
            'product_id' => $product->id,
            'reason' => 'defect',
        ]);

        $return('2026-10-12')->assertSessionHasErrors(['purchase_date' => 'Brake pad was only added on October 13, 2026, so it can’t have been bought before then.']);
        $this->assertSame(0, Sale::count());

        $return('2026-10-13')->assertSessionHasNoErrors();
        $this->assertSame(1, Sale::count(), 'the day it was added is allowed');
    }

    public function test_purchase_date_must_be_a_real_calendar_date(): void
    {
        $product = Product::factory()->create(['created_at' => now()->subYear()]);

        $this->actingAs(User::factory()->admin()->create())->post(route('sales.returns.store'), [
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

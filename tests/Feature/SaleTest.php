<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use App\Services\SaleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Js;
use Tests\TestCase;

class SaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_sale_page_ships_its_cart_script(): void
    {
        $user = User::factory()->create();

        // The cart logic is pushed to the 'scripts' stack. The layout once had no
        // @stack('scripts'), so the script was dropped and the page couldn't sell anything.
        $this->actingAs($user)->get(route('sales.create'))
            ->assertOk()
            ->assertSee("Alpine.data('saleCart'", false)
            ->assertSee('x-data="saleCart()"', false);
    }

    public function test_new_sale_page_preselects_a_product_from_the_query_string(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['sku' => 'BP-4402']);

        // Expect exactly what the view's @js() emits for this product
        $payload = (string) Js::from($product->only(['id', 'name', 'sku', 'price', 'quantity']));

        $this->actingAs($user)->get(route('sales.create', ['product' => $product->sku]))
            ->assertOk()
            ->assertSee('this.addToCart('.$payload.')', false);
    }

    public function test_a_sale_can_be_completed_with_the_cart_field_names(): void
    {
        $user = User::factory()->create();
        $customer = Customer::factory()->create();
        $product = Product::factory()->create(['price' => 100, 'quantity' => 5]);

        $this->actingAs($user)->post(route('sales.store'), [
            'customer_id' => $customer->id,
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ])->assertRedirect();

        $sale = Sale::latest('id')->firstOrFail();
        $this->assertEqualsWithDelta(200.0, (float) $sale->subtotal, 0.001);
        $this->assertEqualsWithDelta(200 * (1 + SaleService::TAX_RATE), (float) $sale->total, 0.001);
        $this->assertSame($customer->id, $sale->customer_id);
        $this->assertSame(3, $product->fresh()->quantity, 'stock is decremented');
    }

    public function test_receipt_shows_real_order_details_only(): void
    {
        $user = User::factory()->create(['name' => 'Rhea Santos']);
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
        $user = User::factory()->create();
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
}

<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Service;
use App\Models\StoreSetting;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Services list, tax setting, suppliers ↔ products, and the public website.
 */
class ShopFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_services_can_be_added_edited_and_removed(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('services.store'), [
            'name' => 'Oil change', 'price' => 15, 'default_commission' => 5, 'status' => 'active',
        ])->assertRedirect(route('services.index'));

        $service = Service::firstOrFail();
        $this->assertEqualsWithDelta(5.0, (float) $service->default_commission, 0.001);

        $this->actingAs($user)->put(route('services.update', $service), [
            'name' => 'Oil change', 'price' => 18, 'default_commission' => 6, 'status' => 'active',
        ])->assertRedirect();
        $this->assertEqualsWithDelta(18.0, (float) $service->fresh()->price, 0.001);

        $this->actingAs($user)->delete(route('services.destroy', $service))->assertRedirect();
        $this->assertFalse($service->fresh()->is_active, 'removed services are deactivated, not deleted');
        // The confirmation message names it, so check the list row's link instead
        $this->actingAs($user)->get(route('services.index'))->assertOk()->assertDontSee(route('services.edit', $service), false);
    }

    public function test_tax_rate_is_editable_in_settings_as_a_percentage(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('settings.update'), [
            'store_name' => 'Tonzki MC Shop', 'currency' => 'PHP', 'timezone' => 'Asia/Manila', 'tax_rate' => 12,
        ])->assertRedirect(route('settings.index'));

        $this->assertEqualsWithDelta(0.12, (float) StoreSetting::getSettings()->tax_rate, 0.00001);

        // Shown back as a percentage, and used by New Sale
        $this->actingAs($user)->get(route('settings.index'))->assertOk()->assertSee('value="12"', false);
        $this->actingAs($user)->get(route('sales.create'))->assertOk()->assertSee('Tax (12%)');

        $this->actingAs($user)->put(route('settings.update'), [
            'store_name' => 'Tonzki MC Shop', 'currency' => 'PHP', 'timezone' => 'Asia/Manila', 'tax_rate' => 150,
        ])->assertSessionHasErrors('tax_rate');
    }

    public function test_product_supplier_is_saved_and_shown_both_ways(): void
    {
        $user = User::factory()->create();
        $supplier = Supplier::create(['name' => 'Parts Unlimited', 'is_active' => true]);
        $brakes = Category::factory()->create(['name' => 'Brakes']);

        $this->actingAs($user)->post(route('inventory.store'), [
            'name' => 'Brake Pad Set', 'sku' => 'BP-1', 'category_id' => $brakes->id, 'supplier_id' => $supplier->id,
            'price' => 25, 'cost' => 15, 'quantity' => 10, 'minimum_stock' => 2, 'status' => 'active',
        ])->assertRedirect();

        $product = Product::where('sku', 'BP-1')->firstOrFail();
        $this->assertSame($supplier->id, $product->supplier_id);

        // Inventory details name the supplier…
        $this->actingAs($user)->get(route('inventory.show', $product))->assertOk()->assertSee('Parts Unlimited');

        // …and the supplier lists what it supplies, grouped by category
        $this->actingAs($user)->get(route('suppliers.show', $supplier))
            ->assertOk()
            ->assertSee('Brake Pad Set')
            ->assertSee('Brakes');
    }

    public function test_public_site_shows_availability_without_private_details(): void
    {
        Service::factory()->create(['name' => 'General tune-up', 'price' => 45]);
        Service::factory()->create(['name' => 'Retired service', 'is_active' => false]);
        $supplier = Supplier::create(['name' => 'Secret Supplier Co', 'is_active' => true]);
        Product::factory()->create(['name' => 'Chain Kit', 'price' => 99, 'cost' => 61.37, 'quantity' => 37, 'minimum_stock' => 5, 'supplier_id' => $supplier->id]);
        Product::factory()->create(['name' => 'Rear Shock', 'quantity' => 0]);
        Product::factory()->create(['name' => 'Hidden Part', 'is_active' => false]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('General tune-up')
            ->assertDontSee('Retired service')
            ->assertSee('Chain Kit')
            ->assertSee('In stock')
            ->assertSee('Out of stock')
            ->assertDontSee('Hidden Part')
            ->assertDontSee('61.37')            // cost
            ->assertDontSee('Secret Supplier Co') // supplier
            ->assertSee('Staff login');

        $this->get(route('home', ['q' => 'shock']))->assertOk()->assertSee('Rear Shock')->assertDontSee('Chain Kit');
    }
}

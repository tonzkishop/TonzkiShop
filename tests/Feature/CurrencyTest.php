<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\StoreSetting;
use App\Models\User;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CurrencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_prices_follow_the_store_currency_setting(): void
    {
        $user = User::factory()->create();
        Product::factory()->create(['price' => 1234.5]);

        StoreSetting::getSettings()->update(['currency' => 'PHP']);
        $this->actingAs($user)->get(route('inventory.index'))->assertOk()->assertSee('₱1,234.50');

        StoreSetting::getSettings()->update(['currency' => 'USD']);
        $this->actingAs($user)->get(route('inventory.index'))
            ->assertOk()
            ->assertSee('$1,234.50')
            ->assertDontSee('₱1,234.50');
    }

    public function test_money_formats_negatives_and_decimals(): void
    {
        StoreSetting::getSettings()->update(['currency' => 'EUR']);

        $this->assertSame('€1,234.50', Money::format(1234.5));
        $this->assertSame('-€99', Money::format(-99, 0));
        $this->assertSame('€0.00', Money::format(null));
    }
}

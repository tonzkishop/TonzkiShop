<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CurrencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_prices_are_shown_in_pesos(): void
    {
        $user = User::factory()->admin()->create();
        Product::factory()->create(['price' => 1234.5]);

        $this->actingAs($user)->get(route('inventory.index'))
            ->assertOk()
            ->assertSee('₱1,234.50')
            ->assertDontSee('$1,234.50');
    }

    public function test_settings_page_has_no_currency_choice(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get(route('settings.index'))
            ->assertOk()
            ->assertDontSee('name="currency"', false)
            ->assertDontSee('US dollar');
    }

    public function test_money_formats_negatives_and_decimals(): void
    {
        $this->assertSame('₱1,234.50', Money::format(1234.5));
        $this->assertSame('-₱99', Money::format(-99, 0));
        $this->assertSame('₱0.00', Money::format(null));
    }
}

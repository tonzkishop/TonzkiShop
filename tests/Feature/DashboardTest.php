<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_revenue_and_trend_come_from_real_sales(): void
    {
        $user = User::factory()->admin()->create();
        Sale::factory()->create(['total' => 100, 'created_by' => $user->id, 'created_at' => now()->startOfMonth()->subMonth()->addDays(2)]);
        Sale::factory()->create(['total' => 150, 'created_by' => $user->id, 'created_at' => now()->startOfMonth()->addHour()]);
        Sale::factory()->cancelled()->create(['total' => 9999, 'created_by' => $user->id, 'created_at' => now()->startOfMonth()->addHour()]);

        $response = $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $this->assertEqualsWithDelta(150.0, $response->viewData('revenueThisMonth'), 0.001);
        $this->assertEqualsWithDelta(50.0, $response->viewData('revenueTrend'), 0.001);
        // The old dashboard showed fixed, made-up trend text
        $response->assertDontSee('12.5% from last month');
    }

    public function test_trend_is_empty_when_there_is_nothing_to_compare(): void
    {
        $user = User::factory()->admin()->create();
        Sale::factory()->create(['total' => 150, 'created_by' => $user->id, 'created_at' => now()->startOfMonth()->addHour()]);

        $response = $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $this->assertNull($response->viewData('revenueTrend'));
        $response->assertSee('No sales last month to compare');
    }

    public function test_chart_covers_twelve_months_of_real_revenue(): void
    {
        $user = User::factory()->admin()->create();
        Sale::factory()->create(['total' => 300, 'created_by' => $user->id, 'created_at' => now()->startOfMonth()->subMonths(3)->addDay()]);

        $chart = $this->actingAs($user)->get(route('dashboard'))->assertOk()->viewData('salesChart');

        $this->assertCount(12, $chart);
        $this->assertEqualsWithDelta(300.0, $chart->sum('value'), 0.001);
        $this->assertSame(now()->format('M'), $chart->last()['label']);
    }

    public function test_restock_list_shows_low_and_out_of_stock_products(): void
    {
        $user = User::factory()->admin()->create();
        $low = Product::factory()->lowStock()->create();
        $out = Product::factory()->outOfStock()->create();
        $fine = Product::factory()->create(['quantity' => 40]);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee($low->name)
            ->assertSee($out->name)
            ->assertDontSee($fine->name);
    }
}

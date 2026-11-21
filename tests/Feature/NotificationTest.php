<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_stock_pending_and_return_alerts(): void
    {
        Product::factory()->create(['name' => 'Brake pad', 'quantity' => 2, 'minimum_stock' => 5]);
        Product::factory()->create(['name' => 'Spark plug', 'quantity' => 0, 'minimum_stock' => 5]);
        Product::factory()->create(['name' => 'Chain', 'quantity' => 50, 'minimum_stock' => 5]);
        Product::factory()->create(['name' => 'Retired', 'quantity' => 0, 'is_active' => false]);
        Sale::factory()->create(['status' => 'pending', 'order_number' => 'ORD-PENDING']);
        Sale::factory()->create(['status' => 'completed', 'type' => 'return', 'order_number' => 'RET-1', 'return_reason' => 'defect']);
        $old = Sale::factory()->create(['status' => 'completed', 'type' => 'return', 'order_number' => 'RET-OLD']);
        $old->forceFill(['created_at' => now()->subDays(10)])->save();

        $titles = app(NotificationService::class)->all()->pluck('title');

        $this->assertSame([
            'Spark plug is out of stock',
            'Brake pad is low on stock',
            'Order ORD-PENDING is pending',
            'Return RET-1',
        ], $titles->all());
    }

    public function test_an_alert_key_changes_when_stock_drops_again(): void
    {
        $product = Product::factory()->create(['quantity' => 3, 'minimum_stock' => 5]);
        $service = app(NotificationService::class);

        $before = $service->all()->first()['key'];
        $product->update(['quantity' => 1]);

        $this->assertNotSame($before, $service->all()->first()['key'], 'so the bell shows it as unread again');
    }

    public function test_bell_lists_alerts_in_the_header(): void
    {
        Product::factory()->create(['name' => 'Brake pad', 'quantity' => 1, 'minimum_stock' => 5]);

        $this->actingAs(User::factory()->admin()->create())->get(route('dashboard'))
            ->assertOk()
            ->assertSee('notificationBell(', false)
            ->assertSee('Brake pad is low on stock');
    }

    public function test_bell_says_all_caught_up_when_nothing_needs_attention(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get(route('dashboard'))
            ->assertOk()
            ->assertSee('all caught up');
    }
}

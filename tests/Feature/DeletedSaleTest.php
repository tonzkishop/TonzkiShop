<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Services\ReportService;
use App\Services\SaleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeletedSaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_bulk_recovery_and_purge_handle_linked_sales_and_returns(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create(['quantity' => 10, 'price' => 100]);
        $service = app(SaleService::class);
        $sale = $service->createSale(['items' => [['product_id' => $product->id, 'quantity' => 2]]], $admin->id);
        $item = $sale->items()->sole();
        $return = $service->createReturn([
            'sale_item_id' => $item->id, 'type' => 'return', 'product_id' => $product->id,
            'purchase_date' => $sale->created_at->toDateString(), 'reason' => 'change_of_mind',
        ], $admin->id);
        $this->actingAs($admin);

        $this->delete(route('sales.destroy', $return))->assertSessionHas('success');
        $this->delete(route('sales.destroy', $sale))->assertSessionHas('success');
        $this->get(route('sales.deleted.index'))->assertSee($sale->order_number)->assertSee($return->order_number);
        $this->get(route('sales.show', $sale))->assertNotFound();
        $this->assertSame(10, $product->fresh()->quantity);
        $this->assertSame(0.0, app(ReportService::class)->salesReport()['net_revenue']);

        $this->patch(route('sales.deleted.restore', $return))->assertSessionHas('error');
        $this->patch(route('sales.deleted.restore-all'))->assertSessionHas('success');

        $this->assertSame(9, $product->fresh()->quantity);
        $this->assertSame(1, $item->fresh()->returnable_quantity);
        $this->assertEqualsWithDelta((float) $sale->total + (float) $return->total, app(ReportService::class)->salesReport()['net_revenue'], 0.001);
        $this->get(route('sales.deleted.index'))->assertSee('No deleted transactions');

        $this->delete(route('sales.destroy', $return))->assertSessionHas('success');
        $this->delete(route('sales.destroy', $sale))->assertSessionHas('success');
        $active = Sale::factory()->create();
        $this->delete(route('sales.deleted.purge-all'))->assertSessionHas('success');

        $this->assertDatabaseMissing('sales', ['id' => $sale->id]);
        $this->assertDatabaseMissing('sales', ['id' => $return->id]);
        $this->assertModelExists($active);
        $this->assertSame(10, $product->fresh()->quantity);
    }

    public function test_bulk_recovery_rolls_back_if_a_return_is_no_longer_eligible(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create(['quantity' => 10]);
        $service = app(SaleService::class);
        $sale = $service->createSale(['items' => [['product_id' => $product->id, 'quantity' => 1]]], $admin->id);
        $item = $sale->items()->sole();
        $data = [
            'sale_item_id' => $item->id, 'type' => 'return', 'product_id' => $product->id,
            'purchase_date' => $sale->created_at->toDateString(), 'reason' => 'change_of_mind',
        ];
        $archivedReturn = $service->createReturn($data, $admin->id);
        $other = $service->createSale(['items' => [['product_id' => $product->id, 'quantity' => 1]]], $admin->id);
        $service->deleteSale($archivedReturn, $admin->id);
        $service->deleteSale($other, $admin->id);
        $service->createReturn($data, $admin->id);

        $this->actingAs($admin)->patch(route('sales.deleted.restore-all'))->assertSessionHas('error');

        $this->assertSoftDeleted($archivedReturn);
        $this->assertSoftDeleted($other);
        $this->assertSame(10, $product->fresh()->quantity);
    }

    public function test_staff_cannot_access_the_sales_archive_or_run_bulk_actions(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'staff']));

        $this->get(route('sales.deleted.index'))->assertForbidden();
        $this->patch(route('sales.deleted.restore-all'))->assertForbidden();
        $this->delete(route('sales.deleted.purge-all'))->assertForbidden();
    }
}

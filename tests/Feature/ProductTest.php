<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\SaleItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    private function payload(Category $category, array $overrides = []): array
    {
        return array_merge([
            'name' => 'Disc Rotor',
            'sku' => 'DR-1',
            'category_id' => $category->id,
            'description' => '',
            'price' => 500,
            'cost' => 300,
            'quantity' => 4,
            'minimum_stock' => 2,
            'status' => 'active',
        ], $overrides);
    }

    private function editPayload(Product $product, array $overrides = []): array
    {
        $data = $this->payload($product->category, array_merge([
            'original_quantity' => $product->quantity,
        ], $overrides));
        unset($data['quantity']);

        if (array_key_exists('quantity', $overrides)) {
            $data['quantity'] = $overrides['quantity'];
        }

        return $data;
    }

    public function test_editing_a_price_after_the_last_unit_is_sold_keeps_the_product_out_of_stock(): void
    {
        $product = Product::factory()->create(['quantity' => 1, 'price' => 100]);
        $edit = $this->editPayload($product, ['price' => 125]);
        $this->actingAs(User::factory()->admin()->create())->get(route('inventory.edit', $product))
            ->assertSee('name="original_quantity" value="1"', false);
        $this->post(route('sales.store'), ['items' => [['product_id' => $product->id, 'quantity' => 1]]])
            ->assertSessionHasNoErrors();
        $this->assertSame(0, $product->fresh()->quantity);

        $this->put(route('inventory.update', $product), $edit)
            ->assertRedirect(route('inventory.show', $product));

        $this->assertDatabaseHas('products', ['id' => $product->id, 'quantity' => 0, 'price' => 125]);
        $this->assertDatabaseMissing('inventory_movements', ['product_id' => $product->id, 'type' => InventoryMovement::TYPE_STOCK_IN]);
        $this->assertDatabaseMissing('inventory_movements', ['product_id' => $product->id, 'type' => InventoryMovement::TYPE_STOCK_OUT]);
        $this->assertDatabaseMissing('inventory_movements', ['product_id' => $product->id, 'type' => 'ADJUSTMENT']);
    }

    public function test_a_conflicting_adjustment_requires_review_and_can_be_retried_with_live_stock(): void
    {
        $product = Product::factory()->create(['quantity' => 6, 'price' => 100]);
        $edit = $this->editPayload($product, [
            'stock_action' => 'in',
            'stock_quantity' => 3,
            'stock_reason' => 'Supplier delivery',
            'price' => 125,
        ]);
        $this->actingAs(User::factory()->admin()->create());
        $product->update(['quantity' => 5]);

        $this->from(route('inventory.edit', $product))->put(route('inventory.update', $product), $edit)
            ->assertRedirect(route('inventory.edit', $product))
            ->assertSessionHasErrors('stock_quantity')
            ->assertSessionHasInput('original_quantity', 5)
            ->assertSessionHasInput('stock_action', 'in')
            ->assertSessionHasInput('stock_quantity', 3)
            ->assertSessionHasInput('stock_reason', 'Supplier delivery')
            ->assertSessionHasInput('price', 125);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'quantity' => 5, 'price' => 100]);
        $this->assertDatabaseMissing('inventory_movements', ['product_id' => $product->id, 'type' => InventoryMovement::TYPE_STOCK_IN]);

        $this->put(route('inventory.update', $product), $this->editPayload($product->fresh(), [
            'stock_action' => 'in',
            'stock_quantity' => 3,
            'stock_reason' => 'Supplier delivery',
            'price' => 125,
        ]))->assertRedirect(route('inventory.show', $product));

        $this->assertDatabaseHas('products', ['id' => $product->id, 'quantity' => 8, 'price' => 125]);
        $this->assertDatabaseHas('inventory_movements', [
            'product_id' => $product->id,
            'type' => InventoryMovement::TYPE_STOCK_IN,
            'quantity' => 3,
            'previous_quantity' => 5,
            'new_quantity' => 8,
            'reason' => 'Supplier delivery',
        ]);
    }

    public function test_an_old_form_without_a_stock_snapshot_cannot_overwrite_the_current_quantity(): void
    {
        $product = Product::factory()->create(['quantity' => 0, 'price' => 100]);
        $edit = $this->payload($product->category, [
            'stock_action' => 'in',
            'stock_quantity' => 1,
            'stock_reason' => 'Supplier delivery',
            'price' => 125,
        ]);
        unset($edit['quantity']);

        $this->actingAs(User::factory()->admin()->create())->put(route('inventory.update', $product), $edit)
            ->assertSessionHasErrors('stock_quantity');
        $this->assertDatabaseHas('products', ['id' => $product->id, 'quantity' => 0, 'price' => 100]);
        $this->assertDatabaseCount('inventory_movements', 0);
    }

    public function test_edit_page_shows_stock_in_and_stock_out_controls_instead_of_direct_quantity_input(): void
    {
        $product = Product::factory()->create(['quantity' => 10]);

        $this->actingAs(User::factory()->admin()->create())->get(route('inventory.edit', $product))
            ->assertOk()
            ->assertDontSee('name="quantity"', false)
            ->assertSee('name="stock_action"', false)
            ->assertSee('name="stock_quantity"', false)
            ->assertSee('name="stock_reason"', false)
            ->assertSee('Stock in')
            ->assertSee('Stock out');
    }

    public function test_stock_in_increases_quantity_and_records_movement_with_reason(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create(['quantity' => 10]);

        $this->actingAs($admin)->put(route('inventory.update', $product), $this->editPayload($product, [
            'stock_action' => 'in',
            'stock_quantity' => 4,
            'stock_reason' => 'Supplier delivery',
        ]))->assertRedirect(route('inventory.show', $product));

        $this->assertSame(14, $product->fresh()->quantity);
        $this->assertDatabaseHas('inventory_movements', [
            'product_id' => $product->id,
            'type' => InventoryMovement::TYPE_STOCK_IN,
            'quantity' => 4,
            'previous_quantity' => 10,
            'new_quantity' => 14,
            'reason' => 'Supplier delivery',
            'created_by' => $admin->id,
        ]);

        $this->get(route('inventory.show', $product))
            ->assertOk()
            ->assertSee('Stock history')
            ->assertSee('Stock in')
            ->assertSee('+4')
            ->assertSee('10 &rarr; 14', false)
            ->assertSee('Supplier delivery')
            ->assertSee($admin->name);
    }

    public function test_stock_out_decreases_quantity_and_records_movement_with_reason(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create(['quantity' => 10]);

        $this->actingAs($admin)->put(route('inventory.update', $product), $this->editPayload($product, [
            'stock_action' => 'out',
            'stock_quantity' => 3,
            'stock_reason' => 'Damaged or defective',
        ]))->assertRedirect(route('inventory.show', $product));

        $this->assertSame(7, $product->fresh()->quantity);
        $this->assertDatabaseHas('inventory_movements', [
            'product_id' => $product->id,
            'type' => InventoryMovement::TYPE_STOCK_OUT,
            'quantity' => -3,
            'previous_quantity' => 10,
            'new_quantity' => 7,
            'reason' => 'Damaged or defective',
            'created_by' => $admin->id,
        ]);

        $this->get(route('inventory.show', $product))
            ->assertOk()
            ->assertSee('Stock history')
            ->assertSee('Stock out')
            ->assertSee('-3')
            ->assertSee('10 &rarr; 7', false)
            ->assertSee('Damaged or defective')
            ->assertSee($admin->name);
    }

    public function test_stock_out_cannot_exceed_quantity_on_hand(): void
    {
        $product = Product::factory()->create(['quantity' => 5]);

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('inventory.update', $product), $this->editPayload($product, [
                'stock_action' => 'out',
                'stock_quantity' => 6,
                'stock_reason' => 'Lost or missing',
            ]))
            ->assertSessionHasErrors('stock_quantity');

        $this->assertSame(5, $product->fresh()->quantity);
        $this->assertDatabaseCount('inventory_movements', 0);
    }

    #[TestWith([['stock_action' => 'in', 'stock_quantity' => 2], 'stock_reason'])]
    #[TestWith([['stock_action' => 'out', 'stock_quantity' => 2, 'stock_reason' => '   '], 'stock_reason'])]
    #[TestWith([['stock_action' => 'in', 'stock_reason' => 'Supplier delivery'], 'stock_quantity'])]
    #[TestWith([['stock_action' => 'in', 'stock_quantity' => 0, 'stock_reason' => 'Supplier delivery'], 'stock_quantity'])]
    #[TestWith([['stock_action' => 'out', 'stock_quantity' => -2, 'stock_reason' => 'Damaged'], 'stock_quantity'])]
    #[TestWith([['stock_quantity' => 2, 'stock_reason' => 'Supplier delivery'], 'stock_action'])]
    #[TestWith([['stock_reason' => 'Supplier delivery'], 'stock_action'])]
    #[TestWith([['stock_action' => 'set', 'stock_quantity' => 2, 'stock_reason' => 'Inventory recount'], 'stock_action'])]
    public function test_stock_adjustment_requires_valid_action_quantity_and_reason(array $overrides, string $errorKey): void
    {
        $product = Product::factory()->create(['quantity' => 5]);

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('inventory.update', $product), $this->editPayload($product, $overrides))
            ->assertSessionHasErrors($errorKey);

        $this->assertSame(5, $product->fresh()->quantity);
        $this->assertDatabaseCount('inventory_movements', 0);
    }

    public function test_direct_quantity_field_on_update_is_ignored(): void
    {
        $product = Product::factory()->create(['quantity' => 5, 'price' => 100]);

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('inventory.update', $product), $this->editPayload($product, [
                'quantity' => 999,
                'price' => 150,
            ]))
            ->assertRedirect(route('inventory.show', $product));

        $this->assertDatabaseHas('products', ['id' => $product->id, 'quantity' => 5, 'price' => 150]);
        $this->assertDatabaseCount('inventory_movements', 0);
    }

    public function test_staff_cannot_see_stock_history_on_product_page(): void
    {
        $product = Product::factory()->create(['quantity' => 5]);
        $product->inventoryMovements()->create([
            'type' => InventoryMovement::TYPE_STOCK_IN,
            'quantity' => 5,
            'previous_quantity' => 0,
            'new_quantity' => 5,
            'reason' => 'Confidential vendor restock',
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('inventory.show', $product))
            ->assertOk()
            ->assertDontSee('Stock history')
            ->assertDontSee('Confidential vendor restock');
    }

    public function test_unused_inactive_product_and_its_photos_can_be_deleted(): void
    {
        Storage::fake('public');
        $product = Product::factory()->create(['is_active' => false, 'status' => 'inactive']);
        $image = $product->images()->create(['storage_path' => 'products/delete.jpg', 'url' => 'storage/products/delete.jpg']);
        Storage::disk('public')->put($image->storage_path, 'photo');
        $this->actingAs(User::factory()->admin()->create());
        $this->get(route('inventory.index', ['tab' => 'inactive']))
            ->assertSee(route('inventory.delete', $product), false);

        $this->delete(route('inventory.delete', $product))
            ->assertRedirect(route('inventory.index', ['tab' => 'inactive']))
            ->assertSessionHas('success', 'Product permanently deleted.');

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        $this->assertDatabaseMissing('product_images', ['id' => $image->id]);
        Storage::disk('public')->assertMissing($image->storage_path);
    }

    public function test_active_products_must_be_deactivated_before_deletion(): void
    {
        $product = Product::factory()->create();

        $this->actingAs(User::factory()->admin()->create())->delete(route('inventory.delete', $product))
            ->assertSessionHas('error', 'Set the product to inactive before deleting it.');

        $this->assertDatabaseHas('products', ['id' => $product->id, 'is_active' => true]);
    }

    public function test_products_with_sales_history_cannot_be_deleted(): void
    {
        $product = Product::factory()->create(['is_active' => false]);
        $saleItem = SaleItem::factory()->for($product)->create();

        $this->actingAs(User::factory()->admin()->create())->delete(route('inventory.delete', $product))
            ->assertSessionHas('error', 'This product has sales or stock history. Archive it to remove it from Inactive products.');

        $this->assertDatabaseHas('products', ['id' => $product->id]);
        $this->assertDatabaseHas('sale_items', ['id' => $saleItem->id, 'product_id' => $product->id]);
    }

    public function test_products_with_stock_history_cannot_be_deleted(): void
    {
        $product = Product::factory()->create(['is_active' => false]);
        $movement = $product->inventoryMovements()->create(['type' => 'ADJUSTMENT', 'quantity' => 1, 'previous_quantity' => 0, 'new_quantity' => 1]);

        $this->actingAs(User::factory()->admin()->create())->delete(route('inventory.delete', $product))
            ->assertSessionHas('error', 'This product has sales or stock history. Archive it to remove it from Inactive products.');

        $this->assertDatabaseHas('products', ['id' => $product->id]);
        $this->assertDatabaseHas('inventory_movements', ['id' => $movement->id]);
    }

    public function test_guests_cannot_delete_products(): void
    {
        $product = Product::factory()->create(['is_active' => false]);

        $this->delete(route('inventory.delete', $product))->assertRedirect(route('login'));

        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_products_with_history_can_be_archived_and_restored_without_losing_records(): void
    {
        $product = Product::factory()->create(['is_active' => false, 'status' => 'inactive']);
        $saleItem = SaleItem::factory()->for($product)->create();
        $movement = $product->inventoryMovements()->create(['type' => 'ADJUSTMENT', 'quantity' => 1, 'previous_quantity' => 0, 'new_quantity' => 1]);
        $inactive = route('inventory.index', ['tab' => 'inactive']);
        $archived = route('inventory.index', ['tab' => 'archived']);

        $this->actingAs(User::factory()->admin()->create())->get($inactive)
            ->assertSee(route('inventory.archive', $product), false)
            ->assertDontSee(route('inventory.delete', $product), false);

        $this->patch(route('inventory.archive', $product))->assertRedirect($inactive);
        $this->get($inactive)->assertDontSee($product->sku);
        $this->get($archived)->assertSee($product->sku)->assertSee(route('inventory.restore', $product), false);

        $this->assertDatabaseHas('sale_items', ['id' => $saleItem->id, 'product_id' => $product->id]);
        $this->assertDatabaseHas('inventory_movements', ['id' => $movement->id, 'product_id' => $product->id]);

        $this->patch(route('inventory.reactivate', $product))->assertRedirect($archived);
        $this->assertFalse($product->fresh()->is_active);

        $this->patch(route('inventory.restore', $product))->assertRedirect($inactive);
        $this->get($inactive)->assertSee($product->sku);
        $this->get($archived)->assertDontSee($product->sku);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'archived_at' => null, 'is_active' => false]);
    }

    public function test_active_products_cannot_be_archived(): void
    {
        $product = Product::factory()->create(['is_active' => true]);

        $this->actingAs(User::factory()->admin()->create())->patch(route('inventory.archive', $product))
            ->assertSessionHas('error', 'Only inactive products can be archived.');

        $this->assertDatabaseHas('products', ['id' => $product->id, 'archived_at' => null, 'is_active' => true]);
    }

    public function test_photos_are_saved_when_creating_a_product(): void
    {
        Storage::fake('public');
        $user = User::factory()->admin()->create();
        $category = Category::factory()->create();
        $primaryUpload = UploadedFile::fake()->image('a.jpg');

        $this->actingAs($user)->post(route('inventory.store'), $this->payload($category, [
            'images' => [$primaryUpload, UploadedFile::fake()->image('b.jpg')],
        ]))->assertRedirect();

        $product = Product::where('sku', 'DR-1')->firstOrFail();

        // Uploads used to be silently discarded
        $this->assertSame(2, $product->images()->count());
        $this->assertSame(1, $product->images()->where('is_primary', true)->count());
        $this->assertDatabaseCount('product_image_files', 2);
        Storage::disk('public')->assertMissing($product->primary_image->storage_path);

        $this->actingAs($user)->get(route('inventory.show', $product))
            ->assertOk()
            ->assertSee($product->primary_image->public_url, false);

        $this->get($product->primary_image->public_url)->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg')
            ->assertContent($primaryUpload->get());
    }

    public function test_editing_appends_photos_and_keeps_the_primary(): void
    {
        Storage::fake('public');
        $user = User::factory()->admin()->create();
        $category = Category::factory()->create();
        $product = Product::factory()->for($category)->create(['sku' => 'DR-1']);
        $product->images()->create(['storage_path' => 'products/old.jpg', 'url' => 'storage/products/old.jpg', 'is_primary' => true]);
        Storage::disk('public')->put('products/old.jpg', 'old photo');

        $this->actingAs($user)->put(route('inventory.update', $product), $this->editPayload($product, [
            'images' => [UploadedFile::fake()->image('c.jpg')],
        ]))->assertRedirect();

        $this->assertSame(2, $product->images()->count());
        $this->assertSame('products/old.jpg', $product->fresh()->primary_image->storage_path);
    }

    public function test_a_new_upload_becomes_primary_when_the_old_photo_file_is_missing(): void
    {
        Storage::fake('public');
        $product = Product::factory()->create(['sku' => 'DR-1']);
        $old = $product->images()->create(['storage_path' => 'products/missing.jpg', 'url' => 'storage/products/missing.jpg', 'is_primary' => true]);

        $this->actingAs(User::factory()->admin()->create())->put(route('inventory.update', $product), $this->editPayload($product, [
            'images' => [UploadedFile::fake()->image('replacement.jpg')],
        ]))->assertRedirect(route('inventory.show', $product));

        $new = $product->fresh()->primary_image;
        $this->assertNotSame($old->id, $new->id);
        $this->get($new->public_url)->assertOk();
    }

    public function test_non_image_uploads_are_rejected(): void
    {
        Storage::fake('public');
        $user = User::factory()->admin()->create();
        $category = Category::factory()->create();

        $this->actingAs($user)->post(route('inventory.store'), $this->payload($category, [
            'images' => [UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')],
        ]))->assertSessionHasErrors('images.0');

        $this->assertDatabaseMissing('products', ['sku' => 'DR-1']);
    }

    public function test_selected_photo_is_deleted_and_remaining_photo_becomes_primary(): void
    {
        Storage::fake('public');
        $product = Product::factory()->create(['sku' => 'DR-1']);
        $removed = $product->images()->create(['storage_path' => 'products/old.jpg', 'url' => 'storage/products/old.jpg', 'is_primary' => true]);
        $kept = $product->images()->create(['storage_path' => 'products/keep.jpg', 'url' => 'storage/products/keep.jpg', 'is_primary' => false]);
        Storage::disk('public')->put($removed->storage_path, 'old photo');
        Storage::disk('public')->put($kept->storage_path, 'kept photo');
        $this->actingAs(User::factory()->admin()->create());
        $this->get(route('inventory.edit', $product))->assertOk()->assertSee('name="remove_images[]"', false);

        $this->put(route('inventory.update', $product), $this->editPayload($product, ['remove_images' => [$removed->id]]))
            ->assertRedirect(route('inventory.show', $product));

        $this->assertDatabaseMissing('product_images', ['id' => $removed->id]);
        $this->assertDatabaseHas('product_images', ['id' => $kept->id, 'is_primary' => true]);
        Storage::disk('public')->assertMissing($removed->storage_path);
        Storage::disk('public')->assertExists($kept->storage_path);
    }

    public function test_all_photos_can_be_removed_and_replaced(): void
    {
        Storage::fake('public');
        $product = Product::factory()->create(['sku' => 'DR-1']);
        $image = $product->images()->create(['storage_path' => 'products/old.jpg', 'url' => 'storage/products/old.jpg', 'is_primary' => true]);
        Storage::disk('public')->put($image->storage_path, 'old photo');
        $this->actingAs(User::factory()->admin()->create());

        $this->put(route('inventory.update', $product), $this->editPayload($product, ['remove_images' => [$image->id]]))
            ->assertRedirect(route('inventory.show', $product));

        $this->assertSame(0, $product->images()->count());
        Storage::disk('public')->assertMissing($image->storage_path);
        $this->get(route('inventory.show', $product))->assertOk();

        $this->put(route('inventory.update', $product), $this->editPayload($product, [
            'images' => [UploadedFile::fake()->image('replacement.jpg')],
        ]))->assertRedirect(route('inventory.show', $product));

        $this->assertSame(1, $product->images()->where('is_primary', true)->count());
        $this->get($product->fresh()->primary_image->public_url)->assertOk();
    }

    public function test_replacing_a_primary_photo_in_the_same_save_sets_a_new_primary(): void
    {
        Storage::fake('public');
        $product = Product::factory()->create(['sku' => 'DR-1']);
        $image = $product->images()->create(['storage_path' => 'products/old.jpg', 'url' => 'storage/products/old.jpg', 'is_primary' => true]);
        Storage::disk('public')->put($image->storage_path, 'old photo');

        $this->actingAs(User::factory()->admin()->create())->put(route('inventory.update', $product), $this->editPayload($product, [
            'remove_images' => [$image->id],
            'images' => [UploadedFile::fake()->image('new.jpg')],
        ]))->assertRedirect(route('inventory.show', $product));

        $this->assertSame(1, $product->images()->count());
        $this->assertSame(1, $product->images()->where('is_primary', true)->count());
        Storage::disk('public')->assertMissing($image->storage_path);
        $this->get($product->fresh()->primary_image->public_url)->assertOk();
    }

    public function test_photos_from_another_product_cannot_be_removed(): void
    {
        Storage::fake('public');
        $product = Product::factory()->create(['sku' => 'DR-1']);
        $other = Product::factory()->create();
        $image = $other->images()->create(['storage_path' => 'products/other.jpg', 'url' => 'storage/products/other.jpg', 'is_primary' => true]);
        Storage::disk('public')->put($image->storage_path, 'other photo');

        $this->actingAs(User::factory()->admin()->create())->put(route('inventory.update', $product), $this->editPayload($product, [
            'remove_images' => [$image->id],
        ]))->assertSessionHasErrors('remove_images.0');

        $this->assertDatabaseHas('product_images', ['id' => $image->id, 'product_id' => $other->id]);
        Storage::disk('public')->assertExists($image->storage_path);
    }

    public function test_invalid_product_changes_do_not_remove_selected_photos(): void
    {
        Storage::fake('public');
        $product = Product::factory()->create(['sku' => 'DR-1']);
        $image = $product->images()->create(['storage_path' => 'products/keep.jpg', 'url' => 'storage/products/keep.jpg', 'is_primary' => true]);
        Storage::disk('public')->put($image->storage_path, 'kept photo');

        $this->actingAs(User::factory()->admin()->create())->put(route('inventory.update', $product), $this->editPayload($product, [
            'name' => '', 'remove_images' => [$image->id],
        ]))->assertSessionHasErrors('name');

        $this->assertDatabaseHas('product_images', ['id' => $image->id]);
        Storage::disk('public')->assertExists($image->storage_path);
    }

    public function test_saving_a_product_as_inactive_shows_it_on_the_first_inactive_page(): void
    {
        $user = User::factory()->admin()->create();
        $category = Category::factory()->create();
        $product = Product::factory()->for($category)->create(['sku' => 'DR-1', 'is_active' => true]);
        Product::factory()->count(10)->for($category)->create([
            'name' => 'Archived part',
            'is_active' => false,
            'status' => 'inactive',
            'updated_at' => now()->subDay(),
        ]);
        $inactive = route('inventory.index', ['tab' => 'inactive']);

        $this->actingAs($user)->put(route('inventory.update', $product), $this->editPayload($product, ['status' => 'inactive']))
            ->assertRedirect($inactive)
            ->assertSessionHas('success', 'Product moved to Inactive products.');

        $this->assertDatabaseHas('products', ['id' => $product->id, 'name' => 'Disc Rotor', 'is_active' => false, 'status' => 'inactive']);
        $this->get($inactive)->assertOk()
            ->assertViewHas('products', fn ($products) => $products->first()->is($product));
    }

    public function test_creating_an_inactive_product_opens_the_inactive_tab(): void
    {
        $user = User::factory()->admin()->create();
        $category = Category::factory()->create();
        $inactive = route('inventory.index', ['tab' => 'inactive']);

        $this->actingAs($user)->post(route('inventory.store'), $this->payload($category, ['status' => 'inactive']))
            ->assertRedirect($inactive)
            ->assertSessionHas('success', 'Product created successfully.');

        $this->assertDatabaseHas('products', ['sku' => 'DR-1', 'is_active' => false]);
        $this->get($inactive)->assertOk()->assertSee('DR-1');
    }

    public function test_deactivation_sets_the_listing_inactive_and_opens_the_tab(): void
    {
        $product = Product::factory()->create(['is_active' => true, 'status' => 'active']);

        $this->actingAs(User::factory()->admin()->create())->delete(route('inventory.destroy', $product))
            ->assertRedirect(route('inventory.index', ['tab' => 'inactive']));

        $this->assertDatabaseHas('products', ['id' => $product->id, 'is_active' => false, 'status' => 'inactive']);
    }

    public function test_low_stock_level_is_editable(): void
    {
        $user = User::factory()->admin()->create();
        $category = Category::factory()->create();
        $product = Product::factory()->for($category)->create(['sku' => 'DR-1', 'minimum_stock' => 5]);

        // It used to be a hidden field pinned to 5 on create
        $this->actingAs($user)->get(route('inventory.edit', $product))
            ->assertOk()
            ->assertSee('id="minimum_stock"', false)
            ->assertDontSee('type="hidden" name="minimum_stock"', false);

        $this->actingAs($user)->put(route('inventory.update', $product), $this->editPayload($product, ['minimum_stock' => 12]))
            ->assertRedirect();

        $this->assertSame(12, $product->fresh()->minimum_stock);
    }

    public function test_product_page_has_no_placeholder_content(): void
    {
        $user = User::factory()->admin()->create();
        $product = Product::factory()->create(['description' => null]);

        $this->actingAs($user)->get(route('inventory.show', $product))
            ->assertOk()
            ->assertSee('No description yet.')
            ->assertDontSee('radial mount brake caliper')
            ->assertDontSee('Warehouse A');
    }

    public function test_inventory_list_shows_its_header_actions(): void
    {
        $user = User::factory()->admin()->create();

        // Buttons in the page header's "actions" slot used to be dropped
        $this->actingAs($user)->get(route('inventory.index'))
            ->assertOk()
            ->assertSee(route('inventory.create'), false)
            ->assertSee(route('inventory.export'), false);
    }

    public function test_recently_added_inventory_shows_new_active_products_newest_first(): void
    {
        $user = User::factory()->admin()->create();
        Product::factory()->create(['name' => 'Recent Alpha', 'sku' => 'RECENT-ALPHA', 'created_at' => now()->subDays(6)]);
        Product::factory()->create(['name' => 'Recent Zulu', 'sku' => 'RECENT-ZULU', 'created_at' => now()->subDay()]);
        Product::factory()->create(['sku' => 'OLD-STOCK', 'created_at' => now()->subDays(8)]);
        Product::factory()->create(['sku' => 'INACTIVE-STOCK', 'is_active' => false, 'status' => 'inactive']);
        Product::factory()->create(['sku' => 'ARCHIVED-STOCK', 'is_active' => false, 'status' => 'inactive', 'archived_at' => now()]);

        $this->actingAs($user)->get(route('inventory.index', ['tab' => 'recently_added']))
            ->assertSee('Recently added products')
            ->assertSeeInOrder(['RECENT-ZULU', 'RECENT-ALPHA'])
            ->assertDontSee('OLD-STOCK')
            ->assertDontSee('INACTIVE-STOCK')
            ->assertDontSee('ARCHIVED-STOCK');
    }

    public function test_inventory_filters_by_category_and_price(): void
    {
        $user = User::factory()->admin()->create();
        $brakes = Category::factory()->create();
        $tires = Category::factory()->create();
        Product::factory()->for($brakes)->create(['sku' => 'CHEAP-1', 'price' => 50]);
        Product::factory()->for($brakes)->create(['sku' => 'PRICEY-1', 'price' => 500]);
        Product::factory()->for($tires)->create(['sku' => 'TIRE-1', 'price' => 80]);

        $this->actingAs($user)->get(route('inventory.index', ['category_id' => $brakes->id, 'max_price' => 100]))
            ->assertOk()
            ->assertSee('CHEAP-1')
            ->assertDontSee('PRICEY-1')
            ->assertDontSee('TIRE-1');

        // Garbage filter values are ignored, not fatal
        $this->actingAs($user)->get(route('inventory.index', ['min_price' => 'abc', 'category_id' => 'x']))
            ->assertOk();
    }
}

<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class SettingsPermissionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_settings_only_show_personal_preferences_and_appearance(): void
    {
        $this->actingAs(User::factory()->create())->get(route('settings.index'))
            ->assertOk()
            ->assertSee('Preferences')->assertSee('Appearance')
            ->assertSee('Low-stock alerts')->assertSee('Transaction alerts')
            ->assertDontSee('Store profile')->assertDontSee('Regional')
            ->assertDontSee('name="store_name"', false)->assertDontSee('name="tax_rate"', false)
            ->assertDontSee('Weekly sales summary')->assertDontSee('Auto-archive old orders')
            ->assertDontSee('Create account');
    }

    public function test_staff_can_save_their_preferences_and_appearance_without_changing_other_accounts_or_store_settings(): void
    {
        $staff = User::factory()->create();
        $other = User::factory()->create(['theme' => 'light', 'accent' => 'blue']);
        $settings = StoreSetting::getSettings();
        $storeBefore = $settings->refresh()->getAttributes();

        $this->actingAs($staff)->put(route('settings.update'), [
            'theme' => 'dark', 'accent' => 'emerald',
            'low_stock_alerts' => '0', 'transaction_alerts' => '1',
            'user_id' => $other->id,
        ])->assertSessionHasNoErrors()->assertRedirect(route('settings.index'));

        $this->assertSame('dark', $staff->fresh()->theme);
        $this->assertSame('emerald', $staff->fresh()->accent);
        $this->assertSame(['low_stock_alerts' => false, 'transaction_alerts' => true], $staff->fresh()->notification_preferences);
        $this->assertSame('light', $other->fresh()->theme);
        $this->assertSame('blue', $other->fresh()->accent);
        $this->assertNull($other->fresh()->notification_preferences);
        $this->assertSame($storeBefore, $settings->fresh()->getAttributes());
        $this->get(route('settings.index'))->assertSee('"theme":"dark"', false)->assertSee('"accent":"emerald"', false);
    }

    #[TestWith(['store_name', 'Changed store'])]
    #[TestWith(['business_email', 'changed@example.com'])]
    #[TestWith(['address', 'Changed address'])]
    #[TestWith(['tax_rate', 15])]
    #[TestWith(['timezone', 'UTC'])]
    #[TestWith(['weekly_sales_summary', false])]
    #[TestWith(['auto_archive_orders', true])]
    #[TestWith(['role', 'admin'])]
    #[TestWith(['is_active', false])]
    public function test_staff_cannot_submit_admin_settings(string $field, mixed $value): void
    {
        $staff = User::factory()->create(['theme' => 'light']);
        $settings = StoreSetting::getSettings();
        $storeBefore = $settings->refresh()->getAttributes();

        $this->actingAs($staff)->put(route('settings.update'), [$field => $value, 'theme' => 'dark'])->assertForbidden();

        $this->assertSame($storeBefore, $settings->fresh()->getAttributes());
        $this->assertSame('staff', $staff->fresh()->role);
        $this->assertTrue($staff->fresh()->is_active);
        $this->assertSame('light', $staff->fresh()->theme);
        $this->assertNull($staff->fresh()->notification_preferences);
    }

    public function test_invalid_personal_settings_do_not_change_the_account(): void
    {
        $staff = User::factory()->create(['theme' => 'light', 'accent' => 'blue']);

        $this->actingAs($staff)->from(route('settings.index'))->put(route('settings.update'), [
            'theme' => 'invalid', 'accent' => 'invalid',
            'low_stock_alerts' => 'invalid', 'transaction_alerts' => 'invalid',
        ])->assertRedirect(route('settings.index'))
            ->assertSessionHasErrors(['theme', 'accent', 'low_stock_alerts', 'transaction_alerts']);

        $this->assertSame('light', $staff->fresh()->theme);
        $this->assertSame('blue', $staff->fresh()->accent);
        $this->assertNull($staff->fresh()->notification_preferences);
    }

    public function test_staff_notification_preferences_control_only_their_own_header_alerts(): void
    {
        $staff = User::factory()->create();
        $other = User::factory()->create();
        Product::factory()->create(['name' => 'Brake pad', 'quantity' => 1, 'minimum_stock' => 5]);
        Sale::factory()->create(['created_by' => $staff->id, 'type' => 'return', 'order_number' => 'RET-STAFF']);
        $this->actingAs($staff);
        $this->get(route('settings.index'))->assertSee('Brake pad is low on stock')->assertSee('Return RET-STAFF');

        $this->put(route('settings.update'), ['low_stock_alerts' => '0', 'transaction_alerts' => '1'])
            ->assertSessionHasNoErrors()->assertRedirect(route('settings.index'));
        $this->get(route('settings.index'))->assertDontSee('Brake pad is low on stock')->assertSee('Return RET-STAFF');

        $this->put(route('settings.update'), ['low_stock_alerts' => '1', 'transaction_alerts' => '0'])
            ->assertSessionHasNoErrors()->assertRedirect(route('settings.index'));
        $this->get(route('settings.index'))->assertSee('Brake pad is low on stock')->assertDontSee('Return RET-STAFF');

        $this->put(route('settings.update'), [])->assertSessionHasNoErrors()->assertRedirect(route('settings.index'));
        $this->get(route('settings.index'))->assertDontSee('Brake pad is low on stock')->assertDontSee('Return RET-STAFF');
        $this->actingAs($other)->get(route('settings.index'))->assertSee('Brake pad is low on stock')->assertDontSee('Return RET-STAFF');
    }

    public function test_admin_retains_full_settings_and_can_turn_off_store_preferences(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get(route('settings.index'))
            ->assertSee('Store profile')->assertSee('Regional')->assertSee('Preferences')->assertSee('Appearance')->assertDontSee('Create account');

        $this->put(route('settings.update'), [
            'store_name' => 'Updated Shop', 'timezone' => 'Asia/Manila', 'tax_rate' => 12,
            'low_stock_alerts' => '0', 'weekly_sales_summary' => '0', 'auto_archive_orders' => '0',
            'theme' => 'eye-care', 'accent' => 'violet',
        ])->assertSessionHasNoErrors()->assertRedirect(route('settings.index'));

        $this->assertDatabaseHas('store_settings', [
            'store_name' => 'Updated Shop', 'tax_rate' => 0.12,
            'low_stock_alerts' => false, 'weekly_sales_summary' => false, 'auto_archive_orders' => false,
        ]);
        $this->assertSame('eye-care', $admin->fresh()->theme);
        $this->assertSame('violet', $admin->fresh()->accent);
    }

    public function test_settings_require_an_active_signed_in_account(): void
    {
        $this->get(route('settings.index'))->assertRedirect(route('login'));
        $this->put(route('settings.update'), ['theme' => 'dark'])->assertRedirect(route('login'));

        $disabled = User::factory()->create(['is_active' => false, 'theme' => 'light']);
        $this->actingAs($disabled)->get(route('settings.index'))->assertForbidden();
        $this->put(route('settings.update'), ['theme' => 'dark'])->assertForbidden();
        $this->assertSame('light', $disabled->fresh()->theme);
    }
}

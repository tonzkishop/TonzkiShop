<?php

namespace Tests\Feature;

use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sees_every_account_on_the_users_page(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Main Admin']);
        User::factory()->create(['name' => 'Cashier Carla', 'email' => 'carla@example.com']);
        User::factory()->create(['name' => 'Old Oscar', 'is_active' => false]);

        $this->actingAs($admin)->get(route('users.index'))->assertOk()
            ->assertSee('User management')
            ->assertSee('Create account')
            ->assertSee(route('register'), false)
            ->assertSeeInOrder(['Main Admin', '(You)'])
            ->assertSee('Cashier Carla')
            ->assertSee('carla@example.com')
            ->assertSee('Old Oscar')
            ->assertSee('Reactivate');
    }

    public function test_staff_do_not_see_user_management(): void
    {
        $staff = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($staff)->get(route('settings.index'))->assertOk()
            ->assertDontSee('User management')
            ->assertDontSee($other->email);

        $this->get(route('users.index'))->assertForbidden();
        $this->get(route('users.edit', $other))->assertForbidden();
        $this->patch(route('users.update', $other), ['name' => 'X', 'email' => 'x@example.com', 'role' => 'admin'])->assertForbidden();
        $this->patch(route('users.status', $other))->assertForbidden();
        $this->delete(route('users.destroy', $other))->assertForbidden();

        $this->assertTrue($other->fresh()->is_active);
        $this->assertSame('staff', $other->fresh()->role);
    }

    public function test_admin_can_edit_an_account_and_reset_its_password(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->create();

        $this->actingAs($admin)->get(route('users.edit', $staff))->assertOk()->assertSee($staff->email);

        $this->patch(route('users.update', $staff), [
            'name' => 'Renamed', 'email' => 'renamed@example.com', 'role' => 'admin',
            'password' => 'brand-new-password', 'password_confirmation' => 'brand-new-password',
        ])->assertSessionHasNoErrors()->assertRedirect(route('users.index'));

        $staff->refresh();
        $this->assertSame(['Renamed', 'renamed@example.com', 'admin'], [$staff->name, $staff->email, $staff->role]);
        $this->assertTrue(Hash::check('brand-new-password', $staff->password));
    }

    public function test_blank_password_keeps_the_current_one(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->create();
        $hash = $staff->password;

        $this->actingAs($admin)->patch(route('users.update', $staff), [
            'name' => $staff->name, 'email' => $staff->email, 'role' => 'staff', 'password' => '', 'password_confirmation' => '',
        ])->assertSessionHasNoErrors();

        $this->assertSame($hash, $staff->fresh()->password);
    }

    public function test_email_must_stay_unique(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->create();

        $this->actingAs($admin)->patch(route('users.update', $staff), [
            'name' => 'X', 'email' => $admin->email, 'role' => 'staff',
        ])->assertSessionHasErrors('email');
    }

    public function test_admin_can_deactivate_and_reactivate_an_account(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->create();

        $this->actingAs($admin)->patch(route('users.status', $staff))->assertRedirect(route('users.index'));
        $this->assertFalse($staff->fresh()->is_active);

        $this->patch(route('users.status', $staff))->assertRedirect(route('users.index'));
        $this->assertTrue($staff->fresh()->is_active);
    }

    public function test_admin_can_remove_an_account_and_sales_history_is_kept(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->create();
        $sale = Sale::factory()->create(['created_by' => $staff->id]);

        $this->actingAs($admin)->delete(route('users.destroy', $staff))->assertRedirect(route('users.index'));

        $this->assertModelMissing($staff);
        $this->assertNull($sale->fresh()->created_by);
    }

    public function test_admin_cannot_change_their_own_account_from_user_management(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('users.edit', $admin))->assertRedirect(route('profile.edit'));
        $this->patch(route('users.update', $admin), ['name' => 'X', 'email' => $admin->email, 'role' => 'staff'])->assertForbidden();
        $this->patch(route('users.status', $admin))->assertForbidden();
        $this->delete(route('users.destroy', $admin))->assertForbidden();

        $this->assertModelExists($admin);
        $this->assertTrue($admin->fresh()->is_active);
        $this->assertSame('admin', $admin->fresh()->role);
    }

    public function test_admin_can_demote_or_remove_another_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $other = User::factory()->admin()->create();
        $third = User::factory()->admin()->create();

        $this->actingAs($admin)->patch(route('users.update', $other), [
            'name' => $other->name, 'email' => $other->email, 'role' => 'staff',
        ])->assertSessionHasNoErrors();
        $this->assertSame('staff', $other->fresh()->role);

        $this->delete(route('users.destroy', $third))->assertSessionHasNoErrors();
        $this->assertModelMissing($third);
        $this->assertTrue($admin->fresh()->isAdmin());
    }
}

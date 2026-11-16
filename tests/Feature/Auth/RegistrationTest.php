<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_the_account_form_from_settings(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($admin)->get(route('settings.index'))
            ->assertSee(route('register'), false);

        $this->get(route('register'))->assertOk()
            ->assertSeeInOrder(['value="staff"', 'Staff', 'value="admin"', 'Admin'], false);
    }

    #[TestWith(['staff'])]
    #[TestWith(['admin'])]
    public function test_admin_can_create_an_account_with_the_selected_role(string $role): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($admin)->post(route('register.store'), [
            'name' => 'New User',
            'email' => 'test@example.com',
            'password' => 'new-user-password',
            'password_confirmation' => 'new-user-password',
            'role' => $role,
        ])->assertSessionHasNoErrors()->assertRedirect(route('settings.index'));

        $created = User::whereEmail('test@example.com')->firstOrFail();
        $this->assertSame($role, $created->role);
        $this->assertTrue(Hash::check('new-user-password', $created->password));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_guests_cannot_access_account_creation(): void
    {
        $this->get(route('register'))->assertRedirect(route('login'));
        $this->post(route('register.store'), ['role' => 'admin'])->assertRedirect(route('login'));
    }

    #[TestWith(['staff', true])]
    #[TestWith(['admin', false])]
    public function test_only_active_admins_can_access_account_creation(string $role, bool $active): void
    {
        $user = User::factory()->create(['role' => $role, 'is_active' => $active]);

        $this->actingAs($user)->get(route('register'))->assertForbidden();
        $this->post(route('register.store'), ['role' => 'admin'])->assertForbidden();
    }

    public function test_an_unknown_role_is_rejected(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($admin)->post(route('register.store'), [
            'name' => 'New User',
            'email' => 'test@example.com',
            'password' => 'new-user-password',
            'password_confirmation' => 'new-user-password',
            'role' => 'owner',
        ])->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
    }
}

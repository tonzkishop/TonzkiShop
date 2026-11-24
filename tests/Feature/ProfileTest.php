<?php

namespace Tests\Feature;

use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'Your account was deleted.')
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_account_deletion_form_preserves_sales_and_removes_reset_tokens(): void
    {
        $user = User::factory()->create();
        $sale = Sale::factory()->create(['created_by' => $user->id]);
        Password::createToken($user);

        $this->actingAs($user)->post(route('profile.destroy'), [
            '_method' => 'DELETE',
            'password' => 'password',
        ])->assertRedirect(route('login'));

        $this->assertModelMissing($user);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
        $this->assertDatabaseHas('sales', ['id' => $sale->id, 'created_by' => null]);
    }

    public function test_last_active_admin_is_protected_even_when_staff_or_inactive_admins_exist(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->admin()->create(['is_active' => false]);
        User::factory()->create();
        $token = Password::createToken($admin);

        $this->actingAs($admin)->get(route('profile.edit'))->assertSee('You are the only active admin');
        $this->from(route('profile.edit'))->delete(route('profile.destroy'), ['password' => 'password'])
            ->assertRedirect(route('profile.edit'))->assertSessionHasErrorsIn('userDeletion', 'account');

        $this->assertAuthenticatedAs($admin);
        $this->assertModelExists($admin);
        $this->assertTrue(Password::tokenExists($admin, $token));
    }

    public function test_admin_can_delete_their_account_when_another_active_admin_remains(): void
    {
        $leaving = User::factory()->admin()->create();
        $remaining = User::factory()->admin()->create();

        $this->actingAs($leaving)->get(route('profile.edit'))->assertSee('Delete my account');
        $this->delete(route('profile.destroy'), ['password' => 'password'])
            ->assertSessionHasNoErrors()->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertModelMissing($leaving);
        $this->assertModelExists($remaining);
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }
}

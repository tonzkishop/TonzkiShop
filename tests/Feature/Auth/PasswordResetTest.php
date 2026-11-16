<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_password_link_screen_can_be_rendered(): void
    {
        $response = $this->get('/forgot-password');

        $response->assertStatus(200);
    }

    public function test_reset_password_link_can_be_requested(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_reset_password_screen_can_be_rendered(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) {
            $response = $this->get('/reset-password/'.$notification->token);

            $response->assertStatus(200);

            return true;
        });
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $response = $this->post('/reset-password', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'password',
                'password_confirmation' => 'password',
            ]);

            $response
                ->assertSessionHasNoErrors()
                ->assertRedirect(route('login'));

            return true;
        });
    }

    public function test_the_link_in_the_rendered_email_resets_the_password(): void
    {
        $user = User::factory()->create();
        $newPassword = 'a-new-password-for-the-test';

        $this->post(route('password.email'), ['email' => $user->email])->assertSessionHasNoErrors();

        $message = Mail::mailer('array')->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
        $this->assertSame($user->email, $message->getTo()[0]->getAddress());
        $this->assertSame(1, preg_match('~href="([^"]+/reset-password/[^"]+)"~', $message->getHtmlBody(), $links));

        $url = html_entity_decode($links[1], ENT_QUOTES);
        $this->get($url)->assertOk()->assertSee($user->email);
        parse_str(parse_url($url, PHP_URL_QUERY), $query);

        $this->post(route('password.store'), [
            'token' => basename(parse_url($url, PHP_URL_PATH)),
            'email' => $query['email'],
            'password' => $newPassword,
            'password_confirmation' => $newPassword,
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check($newPassword, $user->fresh()->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
    }

    public function test_production_does_not_claim_to_send_reset_emails_with_the_log_mailer(): void
    {
        $user = User::factory()->create();
        $this->app->instance('env', 'production');
        config(['mail.default' => 'log']);
        $csrfToken = 'test-csrf-token';

        $this->withSession(['_token' => $csrfToken])->from(route('password.request'))
            ->post(route('password.email'), ['email' => $user->email, '_token' => $csrfToken])
            ->assertRedirect(route('password.request'))
            ->assertSessionHasErrors(['email' => 'Password reset email is unavailable right now. Try again later or contact your administrator.']);

        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
    }

    public function test_reset_email_delivery_failure_returns_to_the_form(): void
    {
        $user = User::factory()->create();
        $transport = $this->mock(TransportInterface::class, function ($mock): void {
            $mock->shouldReceive('send')->once()->andThrow(new TransportException('Mail provider unavailable.'));
        });
        Mail::mailer('array')->setSymfonyTransport($transport);

        $this->from(route('password.request'))->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect(route('password.request'))
            ->assertSessionHasErrors(['email' => 'Password reset email is unavailable right now. Try again later or contact your administrator.']);
    }

    public function test_firebase_sends_a_recovery_link_to_an_existing_staff_account(): void
    {
        config(['services.firebase.api_key' => 'test-key', 'app.url' => 'https://admin.example.test']);
        $user = User::factory()->create();
        Http::preventStrayRequests();
        Http::fake([
            'https://identitytoolkit.googleapis.com/v1/accounts:sendOobCode?key=test-key' => Http::response(['email' => $user->email]),
        ]);

        $this->post(route('password.email'), ['email' => $user->email])->assertSessionHasNoErrors();

        Http::assertSent(fn ($request) => $request->data() === [
            'requestType' => 'EMAIL_SIGNIN',
            'email' => $user->email,
            'continueUrl' => 'https://admin.example.test/reset-password/firebase',
            'canHandleCodeInApp' => true,
        ]);
    }

    public function test_firebase_accepts_an_email_link_once_and_updates_the_laravel_password(): void
    {
        config(['services.firebase.api_key' => 'test-key']);
        $user = User::factory()->create();
        Http::preventStrayRequests();
        Http::fake([
            'https://identitytoolkit.googleapis.com/v1/accounts:signInWithEmailLink?key=test-key' => Http::sequence()
                ->push(['email' => $user->email, 'idToken' => 'test-id-token'])
                ->push(['error' => ['message' => 'INVALID_OOB_CODE']], 400),
        ]);
        $link = route('password.firebase', ['mode' => 'signIn', 'oobCode' => 'test-code']);
        $form = ['email' => $user->email, 'token' => 'test-code', 'password' => 'new-laravel-password', 'password_confirmation' => 'new-laravel-password'];

        $this->get($link)->assertHeader('Referrer-Policy', 'no-referrer')->assertSee(route('password.firebase.store'));
        Http::assertNothingSent();

        $this->post(route('password.firebase.store'), $form)->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('new-laravel-password', $user->fresh()->password));
        Http::assertSent(fn ($request) => $request->data() === ['email' => $user->email, 'oobCode' => 'test-code']);

        $form['password'] = $form['password_confirmation'] = 'replayed-password';
        $this->post(route('password.firebase.store'), $form)->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('new-laravel-password', $user->fresh()->password));
    }

    public function test_a_firebase_link_for_a_different_email_cannot_change_the_password(): void
    {
        config(['services.firebase.api_key' => 'test-key']);
        $user = User::factory()->create();
        Http::preventStrayRequests();
        Http::fake([
            'https://identitytoolkit.googleapis.com/v1/accounts:signInWithEmailLink?key=test-key' => Http::response([
                'email' => 'someone-else@example.test',
                'idToken' => 'test-id-token',
            ]),
        ]);

        $this->post(route('password.firebase.store'), [
            'email' => $user->email,
            'token' => 'test-code',
            'password' => 'new-laravel-password',
            'password_confirmation' => 'new-laravel-password',
        ])->assertSessionHasErrors('email');

        $this->assertSame($user->password, $user->fresh()->password);
    }

    public function test_firebase_does_not_send_a_link_for_an_unknown_account(): void
    {
        config(['services.firebase.api_key' => 'test-key']);
        Http::preventStrayRequests();
        Http::fake(['https://identitytoolkit.googleapis.com/v1/accounts:sendOobCode?key=test-key' => Http::response()]);

        $this->post(route('password.email'), ['email' => 'unknown@example.test'])
            ->assertSessionHas('status', 'If that email matches your account, check your inbox and spam folder for a reset link.');

        Http::assertNothingSent();
    }

    public function test_firebase_delivery_failure_returns_a_form_error(): void
    {
        config(['services.firebase.api_key' => 'test-key']);
        $user = User::factory()->create();
        Http::preventStrayRequests();
        Http::fake([
            'https://identitytoolkit.googleapis.com/v1/accounts:sendOobCode?key=test-key' => Http::response(status: 429),
        ]);

        $this->from(route('password.request'))->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect(route('password.request'))
            ->assertSessionHasErrors(['email' => 'Password reset is unavailable right now. Try again later or contact your administrator.']);
    }
}

<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\FirebasePasswordReset;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class NewPasswordController extends Controller
{
    /**
     * Display the password reset view.
     */
    public function create(Request $request): View
    {
        return view('auth.reset-password', [
            'action' => route('password.store'),
            'token' => $request->route('token'),
            'email' => $request->input('email'),
        ]);
    }

    public function createFromFirebase(Request $request, FirebasePasswordReset $firebase): Response|RedirectResponse
    {
        $code = $request->query('oobCode');

        if (! $firebase->configured() || $request->query('mode') !== 'signIn' || ! is_string($code) || $code === '' || strlen($code) > 2048) {
            return redirect()->route('password.request')->withErrors(['email' => __('Request a new password reset link.')]);
        }

        return response()->view('auth.reset-password', [
            'action' => route('password.firebase.store'),
            'token' => $code,
            'email' => '',
        ])->header('Referrer-Policy', 'no-referrer')->header('Cache-Control', 'no-store');
    }

    public function storeFromFirebase(Request $request, FirebasePasswordReset $firebase): RedirectResponse
    {
        $credentials = $request->validate([
            'token' => ['required', 'string', 'max:2048'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        abort_unless($firebase->configured(), 404);

        $user = User::where('email', $credentials['email'])->where('is_active', true)->first();

        if (! $user || ! $firebase->verifyLink($user->email, $credentials['token'])) {
            throw ValidationException::withMessages([
                'email' => __('This reset link is invalid or expired, or the email does not match. Check your email address or request a new link.'),
            ]);
        }

        $this->updatePassword($user, $credentials['password']);
        Password::deleteToken($user);

        return redirect()->route('login')->with('status', __(Password::PASSWORD_RESET));
    }

    /**
     * Handle an incoming new password request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        // Here we will attempt to reset the user's password. If it is successful we
        // will update the password on an actual user model and persist it to the
        // database. Otherwise we will parse the error and return the response.
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            fn (User $user, string $password) => $this->updatePassword($user, $password)
        );

        // If the password was successfully reset, we will redirect the user back to
        // the application's home authenticated view. If there is an error we can
        // redirect them back to where they came from with their error message.
        return $status == Password::PASSWORD_RESET
                    ? redirect()->route('login')->with('status', __($status))
                    : back()->withInput($request->only('email'))
                        ->withErrors(['email' => __($status)]);
    }

    private function updatePassword(User $user, string $password): void
    {
        $user->forceFill([
            'password' => Hash::make($password),
            'remember_token' => Str::random(60),
        ])->save();

        event(new PasswordReset($user));
    }
}

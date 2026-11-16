<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\FirebasePasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class PasswordResetLinkController extends Controller
{
    /**
     * Display the password reset link request view.
     */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Handle an incoming password reset link request.
     *
     * @throws ValidationException
     */
    public function store(Request $request, FirebasePasswordReset $firebase): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        $statusMessage = __('If that email matches your account, check your inbox and spam folder for a reset link.');

        if ($firebase->configured()) {
            $user = User::where('email', $credentials['email'])->where('is_active', true)->first();

            if ($user) {
                RateLimiter::attempt("firebase-password-reset:{$user->id}", 1, fn () => $firebase->sendLink($user->email));
            }

            return back()->with('status', $statusMessage);
        }

        $mailer = config('mail.default');
        $transport = config("mail.mailers.{$mailer}.transport");

        try {
            if (app()->isProduction()) {
                throw new TransportException('Firebase password reset is not configured.');
            }

            $status = Password::sendResetLink($credentials);
        } catch (TransportExceptionInterface $exception) {
            Log::warning('Password reset email could not be delivered.', [
                'mailer' => $mailer,
                'code' => $exception->getCode(),
            ]);

            return back()->withInput($credentials)->withErrors([
                'email' => __('Password reset email is unavailable right now. Try again later or contact your administrator.'),
            ]);
        }

        $message = $transport === 'log' && $status === Password::RESET_LINK_SENT
            ? __('Local mail logging is enabled. The reset email was written to the application log.')
            : $statusMessage;

        return back()->with('status', $message);
    }
}

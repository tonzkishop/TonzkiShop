<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class FirebasePasswordReset
{
    public function configured(): bool
    {
        return filled(config('services.firebase.api_key'));
    }

    public function sendLink(string $email): void
    {
        $response = $this->request('sendOobCode', [
            'requestType' => 'EMAIL_SIGNIN',
            'email' => $email,
            'continueUrl' => rtrim(config('app.url'), '/').route('password.firebase', absolute: false),
            'canHandleCodeInApp' => true,
        ]);

        if (! $response->successful()) {
            $this->unavailable('sendOobCode', $response->status());
        }
    }

    public function verifyLink(string $email, string $code): bool
    {
        $response = $this->request('signInWithEmailLink', [
            'email' => $email,
            'oobCode' => $code,
        ]);

        if ($response->successful()) {
            $verifiedEmail = $response->json('email');

            return filled($response->json('idToken'))
                && is_string($verifiedEmail)
                && strcasecmp($verifiedEmail, $email) === 0;
        }

        if (in_array($response->json('error.message'), ['INVALID_OOB_CODE', 'EXPIRED_OOB_CODE', 'INVALID_EMAIL', 'EMAIL_NOT_FOUND', 'USER_DISABLED'], true)) {
            return false;
        }

        $this->unavailable('signInWithEmailLink', $response->status());
    }

    /**
     * @param  array<string, string|bool>  $payload
     */
    private function request(string $operation, array $payload): Response
    {
        try {
            return Http::acceptJson()
                ->connectTimeout(3)
                ->timeout(8)
                ->withoutRedirecting()
                ->withQueryParameters(['key' => config('services.firebase.api_key')])
                ->post("https://identitytoolkit.googleapis.com/v1/accounts:{$operation}", $payload);
        } catch (ConnectionException) {
            $this->unavailable($operation);
        }
    }

    private function unavailable(string $operation, ?int $status = null): never
    {
        Log::warning('Firebase password recovery request failed.', [
            'operation' => $operation,
            'status' => $status,
        ]);

        throw ValidationException::withMessages([
            'email' => __('Password reset is unavailable right now. Try again later or contact your administrator.'),
        ]);
    }
}

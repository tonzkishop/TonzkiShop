<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        $user = $request->user();

        return view('profile.edit', [
            'user' => $user,
            'canDeleteAccount' => ! $user->isAdmin() || User::activeAdmins()->whereKeyNot($user->id)->exists(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Persist the user's appearance (theme / accent) preference.
     */
    public function updateAppearance(Request $request): Response
    {
        $validated = $request->validate([
            'theme' => ['sometimes', 'string', Rule::in(User::THEMES)],
            'accent' => ['sometimes', 'string', Rule::in(User::ACCENTS)],
        ]);

        $request->user()->fill($validated)->save();

        return response()->noContent();
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        DB::transaction(function () use ($user): void {
            if ($user->isAdmin()) {
                // Serialize simultaneous deletions so at least one active admin always survives.
                $admins = User::activeAdmins()->orderBy('id')->lockForUpdate()->get(['id']);
                if ($admins->count() === 1 && $admins->first()->is($user)) {
                    throw ValidationException::withMessages([
                        'account' => __('Create another active admin before deleting this account.'),
                    ])->errorBag('userDeletion');
                }
            }

            Password::deleteToken($user);
            $user->delete();
        }, attempts: 3);

        Auth::logoutCurrentDevice();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::route('login')->with('status', __('Your account was deleted.'));
    }
}

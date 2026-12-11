<?php

namespace App\Http\Controllers;

use App\Models\User;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * User management (admin only, reached from Settings).
 * Creating accounts lives in Auth\RegisteredUserController; this handles
 * editing, activating / deactivating, and removing other staff accounts.
 * Admins manage their own account from the Profile page instead.
 */
class UserController extends Controller
{
    public function index(Request $request): View
    {
        // Signed-in admin first, then active accounts, admins before staff
        $users = User::query()
            ->orderByRaw('id = ? desc', [$request->user()->id])
            ->orderByDesc('is_active')
            ->orderByRaw("role = 'admin' desc")
            ->orderBy('name')
            ->get();

        return view('users.index', compact('users'));
    }

    public function edit(Request $request, User $user): View|RedirectResponse
    {
        if ($user->is($request->user())) {
            return redirect()->route('profile.edit');
        }

        return view('users.edit', ['user' => $user, 'roles' => User::ROLES]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->ensureNotSelf($request, $user);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)->ignore($user->id)],
            'role' => ['required', 'string', Rule::in(array_keys(User::ROLES))],
            'password' => ['nullable', 'confirmed', Rules\Password::defaults()],
        ]);

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $this->guardLastAdmin($user, fn () => $data['role'] !== 'admin', function () use ($user, $data): void {
            $user->fill($data);
            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
            }
            $user->save();

            // A new password signs them out everywhere
            if (array_key_exists('password', $data)) {
                $this->endSessions($user);
                Password::deleteToken($user);
            }
        }, 'Keep at least one active admin. Make someone else an admin first.');

        return redirect()->route('users.index')->with('success', 'Account for '.$user->name.' was updated.');
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        $this->ensureNotSelf($request, $user);

        $activate = ! $user->is_active;

        $this->guardLastAdmin($user, fn () => ! $activate, function () use ($user, $activate): void {
            $user->forceFill(['is_active' => $activate])->save();
            if (! $activate) {
                $this->endSessions($user);
            }
        }, 'Keep at least one active admin. Activate or create another admin first.');

        return redirect()->route('users.index')->with('success', $activate
            ? $user->name.' can sign in again.'
            : $user->name.' was deactivated and can no longer sign in.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->ensureNotSelf($request, $user);

        $this->guardLastAdmin($user, fn () => true, function () use ($user): void {
            $this->endSessions($user);
            Password::deleteToken($user);
            // Sales and stock movements keep their history (created_by becomes null)
            $user->delete();
        }, 'Keep at least one active admin. Create another admin before removing this one.');

        return redirect()->route('users.index')->with('success', 'Account for '.$user->name.' was removed.');
    }

    /**
     * Admins change their own account from the Profile page, so they can't lock themselves out here.
     */
    private function ensureNotSelf(Request $request, User $user): void
    {
        abort_if($user->is($request->user()), 403, 'Manage your own account from your profile.');
    }

    /**
     * Run $action, but refuse when it would leave the shop without an active admin.
     * $losesAdmin says whether the action takes admin access away from $user.
     */
    private function guardLastAdmin(User $user, Closure $losesAdmin, Closure $action, string $message): void
    {
        DB::transaction(function () use ($user, $losesAdmin, $action, $message): void {
            if ($user->isAdmin() && $user->is_active && $losesAdmin()) {
                // Lock the admin rows so two simultaneous changes can't both pass this check
                $admins = User::activeAdmins()->orderBy('id')->lockForUpdate()->get(['id']);
                if ($admins->whereNotIn('id', [$user->id])->isEmpty()) {
                    throw ValidationException::withMessages(['account' => $message])->errorBag('userManagement');
                }
            }

            $action();
        }, attempts: 3);
    }

    private function endSessions(User $user): void
    {
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }
    }
}

<x-app-layout>
    <x-page-header title="Users" subtitle="Create sign-in accounts for your staff, change roles and passwords, and deactivate or remove accounts." />

@php
    $activeCount = $users->where('is_active', true)->count();
    $adminCount = $users->where('is_active', true)->where('role', 'admin')->count();
@endphp

<section class="grid grid-cols-1 lg:grid-cols-3 gap-4 lg:gap-8" aria-labelledby="users-heading">
    <div>
        <h2 id="users-heading" class="font-semibold t-text-heading">User management</h2>
        <p class="mt-1 text-sm t-text-muted">Create sign-in accounts for your staff, change their role or password, and deactivate or remove accounts that are no longer needed.</p>
        <dl class="mt-4 grid grid-cols-3 gap-2 text-center">
            <div class="t-card border rounded-lg px-2 py-2">
                <dt class="text-xs t-text-muted">Accounts</dt>
                <dd class="font-semibold t-text-heading tabular-nums">{{ $users->count() }}</dd>
            </div>
            <div class="t-card border rounded-lg px-2 py-2">
                <dt class="text-xs t-text-muted">Active</dt>
                <dd class="font-semibold t-text-heading tabular-nums">{{ $activeCount }}</dd>
            </div>
            <div class="t-card border rounded-lg px-2 py-2">
                <dt class="text-xs t-text-muted">Admins</dt>
                <dd class="font-semibold t-text-heading tabular-nums">{{ $adminCount }}</dd>
            </div>
        </dl>
        <ul class="mt-4 space-y-1 text-xs t-text-muted list-disc pl-4">
            <li><span class="font-medium">Admin</span>: full access, including settings, reports, and accounts.</li>
            <li><span class="font-medium">Staff</span>: sales, returns, and viewing inventory.</li>
            <li>Deactivated accounts can't sign in but keep their sales history.</li>
        </ul>
    </div>

    <x-card class="lg:col-span-2" :flush="true">
        <x-slot name="header">Accounts</x-slot>
        <x-slot name="actions">
            @can('create-user')
                <x-button size="sm" :href="route('register')">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
                    Create account
                </x-button>
            @endcan
        </x-slot>

        @if ($errors->userManagement->isNotEmpty())
            <div class="px-4 sm:px-6 py-3 border-b t-border t-tone-danger text-sm" role="alert">
                {{ $errors->userManagement->first() }}
            </div>
        @endif

        <ul class="divide-y t-border-light" role="list">
            @foreach ($users as $user)
                @php $isSelf = $user->is(auth()->user()); @endphp
                <li class="flex flex-col sm:flex-row sm:items-center gap-3 px-4 sm:px-6 py-4 {{ $user->is_active ? '' : 'opacity-70' }}">
                    <div class="flex items-center gap-3 min-w-0 flex-1">
                        <x-avatar :name="$user->name" />
                        <div class="min-w-0">
                            <p class="flex flex-wrap items-center gap-2">
                                <span class="font-medium t-text-heading truncate">{{ $user->name }}</span>
                                @if ($isSelf)
                                    <span class="text-xs t-text-muted">(You)</span>
                                @endif
                                <span class="t-tone-{{ $user->isAdmin() ? 'accent' : 'neutral' }} inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium">{{ \App\Models\User::ROLES[$user->role] ?? ucfirst($user->role) }}</span>
                                <x-status-badge :status="$user->is_active ? 'active' : 'inactive'" />
                            </p>
                            <p class="text-sm t-text-muted truncate">{{ $user->email }}</p>
                            <p class="text-xs t-text-muted">Added {{ $user->created_at?->format('M j, Y') ?? '—' }}</p>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-1 shrink-0">
                        @if ($isSelf)
                            <x-button variant="ghost" size="sm" :href="route('profile.edit')">My profile</x-button>
                        @else
                            <x-button variant="ghost" size="sm" :href="route('users.edit', $user)">Edit<span class="sr-only"> {{ $user->name }}</span></x-button>

                            <form action="{{ route('users.status', $user) }}" method="POST"
                                  @if ($user->is_active) onsubmit="return confirm('Deactivate {{ addslashes($user->name) }}? They will be signed out and can\'t sign in until reactivated.');" @endif>
                                @csrf
                                @method('PATCH')
                                @if ($user->is_active)
                                    <x-button type="submit" variant="ghost" size="sm" class="hover:text-[var(--color-danger)]!">Deactivate<span class="sr-only"> {{ $user->name }}</span></x-button>
                                @else
                                    <x-button type="submit" variant="ghost" size="sm" class="hover:text-[var(--color-success)]!">Reactivate<span class="sr-only"> {{ $user->name }}</span></x-button>
                                @endif
                            </form>

                            <form action="{{ route('users.destroy', $user) }}" method="POST"
                                  onsubmit="return confirm('Permanently remove the account for {{ addslashes($user->name) }}? This cannot be undone. Their past sales stay in the shop\'s history.');">
                                @csrf
                                @method('DELETE')
                                <x-button type="submit" variant="ghost" size="sm" class="text-[var(--color-danger)]! hover:bg-[var(--color-danger-bg)]!">Remove<span class="sr-only"> {{ $user->name }}</span></x-button>
                            </form>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    </x-card>
</section>

</x-app-layout>

<x-app-layout>
    <x-page-header title="Profile" subtitle="Your account details and password." />

    @php $section = 'grid grid-cols-1 lg:grid-cols-3 gap-4 lg:gap-8 py-6 sm:py-8 border-b t-border'; @endphp

    <!-- Account summary -->
    <x-card class="mb-2">
        <div class="flex flex-col sm:flex-row sm:items-center gap-4">
            <x-avatar :name="$user->name" size="lg" />
            <div class="min-w-0 flex-1">
                <div class="text-lg font-semibold t-text-heading truncate">{{ $user->name }}</div>
                <div class="text-sm t-text-muted truncate">{{ $user->email }}</div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="t-tone-accent inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium capitalize">{{ $user->role ?? 'staff' }}</span>
                <span class="text-xs t-text-muted">Member since {{ $user->created_at->copy()->setTimezone('Asia/Manila')->format('M Y') }}</span>
            </div>
        </div>
    </x-card>

    <section class="{{ $section }}" aria-labelledby="profile-info-heading">
        <div>
            <h2 id="profile-info-heading" class="font-semibold t-text-heading">Profile information</h2>
            <p class="mt-1 text-sm t-text-muted">Your name and the email you sign in with.</p>
        </div>
        <x-card class="lg:col-span-2">
            @include('profile.partials.update-profile-information-form')
        </x-card>
    </section>

    <section class="{{ $section }}" aria-labelledby="password-heading">
        <div>
            <h2 id="password-heading" class="font-semibold t-text-heading">Password</h2>
            <p class="mt-1 text-sm t-text-muted">Use a long, unique password to keep the shop's data safe.</p>
        </div>
        <x-card class="lg:col-span-2">
            @include('profile.partials.update-password-form')
        </x-card>
    </section>

    <section class="grid grid-cols-1 lg:grid-cols-3 gap-4 lg:gap-8 py-6 sm:py-8" aria-labelledby="delete-heading">
        <div>
            <h2 id="delete-heading" class="font-semibold t-danger">Delete account</h2>
            <p class="mt-1 text-sm t-text-muted">Permanently remove your account. This can't be undone.</p>
        </div>
        <x-card class="lg:col-span-2">
            @if ($canDeleteAccount)
                @include('profile.partials.delete-user-form')
            @else
                <p class="text-sm t-text-secondary">You are the only active admin. <a class="t-link" href="{{ route('register') }}">Create another admin</a> before deleting this account.</p>
            @endif
        </x-card>
    </section>
</x-app-layout>

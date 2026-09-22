<x-app-layout>
    <x-page-header title="Profile" subtitle="Manage your account details, password, and appearance.">
    </x-page-header>

    <div class="max-w-7xl space-y-6">
        <div class="p-4 sm:p-8 t-card border shadow sm:rounded-lg">
            <div class="max-w-xl">
                @include('profile.partials.update-profile-information-form')
            </div>
        </div>

        <div class="p-4 sm:p-8 t-card border shadow sm:rounded-lg">
            <div class="max-w-xl">
                @include('profile.partials.update-password-form')
            </div>
        </div>

        <div class="p-4 sm:p-8 t-card border shadow sm:rounded-lg">
            <div class="max-w-xl">
                @include('profile.partials.delete-user-form')
            </div>
        </div>
    </div>
</x-app-layout>

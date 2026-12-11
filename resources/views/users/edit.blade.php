<x-app-layout>
    <x-page-header :title="'Edit account: '.$user->name" :back="route('settings.index').'#users-heading'" back-label="Settings" />

    <x-card class="max-w-xl">
        <form method="POST" action="{{ route('users.update', $user) }}" class="space-y-5">
            @csrf
            @method('PATCH')

            @if ($errors->userManagement->isNotEmpty())
                <p class="text-sm t-danger" role="alert">{{ $errors->userManagement->first() }}</p>
            @endif

            <x-field label="Name" for="name" :required="true">
                <input id="name" class="t-input t-control" type="text" name="name" value="{{ old('name', $user->name) }}" maxlength="255" required autofocus>
            </x-field>

            <x-field label="Email" for="email" :required="true" hint="Used to sign in and for password recovery.">
                <input id="email" class="t-input t-control" type="email" name="email" value="{{ old('email', $user->email) }}" maxlength="255" required>
            </x-field>

            <x-field label="Role" for="role" :required="true" hint="Admins have full access. Staff can record sales and returns.">
                <select id="role" name="role" class="t-input t-control" required>
                    @foreach ($roles as $value => $label)
                        <option value="{{ $value }}" @selected(old('role', $user->role) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </x-field>

            <fieldset class="space-y-5 pt-5 border-t t-border">
                <legend class="sr-only">Reset password</legend>
                <div>
                    <p class="font-medium t-text-heading">Reset password</p>
                    <p class="text-sm t-text-muted">Leave blank to keep their current password. Setting a new one signs them out everywhere.</p>
                </div>

                <x-field label="New password" for="password">
                    <input id="password" class="t-input t-control" type="password" name="password" autocomplete="new-password">
                </x-field>

                <x-field label="Confirm new password" for="password_confirmation">
                    <input id="password_confirmation" class="t-input t-control" type="password" name="password_confirmation" autocomplete="new-password">
                </x-field>
            </fieldset>

            <div class="flex justify-end gap-3">
                <x-button variant="secondary" :href="route('settings.index').'#users-heading'">Cancel</x-button>
                <x-button type="submit">Save changes</x-button>
            </div>
        </form>
    </x-card>
</x-app-layout>

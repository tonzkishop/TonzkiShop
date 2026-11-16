<x-app-layout>
    <x-page-header title="Create account" :back="route('settings.index')" back-label="Settings" />

    <x-card class="max-w-xl">
        <form method="POST" action="{{ route('register.store') }}" class="space-y-5">
            @csrf

            <x-field label="Name" for="name" :required="true">
                <input id="name" class="t-input t-control" type="text" name="name" value="{{ old('name') }}" maxlength="255" required autofocus>
            </x-field>

            <x-field label="Email" for="email" :required="true" hint="Use an email this person can access for password recovery.">
                <input id="email" class="t-input t-control" type="email" name="email" value="{{ old('email') }}" maxlength="255" required>
            </x-field>

            <x-field label="Role" for="role" :required="true">
                <select id="role" name="role" class="t-input t-control" required>
                    @foreach ($roles as $value => $label)
                        <option value="{{ $value }}" @selected(old('role', 'staff') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </x-field>

            <x-field label="Password" for="password" :required="true">
                <input id="password" class="t-input t-control" type="password" name="password" required autocomplete="new-password">
            </x-field>

            <x-field label="Confirm password" for="password_confirmation" :required="true">
                <input id="password_confirmation" class="t-input t-control" type="password" name="password_confirmation" required autocomplete="new-password">
            </x-field>

            <div class="flex justify-end">
                <x-button type="submit">Create account</x-button>
            </div>
        </form>
    </x-card>
</x-app-layout>

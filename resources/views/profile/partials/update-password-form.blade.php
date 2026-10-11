{{-- Errors live in the "updatePassword" bag, so they're rendered explicitly rather than via x-field. --}}
<form method="post" action="{{ route('password.update') }}" class="space-y-5">
    @csrf
    @method('put')

    <x-field :label="__('Current password')" for="update_password_current_password">
        <input id="update_password_current_password" name="current_password" type="password" class="t-input t-control" autocomplete="current-password">
        <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-1.5" />
    </x-field>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
        <x-field :label="__('New password')" for="update_password_password">
            <input id="update_password_password" name="password" type="password" class="t-input t-control" autocomplete="new-password">
            <x-input-error :messages="$errors->updatePassword->get('password')" class="mt-1.5" />
        </x-field>

        <x-field :label="__('Confirm new password')" for="update_password_password_confirmation">
            <input id="update_password_password_confirmation" name="password_confirmation" type="password" class="t-input t-control" autocomplete="new-password">
            <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" class="mt-1.5" />
        </x-field>
    </div>

    <div class="flex items-center gap-4 pt-1">
        <x-button type="submit">{{ __('Update password') }}</x-button>

        @if (session('status') === 'password-updated')
            <p x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 2500)" class="inline-flex items-center gap-1.5 text-sm t-success" role="status">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                {{ __('Password updated') }}
            </p>
        @endif
    </div>
</form>

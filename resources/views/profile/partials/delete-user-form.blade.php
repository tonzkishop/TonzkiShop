<p class="mb-4 text-sm t-text-secondary">
    {{ __('Sales you recorded stay in the shop\'s history.') }}
</p>

<details @if ($errors->userDeletion->isNotEmpty()) open @endif>
    <summary class="t-btn t-btn-secondary cursor-pointer list-none">{{ __('Delete my account') }}</summary>

    <form method="POST" action="{{ route('profile.destroy') }}" class="mt-5 space-y-4">
        <x-input-error :messages="$errors->userDeletion->get('account')" />
        @csrf
        @method('DELETE')

        <x-field :label="__('Confirm your current password')" for="delete_account_password" :required="true">
            <input id="delete_account_password" name="password" type="password" class="t-input t-control" autocomplete="current-password" required>
            <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-1.5" />
        </x-field>

        <x-button type="submit" variant="danger">{{ __('Permanently delete account') }}</x-button>
    </form>
</details>

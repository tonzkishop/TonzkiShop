<div>
    <p class="text-sm t-text-secondary">
        {{ __('All of your account data will be permanently deleted. Sales you recorded stay in the shop\'s history.') }}
    </p>

    <x-button variant="danger" class="mt-4" x-data="" x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')">
        {{ __('Delete account') }}
    </x-button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6">
            @csrf
            @method('delete')

            <div class="flex items-start gap-4">
                <span class="t-tone-danger w-10 h-10 rounded-full flex items-center justify-center shrink-0" aria-hidden="true">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
                </span>
                <div class="flex-1">
                    <h2 class="text-lg font-semibold t-text-heading">
                        {{ __('Delete your account?') }}
                    </h2>
                    <p class="mt-1 text-sm t-text-secondary">
                        {{ __('This permanently deletes your account. Enter your password to confirm.') }}
                    </p>

                    <div class="mt-5">
                        <label for="password" class="sr-only">{{ __('Password') }}</label>
                        <input id="password" name="password" type="password" placeholder="{{ __('Password') }}" class="t-input t-control" autocomplete="current-password">
                        <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-1.5" />
                    </div>
                </div>
            </div>

            <div class="mt-6 flex flex-col-reverse sm:flex-row sm:justify-end gap-3">
                <x-button variant="secondary" x-on:click="$dispatch('close')">{{ __('Cancel') }}</x-button>
                <x-button type="submit" variant="danger">{{ __('Delete account') }}</x-button>
            </div>
        </form>
    </x-modal>
</div>

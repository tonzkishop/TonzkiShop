<form id="send-verification" method="post" action="{{ route('verification.send') }}">
    @csrf
</form>

<form method="post" action="{{ route('profile.update') }}" class="space-y-5">
    @csrf
    @method('patch')

    <x-field :label="__('Name')" for="name" :required="true">
        <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" class="t-input t-control" required autocomplete="name">
    </x-field>

    <x-field :label="__('Email')" for="email" :required="true">
        <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" class="t-input t-control" required autocomplete="username">

        @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
            <div class="mt-3 rounded-lg border px-3 py-2 text-sm t-warning-bg">
                {{ __('Your email address is unverified.') }}
                <button form="send-verification" class="underline font-medium">
                    {{ __('Re-send the verification email') }}
                </button>

                @if (session('status') === 'verification-link-sent')
                    <p class="mt-1 font-medium t-success">
                        {{ __('A new verification link has been sent to your email address.') }}
                    </p>
                @endif
            </div>
        @endif
    </x-field>

    <div class="flex items-center gap-4 pt-1">
        <x-button type="submit">{{ __('Save changes') }}</x-button>

        @if (session('status') === 'profile-updated')
            <p x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 2500)" class="inline-flex items-center gap-1.5 text-sm t-success" role="status">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                {{ __('Saved') }}
            </p>
        @endif
    </div>
</form>

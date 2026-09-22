<x-app-layout>
    <x-page-header title="Settings" subtitle="Configure system preferences" />

    <x-card>
        @if (session('success'))
            <div class="mb-6 p-4 t-success-bg border t-success rounded-lg text-sm flex items-center gap-2">
                <svg class="w-5 h-5 t-success shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                {{ session('success') }}
            </div>
        @endif

        <form method="POST" action="{{ route('settings.update') }}">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                
                <!-- Store Profile -->
                <div class="space-y-4 border t-border p-4 rounded-md">
                    <h3 class="text-lg font-medium t-text-heading">Store Profile</h3>
                    
                    <div>
                        <label for="store_name" class="block font-medium text-sm t-text-secondary">Store Name</label>
                        <input id="store_name" class="block mt-1 w-full t-input rounded-md shadow-sm" type="text" name="store_name" value="{{ old('store_name', $settings->store_name) }}" required autofocus />
                        <x-input-error :messages="$errors->get('store_name')" class="mt-2" />
                    </div>

                    <div>
                        <label for="business_email" class="block font-medium text-sm t-text-secondary">Business Email</label>
                        <input id="business_email" class="block mt-1 w-full t-input rounded-md shadow-sm" type="email" name="business_email" value="{{ old('business_email', $settings->business_email) }}" />
                        <x-input-error :messages="$errors->get('business_email')" class="mt-2" />
                    </div>

                    <div>
                        <label for="address" class="block font-medium text-sm t-text-secondary">Address</label>
                        <textarea id="address" name="address" rows="3" class="block mt-1 w-full t-input rounded-md shadow-sm">{{ old('address', $settings->address) }}</textarea>
                        <x-input-error :messages="$errors->get('address')" class="mt-2" />
                    </div>
                </div>

                <!-- General Settings -->
                <div class="space-y-4 border t-border p-4 rounded-md">
                    <h3 class="text-lg font-medium t-text-heading">General Settings</h3>
                    
                    <div>
                        <label for="currency" class="block font-medium text-sm t-text-secondary">Currency</label>
                        <select id="currency" name="currency" class="block mt-1 w-full t-input rounded-md shadow-sm">
                            <option value="USD" {{ old('currency', $settings->currency) == 'USD' ? 'selected' : '' }}>USD ($)</option>
                            <option value="EUR" {{ old('currency', $settings->currency) == 'EUR' ? 'selected' : '' }}>EUR (€)</option>
                            <option value="PHP" {{ old('currency', $settings->currency) == 'PHP' ? 'selected' : '' }}>PHP (₱)</option>
                        </select>
                        <x-input-error :messages="$errors->get('currency')" class="mt-2" />
                    </div>

                    <div>
                        <label for="timezone" class="block font-medium text-sm t-text-secondary">Timezone</label>
                        <select id="timezone" name="timezone" class="block mt-1 w-full t-input rounded-md shadow-sm">
                            <option value="UTC" {{ old('timezone', $settings->timezone) == 'UTC' ? 'selected' : '' }}>UTC</option>
                            <option value="America/New_York" {{ old('timezone', $settings->timezone) == 'America/New_York' ? 'selected' : '' }}>America/New_York</option>
                            <option value="Asia/Manila" {{ old('timezone', $settings->timezone) == 'Asia/Manila' ? 'selected' : '' }}>Asia/Manila</option>
                        </select>
                        <x-input-error :messages="$errors->get('timezone')" class="mt-2" />
                    </div>
                </div>

                <!-- Preferences -->
                <div class="space-y-4 border t-border p-4 rounded-md md:col-span-2">
                    <h3 class="text-lg font-medium t-text-heading">Preferences & Notifications</h3>
                    
                    <div class="flex items-center">
                        <input id="low_stock_alerts" type="checkbox" name="low_stock_alerts" value="1" {{ old('low_stock_alerts', $settings->low_stock_alerts) ? 'checked' : '' }} class="w-4 h-4 t-accent t-surface t-border rounded focus:ring-[var(--color-accent)]">
                        <label for="low_stock_alerts" class="ml-2 text-sm font-medium t-text-primary">Enable Low Stock Alerts</label>
                    </div>
                    
                    <div class="flex items-center">
                        <input id="weekly_sales_summary" type="checkbox" name="weekly_sales_summary" value="1" {{ old('weekly_sales_summary', $settings->weekly_sales_summary) ? 'checked' : '' }} class="w-4 h-4 t-accent t-surface t-border rounded focus:ring-[var(--color-accent)]">
                        <label for="weekly_sales_summary" class="ml-2 text-sm font-medium t-text-primary">Receive Weekly Sales Summary</label>
                    </div>
                    
                    <div class="flex items-center">
                        <input id="auto_archive_orders" type="checkbox" name="auto_archive_orders" value="1" {{ old('auto_archive_orders', $settings->auto_archive_orders) ? 'checked' : '' }} class="w-4 h-4 t-accent t-surface t-border rounded focus:ring-[var(--color-accent)]">
                        <label for="auto_archive_orders" class="ml-2 text-sm font-medium t-text-primary">Auto Archive Old Orders</label>
                    </div>
                </div>

            </div>

            <div class="flex items-center justify-end mt-6">
                <button type="submit" class="t-btn-accent px-4 py-2 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:opacity-90 focus:outline-none focus:ring-2 focus:ring-[var(--color-accent)] focus:ring-offset-2 transition ease-in-out duration-150">
                    {{ __('Save Settings') }}
                </button>
            </div>
        </form>
    </x-card>

    {{-- Appearance saves on click, so it lives outside the settings form. --}}
    <x-card class="mt-6">
        <x-slot name="header">Appearance</x-slot>

        <p class="text-sm t-text-secondary mb-6">
            Choose a display mode and accent color. Saved to your account automatically and applied across your devices.
        </p>

        <x-appearance-picker />
    </x-card>
</x-app-layout>

<x-app-layout>
    <x-page-header title="Settings" :subtitle="auth()->user()->can('manage-shop') ? 'Store details, regional preferences, and how the app looks.' : 'Your notification preferences and how the app looks.'">
        @can('create-user')
            <x-button :href="route('register')">Create account</x-button>
        @endcan
    </x-page-header>

    @php
        $section = 'grid grid-cols-1 lg:grid-cols-3 gap-4 lg:gap-8 py-6 sm:py-8 border-b t-border first:pt-0';
        $toggles = [
            'low_stock_alerts' => ['Low-stock alerts', 'Flag products that reach their low-stock level.'],
            'weekly_sales_summary' => ['Weekly sales summary', 'A recap of the week\'s sales and best sellers.'],
            'auto_archive_orders' => ['Auto-archive old orders', 'Tidy up completed orders after a while.'],
        ];
        if (auth()->user()->cannot('manage-shop')) {
            $toggles = [
                'low_stock_alerts' => ['Low-stock alerts', 'Show low-stock and out-of-stock notifications.'],
                'transaction_alerts' => ['Transaction alerts', 'Show notifications for your pending orders, returns, and exchanges.'],
            ];
        }
    @endphp

    <form method="POST" action="{{ route('settings.update') }}" x-data="{ dirty: false }" @input="dirty = true" @change="dirty = true">
        @csrf
        @method('PUT')

        @can('manage-shop')
        <!-- Store profile -->
        <section class="{{ $section }}" aria-labelledby="store-heading">
            <div>
                <h2 id="store-heading" class="font-semibold t-text-heading">Store profile</h2>
                <p class="mt-1 text-sm t-text-muted">Shown on receipts and around the app.</p>
            </div>
            <x-card class="lg:col-span-2">
                <div class="space-y-5">
                    <x-field label="Store name" for="store_name" :required="true">
                        <input id="store_name" type="text" name="store_name" value="{{ old('store_name', $settings->store_name) }}" class="t-input t-control" required>
                    </x-field>
                    <x-field label="Business email" for="business_email">
                        <input id="business_email" type="email" name="business_email" value="{{ old('business_email', $settings->business_email) }}" placeholder="hello@yourshop.com" class="t-input t-control">
                    </x-field>
                    <x-field label="Address" for="address">
                        <textarea id="address" name="address" rows="3" placeholder="Street, city, province" class="t-input t-control">{{ old('address', $settings->address) }}</textarea>
                    </x-field>
                </div>
            </x-card>
        </section>

        <!-- Regional -->
        <section class="{{ $section }}" aria-labelledby="regional-heading">
            <div>
                <h2 id="regional-heading" class="font-semibold t-text-heading">Regional</h2>
                <p class="mt-1 text-sm t-text-muted">Prices are in Philippine pesos (₱). Sales tax applies to every sale and receipt.</p>
            </div>
            <x-card class="lg:col-span-2">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <x-field label="Sales tax" for="tax_rate" hint="Added to every new sale. Past sales keep the rate they were charged.">
                        <div class="relative">
                            <input id="tax_rate" type="number" name="tax_rate" step="0.01" min="0" max="100"
                                   value="{{ old('tax_rate', rtrim(rtrim(number_format($settings->tax_rate * 100, 2, '.', ''), '0'), '.')) }}"
                                   class="t-input t-control tabular-nums pr-9" required>
                            <span class="pointer-events-none absolute inset-y-0 right-0 pr-3 flex items-center text-sm t-text-muted">%</span>
                        </div>
                    </x-field>
                    <x-field label="Timezone" for="timezone">
                        <select id="timezone" name="timezone" class="t-input t-control">
                            @foreach (['Asia/Manila' => 'Asia/Manila (PHT)', 'UTC' => 'UTC', 'America/New_York' => 'America/New_York (ET)'] as $tz => $label)
                                <option value="{{ $tz }}" @selected(old('timezone', $settings->timezone) === $tz)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </x-field>
                </div>
            </x-card>
        </section>

        @endcan

        <!-- Notifications -->
        <section class="{{ $section }}" aria-labelledby="prefs-heading">
            <div>
                <h2 id="prefs-heading" class="font-semibold t-text-heading">Preferences</h2>
                <p class="mt-1 text-sm t-text-muted">{{ auth()->user()->can('manage-shop') ? 'Store-wide options for every staff account.' : 'Notification options for your account only.' }}</p>
            </div>
            <x-card class="lg:col-span-2" :flush="true">
                @foreach ($toggles as $field => [$label, $hint])
                    <label for="{{ $field }}" class="flex items-center justify-between gap-4 px-4 sm:px-6 py-4 border-b t-border-light last:border-0 cursor-pointer">
                        <span>
                            <span class="block text-sm font-medium t-text-heading">{{ $label }}</span>
                            <span class="block text-sm t-text-muted">{{ $hint }}</span>
                        </span>
                        <input type="hidden" name="{{ $field }}" value="0">
                        <input id="{{ $field }}" type="checkbox" name="{{ $field }}" value="1" role="switch" class="t-switch" @checked(old($field, auth()->user()->can('manage-shop') ? $settings->{$field} : ($notificationPreferences[$field] ?? true)))>
                    </label>
                @endforeach
            </x-card>
        </section>

        <!-- Appearance (previews instantly, saved with the rest of the form) -->
        <section class="{{ $section }}" aria-labelledby="appearance-heading">
            <div>
                <h2 id="appearance-heading" class="font-semibold t-text-heading">Appearance</h2>
                <p class="mt-1 text-sm t-text-muted">Your own display mode and accent color. Saved to your account when you save settings.</p>
            </div>
            <x-card class="lg:col-span-2">
                <x-appearance-picker :instant="false" />
            </x-card>
        </section>

        <!-- Save bar -->
        <div class="py-4 mt-2 flex items-center justify-end gap-3">
            <span x-show="dirty" style="display: none;" class="mr-auto text-sm t-text-muted">You have unsaved changes</span>
            <x-button variant="secondary" :href="route('settings.index')" x-show="dirty" style="display: none;">Discard</x-button>
            <x-button type="submit">Save settings</x-button>
        </div>
    </form>
</x-app-layout>

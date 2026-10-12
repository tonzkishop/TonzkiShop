<x-app-layout>
    <x-page-header title="Settings" subtitle="Store details, regional preferences, and how the app looks." />

    @php
        $section = 'grid grid-cols-1 lg:grid-cols-3 gap-4 lg:gap-8 py-6 sm:py-8 border-b t-border first:pt-0';
        $toggles = [
            'low_stock_alerts' => ['Low-stock alerts', 'Flag products that reach their low-stock level.'],
            'weekly_sales_summary' => ['Weekly sales summary', 'A recap of the week\'s sales and best sellers.'],
            'auto_archive_orders' => ['Auto-archive old orders', 'Tidy up completed orders after a while.'],
        ];
    @endphp

    <form method="POST" action="{{ route('settings.update') }}" x-data="{ dirty: false }" @input="dirty = true" @change="dirty = true">
        @csrf
        @method('PUT')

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
                <p class="mt-1 text-sm t-text-muted">Currency and sales tax apply to every price, sale, and receipt.</p>
            </div>
            <x-card class="lg:col-span-2">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <x-field label="Currency" for="currency">
                        <select id="currency" name="currency" class="t-input t-control">
                            @foreach (['PHP' => 'Philippine peso (₱)', 'USD' => 'US dollar ($)', 'EUR' => 'Euro (€)'] as $code => $label)
                                <option value="{{ $code }}" @selected(old('currency', $settings->currency) === $code)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </x-field>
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

        <!-- Notifications -->
        <section class="{{ $section }}" aria-labelledby="prefs-heading">
            <div>
                <h2 id="prefs-heading" class="font-semibold t-text-heading">Preferences</h2>
                <p class="mt-1 text-sm t-text-muted">Store-wide options for every staff account.</p>
            </div>
            <x-card class="lg:col-span-2" :flush="true">
                @foreach ($toggles as $field => [$label, $hint])
                    <label for="{{ $field }}" class="flex items-center justify-between gap-4 px-4 sm:px-6 py-4 border-b t-border-light last:border-0 cursor-pointer">
                        <span>
                            <span class="block text-sm font-medium t-text-heading">{{ $label }}</span>
                            <span class="block text-sm t-text-muted">{{ $hint }}</span>
                        </span>
                        <input id="{{ $field }}" type="checkbox" name="{{ $field }}" value="1" role="switch" class="t-switch" @checked(old($field, $settings->{$field}))>
                    </label>
                @endforeach
            </x-card>
        </section>

        <!-- Save bar -->
        <div class="sticky bottom-0 z-10 -mx-4 sm:-mx-6 lg:-mx-8 px-4 sm:px-6 lg:px-8 py-4 mt-2 border-t t-border flex items-center justify-end gap-3"
             style="background-color: color-mix(in srgb, var(--color-bg-body) 88%, transparent); backdrop-filter: blur(6px);">
            <span x-show="dirty" style="display: none;" class="mr-auto text-sm t-text-muted">You have unsaved changes</span>
            <x-button variant="secondary" :href="route('settings.index')" x-show="dirty" style="display: none;">Discard</x-button>
            <x-button type="submit">Save settings</x-button>
        </div>
    </form>

    <!-- Appearance (saves instantly, so it lives outside the form) -->
    <section class="grid grid-cols-1 lg:grid-cols-3 gap-4 lg:gap-8 py-6 sm:py-8" aria-labelledby="appearance-heading">
        <div>
            <h2 id="appearance-heading" class="font-semibold t-text-heading">Appearance</h2>
            <p class="mt-1 text-sm t-text-muted">Your own display mode and accent color. Saved to your account automatically.</p>
        </div>
        <x-card class="lg:col-span-2">
            <x-appearance-picker />
        </x-card>
    </section>
</x-app-layout>

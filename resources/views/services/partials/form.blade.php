{{-- Shared service form for create and edit. $service is null when creating. --}}
@php
    $editing = isset($service);
    $value = fn (string $field, $default = '') => old($field, $editing ? $service->{$field} : $default);
    $status = old('status', $editing ? ($service->is_active ? 'active' : 'inactive') : 'active');
@endphp

<div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6"
     x-data="{ price: {{ (float) $value('price', 0) }}, commission: {{ (float) $value('default_commission', 0) }} }">
    <div class="lg:col-span-2 space-y-4 sm:space-y-6">
        <x-card title="Service details" description="Shown on receipts and on the public website.">
            <div class="space-y-5">
                <x-field label="Service name" for="name" :required="true">
                    <input type="text" name="name" id="name" value="{{ $value('name') }}" placeholder="e.g. Oil change" class="t-input t-control" required autocomplete="off">
                </x-field>
                <x-field label="Description" for="description" hint="What's included. Customers see this on the website.">
                    <textarea name="description" id="description" rows="3" placeholder="e.g. Drain and refill engine oil, check the oil filter." class="t-input t-control">{{ $value('description') }}</textarea>
                </x-field>
            </div>
        </x-card>

        <x-card title="Price and commission" description="Both can be changed per job when recording a sale.">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <x-field label="Labor price" for="price" :required="true">
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 pl-3 flex items-center text-sm t-text-muted">@currency</span>
                        <input type="number" step="0.01" min="0" name="price" id="price" value="{{ $value('price', '0.00') }}" x-model.number="price" class="t-input t-control t-control-icon tabular-nums" required>
                    </div>
                </x-field>
                <x-field label="Default commission" for="default_commission" :required="true" hint="Paid to the commission employee who does the job.">
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 pl-3 flex items-center text-sm t-text-muted">@currency</span>
                        <input type="number" step="0.01" min="0" name="default_commission" id="default_commission" value="{{ $value('default_commission', '0.00') }}" x-model.number="commission" class="t-input t-control t-control-icon tabular-nums" required>
                    </div>
                </x-field>
            </div>
            <p class="mt-4 text-sm t-text-muted" aria-live="polite">
                The shop keeps <span class="font-semibold t-text-heading" x-text="'@currency' + Math.max(price - commission, 0).toFixed(2)"></span>
                per job <span x-show="price > 0" x-text="'(' + Math.round(Math.max(price - commission, 0) / price * 100) + '%)'"></span>
                <span x-show="commission > price" class="t-danger font-medium">— commission is higher than the price</span>
            </p>
        </x-card>
    </div>

    <x-card title="Status">
        <x-field label="Availability" for="status" hint="Inactive services are hidden from New Sale and the website.">
            <select name="status" id="status" class="t-input t-control">
                <option value="active" @selected($status === 'active')>Offered</option>
                <option value="inactive" @selected($status === 'inactive')>Not offered</option>
            </select>
        </x-field>
    </x-card>
</div>

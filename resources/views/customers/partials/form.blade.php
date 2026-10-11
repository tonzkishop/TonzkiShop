{{-- Shared customer form for create and edit. $customer is null when creating. --}}
@php
    $editing = isset($customer);
    $value = fn (string $field, $default = '') => old($field, $editing ? $customer->{$field} : $default);
    $status = old('status', $editing ? ($customer->is_active ? 'active' : 'inactive') : 'active');
@endphp

<div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6">
    <x-card class="lg:col-span-2" title="Customer details" description="Only the name is required.">
        <div class="space-y-5">
            <x-field label="Full name" for="name" :required="true">
                <input type="text" name="name" id="name" value="{{ $value('name') }}" placeholder="e.g. Juan Dela Cruz" class="t-input t-control" required autocomplete="off">
            </x-field>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <x-field label="Email" for="email">
                    <input type="email" name="email" id="email" value="{{ $value('email') }}" placeholder="customer@example.com" class="t-input t-control" autocomplete="off">
                </x-field>
                <x-field label="Phone" for="phone">
                    <input type="tel" name="phone" id="phone" value="{{ $value('phone') }}" placeholder="e.g. 0917 123 4567" class="t-input t-control" autocomplete="off">
                </x-field>
            </div>

            <x-field label="Address" for="address">
                <textarea name="address" id="address" rows="3" placeholder="Street, city, province" class="t-input t-control">{{ $value('address') }}</textarea>
            </x-field>
        </div>
    </x-card>

    <x-card title="Status">
        <x-field label="Account" for="status" hint="Inactive customers are hidden from the directory and new sales.">
            <select name="status" id="status" class="t-input t-control">
                <option value="active" @selected($status === 'active')>Active</option>
                <option value="inactive" @selected($status === 'inactive')>Inactive</option>
            </select>
        </x-field>
    </x-card>
</div>

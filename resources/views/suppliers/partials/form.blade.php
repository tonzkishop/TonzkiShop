{{-- Shared supplier form for create and edit. $supplier is null when creating. --}}
@php
    $editing = isset($supplier);
    $value = fn (string $field, $default = '') => old($field, $editing ? $supplier->{$field} : $default);
    $status = old('status', $editing ? ($supplier->is_active ? 'active' : 'inactive') : 'active');
@endphp

<div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6">
    <div class="lg:col-span-2 space-y-4 sm:space-y-6">
        <x-card title="Supplier details" description="Only the name is required.">
            <div class="space-y-5">
                <x-field label="Supplier name" for="name" :required="true">
                    <input type="text" name="name" id="name" value="{{ $value('name') }}" placeholder="e.g. Metro Moto Parts Trading" class="t-input t-control" required autocomplete="off">
                </x-field>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <x-field label="Contact person" for="contact_person">
                        <input type="text" name="contact_person" id="contact_person" value="{{ $value('contact_person') }}" placeholder="Who you usually talk to" class="t-input t-control" autocomplete="off">
                    </x-field>
                    <x-field label="Phone" for="phone">
                        <input type="tel" name="phone" id="phone" value="{{ $value('phone') }}" placeholder="e.g. (02) 8123 4567" class="t-input t-control" autocomplete="off">
                    </x-field>
                </div>

                <x-field label="Email" for="email">
                    <input type="email" name="email" id="email" value="{{ $value('email') }}" placeholder="orders@supplier.com" class="t-input t-control" autocomplete="off">
                </x-field>

                <x-field label="Address" for="address">
                    <textarea name="address" id="address" rows="2" placeholder="Warehouse or office address" class="t-input t-control">{{ $value('address') }}</textarea>
                </x-field>
            </div>
        </x-card>

        <x-card title="Notes" description="Lead times, payment terms, brands they carry…">
            <label for="notes" class="sr-only">Notes</label>
            <textarea name="notes" id="notes" rows="4" placeholder="e.g. Delivers Tuesdays, 30-day terms, carries Yamaha and Honda OEM." class="t-input t-control">{{ $value('notes') }}</textarea>
            @error('notes') <p class="mt-1.5 text-sm t-danger">{{ $message }}</p> @enderror
        </x-card>
    </div>

    <x-card title="Status">
        <x-field label="Account" for="status" hint="Inactive suppliers are hidden from the list.">
            <select name="status" id="status" class="t-input t-control">
                <option value="active" @selected($status === 'active')>Active</option>
                <option value="inactive" @selected($status === 'inactive')>Inactive</option>
            </select>
        </x-field>
    </x-card>
</div>

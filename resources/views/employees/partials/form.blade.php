{{-- Shared employee form for create and edit. $employee is null when creating. --}}
@php
    $editing = isset($employee);
    $value = fn (string $field, $default = '') => old($field, $editing ? $employee->{$field} : $default);
    $status = old('status', $editing ? ($employee->is_active ? 'active' : 'inactive') : 'active');
    $payType = old('pay_type', $editing ? $employee->pay_type : 'fixed');
    $hiredAt = old('hired_at', $editing ? $employee->hired_at?->format('Y-m-d') : '');
@endphp

<div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6" x-data="{ payType: @js($payType) }">
    <div class="lg:col-span-2 space-y-4 sm:space-y-6">
        <x-card title="Employee details" description="Only the name is required.">
            <div class="space-y-5">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <x-field label="Full name" for="name" :required="true">
                        <input type="text" name="name" id="name" value="{{ $value('name') }}" placeholder="e.g. Mark Reyes" class="t-input t-control" required autocomplete="off">
                    </x-field>
                    <x-field label="Position" for="position">
                        <input type="text" name="position" id="position" value="{{ $value('position') }}" placeholder="e.g. Mechanic, Cashier" class="t-input t-control" list="position_options" autocomplete="off">
                        <datalist id="position_options">
                            <option value="Mechanic"><option value="Senior Mechanic"><option value="Cashier"><option value="Helper"><option value="Manager">
                        </datalist>
                    </x-field>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <x-field label="Phone" for="phone">
                        <input type="tel" name="phone" id="phone" value="{{ $value('phone') }}" placeholder="e.g. 0917 123 4567" class="t-input t-control" autocomplete="off">
                    </x-field>
                    <x-field label="Email" for="email">
                        <input type="email" name="email" id="email" value="{{ $value('email') }}" placeholder="name@example.com" class="t-input t-control" autocomplete="off">
                    </x-field>
                </div>

                <x-field label="Date hired" for="hired_at" class="sm:w-1/2">
                    <input type="date" name="hired_at" id="hired_at" value="{{ $hiredAt }}" class="t-input t-control">
                </x-field>
            </div>
        </x-card>

        <x-card title="Pay" description="Fixed employees get a set salary; commission employees earn the commission entered on each job they do.">
            <fieldset>
                <legend class="sr-only">Pay type</legend>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @foreach (\App\Models\Employee::PAY_TYPES as $type => $label)
                        <label class="flex items-start gap-3 rounded-lg border p-4 cursor-pointer transition-colors"
                               :class="payType === @js($type) ? 'border-[var(--color-accent)] bg-[var(--color-accent-light)]' : 't-border hover:bg-[var(--color-bg-hover)]'">
                            <input type="radio" name="pay_type" value="{{ $type }}" x-model="payType" class="mt-0.5 accent-[var(--color-accent)]" @checked($payType === $type)>
                            <span>
                                <span class="block text-sm font-medium t-text-heading">{{ $label }}</span>
                                <span class="block text-xs t-text-muted mt-0.5">
                                    {{ $type === 'fixed' ? 'A salary you set, paid per day, week, or month.' : 'Paid per job — the amount is entered when recording the service.' }}
                                </span>
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('pay_type') <p class="mt-1.5 text-sm t-danger">{{ $message }}</p> @enderror
            </fieldset>

            <div x-show="payType === 'fixed'" x-transition class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-5" @if ($payType !== 'fixed') style="display: none;" @endif>
                <x-field label="Salary amount" for="salary" :required="true">
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 pl-3 flex items-center text-sm t-text-muted">@currency</span>
                        <input type="number" step="0.01" min="0" name="salary" id="salary" value="{{ $value('salary') }}" placeholder="0.00" class="t-input t-control t-control-icon tabular-nums" x-bind:disabled="payType !== 'fixed'">
                    </div>
                </x-field>
                <x-field label="Paid" for="pay_frequency" :required="true">
                    <select name="pay_frequency" id="pay_frequency" class="t-input t-control" x-bind:disabled="payType !== 'fixed'">
                        @foreach (\App\Models\Employee::PAY_FREQUENCIES as $frequency => $label)
                            <option value="{{ $frequency }}" @selected($value('pay_frequency', 'monthly') === $frequency)>{{ ucfirst($label) }}</option>
                        @endforeach
                    </select>
                </x-field>
            </div>

            <div x-show="payType === 'commission'" x-transition class="mt-5 rounded-lg border px-4 py-3 text-sm t-tone-accent border-transparent" @if ($payType !== 'commission') style="display: none;" @endif>
                Commission is set per job: each service has a default commission you choose in
                <a href="{{ route('services.index') }}" class="font-semibold underline">Services</a>, and it can be changed when recording a sale.
            </div>
        </x-card>
    </div>

    <x-card title="Status">
        <x-field label="Employment" for="status" hint="Inactive employees can't be assigned new jobs. Their past work is kept.">
            <select name="status" id="status" class="t-input t-control">
                <option value="active" @selected($status === 'active')>Active</option>
                <option value="inactive" @selected($status === 'inactive')>Inactive</option>
            </select>
        </x-field>
    </x-card>
</div>

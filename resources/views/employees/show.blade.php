<x-app-layout>
    @php
        $isRemoved = $employee->removed_at !== null;
        $backUrl = $isRemoved
            ? route('employees.payroll', ['from' => $from->toDateString(), 'to' => $to->toDateString()])
            : route('employees.index', $employee->is_active ? [] : ['status' => 'inactive']);
    @endphp
    <x-page-header :title="$employee->name" :subtitle="($employee->position ?? 'Employee').($employee->hired_at ? ' · since '.$employee->hired_at->format('F Y') : '')" :back="$backUrl" :back-label="$isRemoved ? 'Payroll' : 'Employees'">
        @unless ($isRemoved)
            <x-button variant="secondary" :href="route('employees.edit', $employee)">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                Edit
            </x-button>
        @endunless
    </x-page-header>

    @if (! $isRemoved && ! $employee->is_active)
        <x-inactive-notice :action="route('employees.reactivate', $employee)" description="This employee is hidden from the team list and can't be assigned to new jobs. Past jobs and pay are kept." />
    @endif

    @include('employees.partials.period', ['action' => route('employees.show', $employee)])

    @if ($pay)
        @php
            $hasFixedPay = in_array('fixed', $pay['pay_types'], true);
            $historyUnknown = $pay['history_unknown'];
            if ($hasFixedPay) {
                $monthlyHistoryUnknown = $monthlyPay['history_unknown'] ?? false;
                $workLabel = $monthlyHistoryUnknown ? 'Known salary for this month' : 'Salary for this month';
                $workValue = $monthlyHistoryUnknown && ! $salaryThisMonth ? 'Unavailable' : \App\Support\Money::format($salaryThisMonth);
                $workDescription = $month->format('F Y').' · after absence deductions';
                if ($monthlyHistoryUnknown) {
                    $workDescription .= '. Fixed-pay history is incomplete for this month.';
                }
            } else {
                $workLabel = 'Labor billed';
                $workValue = \App\Support\Money::format($pay['labor']);
                $workDescription = 'charged to customers';
            }
        @endphp
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-6 mb-4 sm:mb-6">
            <x-stat-card :label="$historyUnknown ? 'Known pay for this period' : 'Pay for this period'" :value="$historyUnknown && $pay['total'] == 0 ? 'Unavailable' : \App\Support\Money::format($pay['total'])" tone="accent">
                <x-slot name="icon"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" /></svg></x-slot>
                @if ($hasFixedPay && $pay['fixed'] > 0)
                    @money($pay['fixed']) fixed pay.
                @endif
                @if (in_array('commission', $pay['pay_types'], true) || $pay['commission'] > 0)
                    @money($pay['commission']) commission earned.
                @endif
                @if ($historyUnknown)
                    Fixed-pay history is incomplete for these dates.
                @endif
            </x-stat-card>
            <x-stat-card :label="$hasFixedPay ? 'Days absent' : 'Jobs done'" :value="number_format($hasFixedPay ? $absences->count() : $jobs->count())" tone="success">
                <x-slot name="icon"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" /></svg></x-slot>
                {{ $hasFixedPay ? 'recorded in the selected period' : 'on completed sales' }}
            </x-stat-card>
            <x-stat-card :label="$workLabel" :value="$workValue" tone="neutral">
                <x-slot name="icon"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg></x-slot>
                {{ $workDescription }}
            </x-stat-card>
        </div>
    @else
        <p class="mb-4 text-sm t-text-muted">No payroll record for this employee in the selected period.</p>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6">
        <div class="space-y-4 sm:space-y-6">
            <x-card title="Details">
                <div class="flex items-center gap-3 mb-5">
                    <x-avatar :name="$employee->name" size="lg" />
                    <div class="min-w-0">
                        <div class="font-semibold t-text-heading truncate">{{ $employee->name }}</div>
                        <x-status-badge :status="$isRemoved ? 'Removed' : ($employee->is_active ? 'Active' : 'Inactive')" class="mt-1" />
                    </div>
                </div>
                <dl class="space-y-4 text-sm">
                    <div>
                        <dt class="text-xs t-text-muted">Latest pay terms</dt>
                        <dd class="mt-0.5 t-text-heading">{{ $employee->pay_label }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs t-text-muted">Phone</dt>
                        <dd class="mt-0.5">
                            @if ($employee->phone)
                                <a href="tel:{{ $employee->phone }}" class="t-link">{{ $employee->phone }}</a>
                            @else
                                <span class="t-text-muted">Not provided</span>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs t-text-muted">Email</dt>
                        <dd class="mt-0.5">
                            @if ($employee->email)
                                <a href="mailto:{{ $employee->email }}" class="t-link break-all">{{ $employee->email }}</a>
                            @else
                                <span class="t-text-muted">Not provided</span>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs t-text-muted">Date hired</dt>
                        <dd class="mt-0.5 t-text-heading">{{ $employee->hired_at?->format('M j, Y') ?? '—' }}</dd>
                    </div>
                </dl>
            </x-card>

            @if ((! $employee->isCommission() && ! $isRemoved) || $absences->isNotEmpty())
                <x-card title="Attendance">
                    @if (($pay['absence_deduction'] ?? 0) > 0)
                        <p class="mb-3 text-sm t-text-muted">Deducted from pay this period: @money($pay['absence_deduction'])</p>
                    @endif
                    @if (! $employee->isCommission() && ! $isRemoved)
                        <form action="{{ route('employees.absences.store', $employee) }}" method="POST" class="space-y-3">
                            @csrf
                            <x-field label="Absence date" for="absent_on" :required="true">
                                <input type="date" name="absent_on" id="absent_on" value="{{ old('absent_on', now('Asia/Manila')->toDateString()) }}" max="{{ now('Asia/Manila')->toDateString() }}" class="t-input t-control" required>
                            </x-field>
                            <x-button type="submit" variant="secondary" size="sm">Mark absent</x-button>
                        </form>
                    @endif
                    @forelse ($absences as $absence)
                        <div class="mt-3 flex flex-wrap items-center justify-between gap-2 text-sm">
                            <span>{{ $absence->absent_on->format('M j, Y') }} · Absent</span>
                            @unless ($isRemoved)
                                <form action="{{ route('employees.absences.destroy', $employee) }}" method="POST">
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="absent_on" value="{{ $absence->absent_on->toDateString() }}">
                                    <x-button type="submit" variant="ghost" size="sm" :aria-label="'Clear absence on '.$absence->absent_on->format('M j, Y')">Clear</x-button>
                                </form>
                            @endunless
                        </div>
                    @empty
                        <p class="mt-3 text-sm t-text-muted">No absences in this period.</p>
                    @endforelse
                </x-card>
            @endif

            @if ($employee->is_active && ! $isRemoved)
                <x-card>
                    <form action="{{ route('employees.destroy', $employee) }}" method="POST" onsubmit="return confirm('Deactivate {{ addslashes($employee->name) }}? Their past jobs are kept.');">
                        @csrf
                        @method('DELETE')
                        <div class="text-sm font-medium t-text-heading">Deactivate employee</div>
                        <p class="mt-1 text-sm t-text-muted">They won't be assignable to new jobs. Past jobs and pay records stay.</p>
                        <x-button type="submit" variant="secondary" size="sm" class="mt-3 hover:text-[var(--color-danger)]!">Deactivate</x-button>
                    </form>
                </x-card>
            @endif
        </div>

        <x-card class="lg:col-span-2" title="Jobs in this period" :flush="true">
            @if ($jobs->isEmpty())
                <x-empty-state title="No jobs in this period" description="Services assigned to {{ $employee->name }} on completed sales will appear here." />
            @else
                <div class="overflow-x-auto">
                    <table class="t-table t-stack-table">
                        <thead>
                            <tr>
                                <th scope="col">Service</th>
                                <th scope="col">Order</th>
                                <th scope="col">Date</th>
                                <th scope="col" class="t-num">Charged</th>
                                <th scope="col" class="t-num">Job commission</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($jobs as $job)
                                <tr>
                                    <td data-label="Service" class="t-text-heading font-medium">{{ $job->name }}</td>
                                    <td data-label="Order"><a href="{{ route('sales.show', $job->sale) }}" class="t-link">{{ $job->sale->order_number }}</a></td>
                                    <td data-label="Date" class="whitespace-nowrap">{{ $job->sale->created_at->copy()->setTimezone('Asia/Manila')->format('M j, Y') }}</td>
                                    <td data-label="Charged" class="t-num whitespace-nowrap">@money($job->subtotal)</td>
                                    <td data-label="Job commission" class="t-num font-semibold t-text-heading whitespace-nowrap">@money($job->commission)</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>
    </div>
</x-app-layout>

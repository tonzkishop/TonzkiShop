<x-app-layout>
    <x-page-header title="Employees" subtitle="Your team, their roles, and how they're paid.">
        <x-button :href="route('employees.create')">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
            Add employee
        </x-button>
    </x-page-header>

    @include('employees.partials.tabs')

    @include('employees.partials.period', ['action' => route('employees.payroll')])

    @php $hasUnknownHistory = $rows->contains('history_unknown', true); @endphp
    @if ($hasUnknownHistory)
        <p class="mb-4 text-sm t-text-muted">Fixed-pay history is incomplete for some employees in this period. The totals include only known amounts.</p>
    @endif
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-6 mb-4 sm:mb-6">
        <x-stat-card :label="$hasUnknownHistory ? 'Known total pay' : 'Total pay'" :value="\App\Support\Money::format($totals['total'])" tone="accent">
            <x-slot name="icon"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" /></svg></x-slot>
            {{ $from->format('M j') }} – {{ $to->format('M j, Y') }}
        </x-stat-card>
        <x-stat-card label="Commissions" :value="\App\Support\Money::format($totals['commission'])" tone="success">
            <x-slot name="icon"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17L17.25 21A2.652 2.652 0 0021 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 11-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 004.486-6.336l-3.276 3.277a3.004 3.004 0 01-2.25-2.25l3.276-3.276a4.5 4.5 0 00-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085" /></svg></x-slot>
            from {{ number_format($totals['jobs']) }} {{ Str::plural('job', $totals['jobs']) }}
        </x-stat-card>
        <x-stat-card :label="$hasUnknownHistory ? 'Known fixed salaries' : 'Fixed salaries'" :value="\App\Support\Money::format($totals['fixed'])" tone="neutral">
            <x-slot name="icon"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg></x-slot>
            prorated to these dates
        </x-stat-card>
    </div>

    <x-card title="Pay by employee" :flush="true">
        @if ($rows->isEmpty())
            <x-empty-state title="No payroll for this period" description="Choose another date range to see employee pay." />
        @else
            <div class="overflow-x-auto">
                <table class="t-table t-stack-table">
                    <thead>
                        <tr>
                            <th scope="col">Employee</th>
                            <th scope="col">Pay type</th>
                            <th scope="col" class="t-num">Jobs</th>
                            <th scope="col" class="t-num">Absences</th>
                            <th scope="col" class="t-num">Labor billed</th>
                            <th scope="col" class="t-num">Commission</th>
                            <th scope="col" class="t-num">Fixed pay</th>
                            <th scope="col" class="t-num">Total pay</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            @php
                                $employee = $row['employee'];
                                $hasFixedPay = in_array('fixed', $row['pay_types'], true);
                            @endphp
                            <tr>
                                <td data-label="Employee">
                                    <a href="{{ route('employees.show', ['employee' => $employee, 'from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d')]) }}" class="flex items-center gap-3 group">
                                        <x-avatar :name="$employee->name" size="sm" />
                                        <span class="min-w-0 text-left">
                                            <span class="block font-medium t-text-heading group-hover:text-[var(--color-accent)]">{{ $employee->name }}</span>
                                            <span class="block text-xs t-text-muted">{{ $employee->position ?? '—' }}{{ $employee->removed_at ? ' · removed' : ($employee->is_active ? '' : ' · inactive') }}</span>
                                        </span>
                                    </a>
                                </td>
                                <td data-label="Pay type">
                                    @forelse ($row['pay_types'] as $type)
                                        <span class="{{ $type === 'commission' ? 't-tone-accent' : 't-tone-neutral' }} inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium whitespace-nowrap">{{ ucfirst($type) }}</span>
                                    @empty
                                        —
                                    @endforelse
                                </td>
                                <td data-label="Jobs" class="t-num">{{ $row['jobs'] }}</td>
                                <td data-label="Absences" class="t-num">
                                    {{ $hasFixedPay && (! $row['history_unknown'] || $row['absences']) ? $row['absences'] : '—' }}
                                    @if ($row['absence_deduction'] > 0)
                                        <div class="text-xs t-text-muted whitespace-nowrap">−@money($row['absence_deduction'])</div>
                                    @endif
                                </td>
                                <td data-label="Labor billed" class="t-num whitespace-nowrap">{{ $row['labor'] == 0 ? '—' : \App\Support\Money::format($row['labor']) }}</td>
                                <td data-label="Commission" class="t-num whitespace-nowrap">
                                    {{ $row['commission'] == 0 ? '—' : \App\Support\Money::format($row['commission']) }}
                                </td>
                                <td data-label="Fixed pay" class="t-num whitespace-nowrap">
                                    @if ($row['history_unknown'])
                                        {{ $row['fixed'] > 0 ? \App\Support\Money::format($row['fixed']).' known' : 'Unavailable' }}
                                        <div class="text-xs t-text-muted">Incomplete history</div>
                                    @else
                                        {{ $hasFixedPay ? \App\Support\Money::format($row['fixed']) : '—' }}
                                    @endif
                                </td>
                                <td data-label="Total pay" class="t-num font-semibold t-text-heading whitespace-nowrap">
                                    @if ($row['history_unknown'])
                                        {{ $row['total'] > 0 ? \App\Support\Money::format($row['total']).' known' : 'Unavailable' }}
                                    @else
                                        @money($row['total'])
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <x-slot name="footer">
            <p class="text-xs t-text-muted">
                Commission is earned on jobs completed while the employee was paid on commission.
                Fixed pay covers eligible dates at the rate in effect each day. Each recorded absence deducts that day's share of pay.
            </p>
        </x-slot>
    </x-card>
</x-app-layout>

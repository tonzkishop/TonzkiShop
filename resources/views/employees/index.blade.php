<x-app-layout>
    <x-page-header title="Employees" subtitle="Your team, their roles, and how they're paid.">
        <x-button :href="route('employees.create')">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
            Add employee
        </x-button>
    </x-page-header>

    @include('employees.partials.tabs')

    <x-card :flush="true">
        <!-- Toolbar -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 px-4 sm:px-6 py-4 border-b t-border">
            <form action="{{ route('employees.index') }}" method="GET" class="relative flex-1 max-w-md" role="search">
                <span class="pointer-events-none absolute inset-y-0 left-0 pl-3 flex items-center t-text-muted">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                </span>
                <label for="employee_search" class="sr-only">Search employees</label>
                <input id="employee_search" type="search" name="search" value="{{ request('search') }}" placeholder="Name, position, or phone…" class="t-input t-control t-control-icon">
                @if ($status === 'inactive')
                    <input type="hidden" name="status" value="inactive">
                @endif
            </form>
            <div class="flex flex-wrap items-center gap-3 text-sm t-text-muted">
                @if (request('search'))
                    <a href="{{ route('employees.index', array_filter(['status' => $status === 'inactive' ? 'inactive' : null])) }}" class="font-medium t-link">Clear search</a>
                @endif
                <x-status-switch route="employees.index" :status="$status" :counts="$counts" label="Employee status" />
            </div>
        </div>

        @if ($employees->isEmpty())
            @if (request('search'))
                <x-empty-state title="No employees match" description="Try a different name, position, or phone number.">
                    <x-button variant="secondary" size="sm" :href="route('employees.index', array_filter(['status' => $status === 'inactive' ? 'inactive' : null]))">Clear search</x-button>
                </x-empty-state>
            @elseif ($status === 'inactive')
                <x-empty-state title="No inactive employees" description="Employees you deactivate show up here, so you can bring them back later." />
            @else
                <x-empty-state title="No employees yet" description="Add your mechanics and staff to assign jobs and track pay.">
                    <x-button size="sm" :href="route('employees.create')">Add employee</x-button>
                </x-empty-state>
            @endif
        @else
            <div class="overflow-x-auto">
                <table class="t-table t-stack-table">
                    <thead>
                        <tr>
                            <th scope="col">Employee</th>
                            <th scope="col">Phone</th>
                            <th scope="col">Pay</th>
                            <th scope="col"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($employees as $employee)
                            <tr>
                                <td data-label="Employee">
                                    <a href="{{ route('employees.show', $employee) }}" class="flex items-center gap-3 group">
                                        <x-avatar :name="$employee->name" />
                                        <span class="min-w-0 text-left">
                                            <span class="block font-medium t-text-heading group-hover:text-[var(--color-accent)] transition-colors">{{ $employee->name }}</span>
                                            <span class="block text-xs t-text-muted truncate">{{ $employee->position ?? 'No position set' }}</span>
                                        </span>
                                    </a>
                                </td>
                                <td data-label="Phone" class="whitespace-nowrap">
                                    @if ($employee->phone)
                                        <a href="tel:{{ $employee->phone }}" class="hover:text-[var(--color-accent)]">{{ $employee->phone }}</a>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td data-label="Pay">
                                    <span class="{{ $employee->isCommission() ? 't-tone-accent' : 't-tone-neutral' }} inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium whitespace-nowrap">
                                        {{ $employee->isCommission() ? 'Commission' : 'Fixed' }}
                                    </span>
                                    @unless ($employee->isCommission())
                                        <div class="text-xs t-text-muted mt-1">{{ $employee->pay_label }}</div>
                                    @endunless
                                </td>
                                <td data-label="Actions" class="text-right">
                                    <div class="flex items-center justify-end gap-1">
                                        @if ($employee->is_active)
                                            <x-button variant="ghost" size="sm" :href="route('employees.edit', $employee)">Edit<span class="sr-only"> {{ $employee->name }}</span></x-button>
                                            <form action="{{ route('employees.destroy', $employee) }}" method="POST" onsubmit="return confirm('Deactivate {{ addslashes($employee->name) }}? Their past jobs are kept.');">
                                                @csrf
                                                @method('DELETE')
                                                <x-button type="submit" variant="ghost" size="sm" class="hover:text-[var(--color-danger)]!">Deactivate<span class="sr-only"> {{ $employee->name }}</span></x-button>
                                            </form>
                                        @else
                                            <form action="{{ route('employees.remove', $employee) }}" method="POST" onsubmit="return confirm('Remove this employee from the list? Past jobs and payroll history will be preserved.');">
                                                @csrf
                                                @method('DELETE')
                                                <x-button type="submit" variant="ghost" size="sm" class="t-tap w-20 text-[var(--color-danger)]! hover:bg-[var(--color-danger-bg)]!">Remove<span class="sr-only"> {{ $employee->name }}</span></x-button>
                                            </form>
                                            <form action="{{ route('employees.reactivate', $employee) }}" method="POST">
                                                @csrf
                                                @method('PATCH')
                                                <x-button type="submit" variant="ghost" size="sm" class="hover:text-[var(--color-success)]!">Reactivate<span class="sr-only"> {{ $employee->name }}</span></x-button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if ($employees->hasPages())
            <div class="px-4 sm:px-6 py-4 border-t t-border">
                {{ $employees->links() }}
            </div>
        @endif
    </x-card>
</x-app-layout>

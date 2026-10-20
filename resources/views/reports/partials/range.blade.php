{{--
    Date range for a report tab: calendar pickers plus one-click quick ranges.
    Expects $tab, $start_date, $end_date.
--}}
@php
    $presets = [
        'This month' => [now()->startOfMonth(), now()->endOfMonth()],
        'Last month' => [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()],
        'Last 30 days' => [now()->subDays(29), now()],
        'This year' => [now()->startOfYear(), now()->endOfYear()],
    ];
    $hasRange = $start_date || $end_date;
@endphp

<form method="GET" action="{{ route('reports.index') }}" data-in-place class="t-card rounded-xl border px-4 sm:px-6 py-4 mb-4 sm:mb-6">
    <input type="hidden" name="tab" value="{{ $tab }}">
    @if (request('group'))
        <input type="hidden" name="group" value="{{ request('group') }}">
    @endif

    <div class="flex flex-col lg:flex-row lg:items-end gap-3">
        <div class="grid grid-cols-2 gap-3 lg:w-80">
            <div>
                <label for="start_date" class="t-field-label">From</label>
                <input type="date" id="start_date" name="start_date" value="{{ $start_date }}" max="{{ $end_date }}" class="t-input t-control"
                       onclick="this.showPicker && this.showPicker()">
            </div>
            <div>
                <label for="end_date" class="t-field-label">To</label>
                <input type="date" id="end_date" name="end_date" value="{{ $end_date }}" min="{{ $start_date }}" class="t-input t-control"
                       onclick="this.showPicker && this.showPicker()">
            </div>
        </div>
        <div class="flex gap-2">
            <x-button type="submit">Apply</x-button>
            @if ($hasRange)
                <x-button variant="secondary" :href="route('reports.index', array_filter(['tab' => $tab, 'group' => request('group')]))" data-in-place>All time</x-button>
            @endif
        </div>
        <p class="lg:ml-auto text-xs t-text-muted lg:text-right">
            @if ($hasRange)
                Showing {{ $start_date ? \Illuminate\Support\Carbon::parse($start_date)->format('M j, Y') : 'the beginning' }} – {{ $end_date ? \Illuminate\Support\Carbon::parse($end_date)->format('M j, Y') : 'today' }}
            @else
                Showing all time
            @endif
            <br>Completed sales only
        </p>
    </div>

    <div class="flex flex-wrap gap-2 mt-3" aria-label="Quick ranges">
        @foreach ($presets as $label => [$from, $to])
            @php $active = $start_date === $from->format('Y-m-d') && $end_date === $to->format('Y-m-d'); @endphp
            <a href="{{ route('reports.index', array_filter(['tab' => $tab, 'start_date' => $from->format('Y-m-d'), 'end_date' => $to->format('Y-m-d'), 'group' => request('group')])) }}" data-in-place
               class="px-3 py-1.5 rounded-full text-xs font-medium border transition-colors {{ $active ? 'border-transparent t-tone-accent' : 't-border t-text-secondary hover:bg-[var(--color-bg-hover)]' }}"
               @if ($active) aria-current="true" @endif>{{ $label }}</a>
        @endforeach
    </div>
</form>

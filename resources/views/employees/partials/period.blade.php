{{--
    From / To date filter with quick presets. Expects $from and $to (Carbon) and $action (URL).
--}}
@php
    $presets = [
        'This month' => [now()->startOfMonth(), now()->endOfMonth()],
        'Last month' => [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()],
        'Last 7 days' => [now()->subDays(6), now()],
        'This year' => [now()->startOfYear(), now()->endOfYear()],
    ];
@endphp

<form method="GET" action="{{ $action }}" class="t-card rounded-xl border px-4 sm:px-6 py-4 mb-4 sm:mb-6 flex flex-col lg:flex-row lg:items-end gap-3">
    <div class="grid grid-cols-2 gap-3 lg:w-80">
        <div>
            <label for="period_from" class="t-field-label">From</label>
            <input id="period_from" type="date" name="from" value="{{ $from->format('Y-m-d') }}" class="t-input t-control">
        </div>
        <div>
            <label for="period_to" class="t-field-label">To</label>
            <input id="period_to" type="date" name="to" value="{{ $to->format('Y-m-d') }}" class="t-input t-control">
        </div>
    </div>
    <x-button type="submit">Apply</x-button>
    <div class="flex flex-wrap gap-2 lg:ml-auto" aria-label="Quick ranges">
        @foreach ($presets as $label => [$presetFrom, $presetTo])
            @php $active = $presetFrom->isSameDay($from) && $presetTo->isSameDay($to); @endphp
            <a href="{{ $action }}?from={{ $presetFrom->format('Y-m-d') }}&to={{ $presetTo->format('Y-m-d') }}"
               class="px-3 py-1.5 rounded-full text-xs font-medium border transition-colors {{ $active ? 'border-transparent t-tone-accent' : 't-border t-text-secondary hover:bg-[var(--color-bg-hover)]' }}"
               @if ($active) aria-current="true" @endif>{{ $label }}</a>
        @endforeach
    </div>
</form>

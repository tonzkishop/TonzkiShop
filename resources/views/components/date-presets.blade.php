@props(['url', 'from' => null, 'to' => null, 'inPlace' => false])

{{--
    Quick date-range dropdown shown beside a From / To filter's Apply button. One
    list, so every page offers the same ranges in the same order. Choosing a range
    goes straight to it (see select[data-navigate] in app.js).
      url      → fn (string $from, string $to): string, the link for a range (Y-m-d)
      from/to  → the current range (string or Carbon), to select the matching option
      inPlace  → update the page without reloading (see data-in-place in app.js)
--}}
@php
    $today = now(\App\Support\ShopDate::TIMEZONE)->toImmutable();
    $presets = [
        'This year' => [$today->startOfYear(), $today->endOfYear()],
        'Last 6 months' => [$today->subMonthsNoOverflow(5)->startOfMonth(), $today->endOfMonth()],
        'Last month' => [$today->subMonthNoOverflow()->startOfMonth(), $today->subMonthNoOverflow()->endOfMonth()],
        'This month' => [$today->startOfMonth(), $today->endOfMonth()],
        'Last 7 days' => [$today->subDays(6), $today],
    ];
    // A malformed date from the URL just means no option is selected
    $day = fn ($value) => $value ? rescue(fn () => \Illuminate\Support\Carbon::parse($value)->format('Y-m-d'), null, false) : null;
    $current = [$day($from), $day($to)];
    $id = 'quick_range_'.uniqid();
@endphp

<div {{ $attributes }}>
    <label for="{{ $id }}" class="sr-only">Quick range</label>
    <select id="{{ $id }}" data-navigate @if ($inPlace) data-in-place @endif class="t-input t-control w-auto pr-9">
        <option value="" disabled @selected(! in_array($current, array_map(fn ($r) => [$r[0]->format('Y-m-d'), $r[1]->format('Y-m-d')], $presets), true))>Quick range</option>
        @foreach ($presets as $label => [$presetFrom, $presetTo])
            @php $range = [$presetFrom->format('Y-m-d'), $presetTo->format('Y-m-d')]; @endphp
            <option value="{{ $url(...$range) }}" @selected($range === $current)>{{ $label }}</option>
        @endforeach
    </select>
</div>

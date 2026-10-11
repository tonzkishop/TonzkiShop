@props(['label', 'value', 'tone' => 'accent', 'trend' => null, 'trendLabel' => 'vs last month', 'href' => null])

{{--
    KPI tile. `trend` is a real percent change (or null when there is nothing to compare);
    the optional default slot is a short hint line under the value.
--}}
<div {{ $attributes->merge(['class' => 't-card rounded-xl border p-5 flex flex-col gap-4']) }}>
    <div class="flex items-start justify-between gap-3">
        <div class="text-sm font-medium t-text-muted">{{ $label }}</div>
        @isset($icon)
            <span class="t-tone-{{ $tone }} w-10 h-10 rounded-lg flex items-center justify-center shrink-0" aria-hidden="true">
                {{ $icon }}
            </span>
        @endisset
    </div>

    <div>
        <div class="text-2xl sm:text-3xl font-semibold tracking-tight t-text-heading tabular-nums">{{ $value }}</div>

        <div class="mt-2 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs">
            @if (! is_null($trend))
                @php $up = $trend >= 0; @endphp
                <span class="inline-flex items-center gap-1 font-semibold px-1.5 py-0.5 rounded-md {{ $up ? 't-tone-success' : 't-tone-danger' }}">
                    <svg class="w-3 h-3 {{ $up ? '' : 'rotate-180' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" /></svg>
                    {{ number_format(abs($trend), 1) }}%
                    <span class="sr-only">{{ $up ? 'increase' : 'decrease' }}</span>
                </span>
                <span class="t-text-muted">{{ $trendLabel }}</span>
            @endif

            @if ($slot->isNotEmpty())
                <span class="t-text-muted">{{ $slot }}</span>
            @endif
        </div>
    </div>

    @if ($href)
        <a href="{{ $href }}" class="mt-auto text-sm font-medium t-link inline-flex items-center gap-1">
            View details
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" /></svg>
        </a>
    @endif
</div>

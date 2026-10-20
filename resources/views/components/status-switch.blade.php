{{-- Active / Inactive switch for list pages that deactivate instead of deleting.
     Keeps the current search when switching. --}}
@props(['route', 'status', 'counts', 'label' => 'Status'])

<nav {{ $attributes->merge(['class' => 't-segmented']) }} aria-label="{{ $label }}">
    @foreach (['active' => 'Active', 'inactive' => 'Inactive'] as $key => $text)
        <a href="{{ route($route, array_filter(['search' => request('search'), 'status' => $key === 'inactive' ? 'inactive' : null])) }}"
           class="t-segment inline-flex items-center gap-1.5" @if ($status === $key) aria-current="page" @endif>
            {{ $text }}
            <span class="tabular-nums text-xs opacity-70">{{ number_format($counts[$key]) }}</span>
        </a>
    @endforeach
</nav>

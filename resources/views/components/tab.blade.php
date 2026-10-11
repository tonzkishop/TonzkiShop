@props(['href', 'active' => false, 'count' => null])

<a href="{{ $href }}" {{ $attributes->merge(['class' => 't-tab']) }} @if ($active) aria-current="page" @endif>
    {{ $slot }}
    @if (! is_null($count))
        <span class="t-tab-count">{{ $count }}</span>
    @endif
</a>

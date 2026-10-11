@props(['variant' => 'primary', 'size' => 'md', 'href' => null, 'type' => 'button'])

@php
    $classes = 't-btn '.match ($variant) {
        'secondary' => 't-btn-secondary',
        'danger' => 't-btn-danger',
        'ghost' => 't-btn-ghost',
        default => 't-btn-accent',
    }.match ($size) {
        'sm' => ' t-btn-sm',
        'lg' => ' t-btn-lg',
        default => '',
    };
@endphp

{{-- Renders an <a> when given href, otherwise a <button>. --}}
@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</button>
@endif

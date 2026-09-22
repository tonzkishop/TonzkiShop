@props(['status'])

@php
    $classes = match (strtolower($status)) {
        'in stock', 'completed', 'active' => 't-success-bg',
        'low stock', 'pending' => 't-warning-bg',
        'out of stock', 'cancelled', 'inactive' => 't-danger-bg',
        default => 't-badge'
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-medium $classes"]) }}>
    {{ $status }}
</span>

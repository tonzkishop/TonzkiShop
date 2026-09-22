@props(['status'])

@php
    $classes = match (strtolower($status)) {
        'in stock', 'completed', 'active' => 'bg-green-50 text-green-700',
        'low stock', 'pending' => 'bg-amber-50 text-amber-700',
        'out of stock', 'cancelled', 'inactive' => 'bg-red-50 text-red-700',
        default => 'bg-gray-100 text-gray-700'
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-medium $classes"]) }}>
    {{ $status }}
</span>

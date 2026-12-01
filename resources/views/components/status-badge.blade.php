@props(['status'])

@php
    $tone = match (strtolower($status)) {
        'in stock', 'completed', 'active', 'paid', 'stock in', 'restock' => 'success',
        'low stock', 'pending' => 'warning',
        'out of stock', 'cancelled', 'inactive', 'stock out' => 'danger',
        default => 'neutral',
    };
@endphp

<span {{ $attributes->merge(['class' => "t-tone-{$tone} inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium whitespace-nowrap"]) }}>
    <span class="t-dot" aria-hidden="true"></span>
    {{ ucfirst($status) }}
</span>

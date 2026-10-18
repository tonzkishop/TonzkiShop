{{-- Tonzki mark: chrome-edged black tile with the logo's slanted "T". Size it with w-* / h-* classes. --}}
@php
    // Unique per instance: a gradient defined inside a hidden copy (e.g. the splash) can't be referenced by others
    $gradientId = 'brand-t-'.uniqid();
@endphp
<div {{ $attributes->merge(['class' => 't-brand-mark rounded-lg flex items-center justify-center shrink-0']) }}>
    <svg class="w-[78%] h-[78%]" viewBox="0 0 24 24" aria-hidden="true">
        <defs>
            <linearGradient id="{{ $gradientId }}" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0" style="stop-color: var(--color-accent-glow)" />
                <stop offset="0.7" style="stop-color: var(--color-accent)" />
            </linearGradient>
        </defs>
        <path d="M5.2 4.6H21l-.85 3.9h-5.6L12.1 19.4H8.1l2.45-10.9H4.35z"
              fill="url(#{{ $gradientId }})" stroke="#ffffff" stroke-width="0.9" stroke-linejoin="round" />
    </svg>
</div>

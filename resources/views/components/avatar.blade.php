@props(['name' => '?', 'size' => 'md'])

@php
    // Up to two initials, and a stable tone per name so the same person keeps their color
    $initials = collect(preg_split('/\s+/', trim($name)))->filter()->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') ?: '?';
    $tones = ['accent', 'success', 'warning', 'danger', 'neutral'];
    $tone = $tones[crc32(mb_strtolower($name)) % count($tones)];
    $sizeClass = match ($size) {
        'sm' => 'w-8 h-8 text-xs',
        'lg' => 'w-14 h-14 text-lg',
        default => 'w-10 h-10 text-sm',
    };
@endphp

<span {{ $attributes->merge(['class' => "t-tone-{$tone} {$sizeClass} inline-flex items-center justify-center rounded-full font-semibold shrink-0"]) }} aria-hidden="true">{{ $initials }}</span>

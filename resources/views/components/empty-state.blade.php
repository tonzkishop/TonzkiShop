@props(['title', 'description' => null])

{{-- Friendly placeholder for empty lists. Optional <x-slot name="icon"> and default slot for actions. --}}
<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center text-center px-6 py-12']) }}>
    <div class="t-tone-neutral w-12 h-12 rounded-full flex items-center justify-center mb-4" aria-hidden="true">
        @isset($icon)
            {{ $icon }}
        @else
            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" /></svg>
        @endisset
    </div>
    <h3 class="text-sm font-semibold t-text-heading">{{ $title }}</h3>
    @if ($description)
        <p class="mt-1 text-sm t-text-muted max-w-sm">{{ $description }}</p>
    @endif
    @if ($slot->isNotEmpty())
        <div class="mt-5 flex flex-wrap items-center justify-center gap-2">{{ $slot }}</div>
    @endif
</div>

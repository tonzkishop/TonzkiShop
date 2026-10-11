@props(['title', 'subtitle' => null, 'back' => null, 'backLabel' => 'Back'])

{{--
    Page title row. Buttons can go in the default slot or in <x-slot name="actions">;
    both render (the named slot was previously dropped, hiding those buttons).
    Pass `back` (a URL) on detail / form pages for a back link above the title.
--}}
<div class="mb-6 sm:mb-8">
    @if ($back)
        <a href="{{ $back }}" class="inline-flex items-center gap-1.5 mb-3 text-sm font-medium t-text-muted hover:text-[var(--color-text-primary)] transition-colors">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
            {{ $backLabel }}
        </a>
    @endif

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="min-w-0">
            <h1 class="text-xl sm:text-2xl font-semibold tracking-tight t-text-heading truncate">{{ $title }}</h1>
            @if ($subtitle)
                <p class="mt-1 text-sm t-text-muted">{{ $subtitle }}</p>
            @endif
        </div>

        @if ($slot->isNotEmpty() || isset($actions))
            <div class="flex flex-wrap items-center gap-2 sm:gap-3 shrink-0">
                {{ $actions ?? '' }}
                {{ $slot }}
            </div>
        @endif
    </div>
</div>

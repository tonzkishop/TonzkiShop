@props(['title', 'subtitle' => null])

<div class="mb-6 sm:mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
        <h1 class="text-xl sm:text-2xl font-semibold t-text-heading">{{ $title }}</h1>
        @if($subtitle)
            <p class="mt-1 text-sm t-text-muted">{{ $subtitle }}</p>
        @endif
    </div>
    
    @if($slot->isNotEmpty())
        <div class="flex flex-wrap items-center gap-3 shrink-0">
            {{ $slot }}
        </div>
    @endif
</div>

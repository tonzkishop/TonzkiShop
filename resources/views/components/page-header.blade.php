@props(['title', 'subtitle' => null])

<div class="mb-8 flex items-center justify-between">
    <div>
        <h1 class="text-2xl font-semibold t-text-heading">{{ $title }}</h1>
        @if($subtitle)
            <p class="mt-1 text-sm t-text-muted">{{ $subtitle }}</p>
        @endif
    </div>
    
    @if($slot->isNotEmpty())
        <div class="flex items-center gap-3">
            {{ $slot }}
        </div>
    @endif
</div>

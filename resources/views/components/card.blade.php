<div {{ $attributes->merge(['class' => 't-card overflow-hidden rounded-lg border']) }}>
    @isset($header)
        <div class="px-4 sm:px-6 py-4 border-b t-border font-semibold t-text-heading">
            {{ $header }}
        </div>
    @endisset
    
    <div class="px-4 sm:px-6 py-4">
        {{ $slot }}
    </div>

    @isset($footer)
        <div class="px-4 sm:px-6 py-4 border-t t-border" style="background-color: var(--color-bg-table-head)">
            {{ $footer }}
        </div>
    @endisset
</div>

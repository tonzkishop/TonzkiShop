@props(['title' => null, 'description' => null, 'flush' => false, 'clip' => true])

{{--
    Content card.
      title / description  → header text (or use <x-slot name="header"> for custom markup)
      <x-slot name="actions"> → right side of the header
      flush                → no body padding, for edge-to-edge tables and lists
      :clip="false"        → let content overflow (search dropdowns); default clips to the rounded corners
      <x-slot name="footer"> → muted footer strip
--}}
<div {{ $attributes->merge(['class' => 't-card rounded-xl border'.($clip ? ' overflow-hidden' : '')]) }}>
    @if ($title || isset($header) || isset($actions))
        <div class="px-4 sm:px-6 py-4 border-b t-border flex items-center justify-between gap-4">
            <div class="min-w-0">
                @if (isset($header))
                    <div class="font-semibold t-text-heading">{{ $header }}</div>
                @else
                    <h2 class="font-semibold t-text-heading">{{ $title }}</h2>
                @endif
                @if ($description)
                    <p class="mt-0.5 text-sm t-text-muted">{{ $description }}</p>
                @endif
            </div>
            @isset($actions)
                <div class="flex items-center gap-2 shrink-0">{{ $actions }}</div>
            @endisset
        </div>
    @endif

    <div @class(['px-4 sm:px-6 py-5' => ! $flush])>
        {{ $slot }}
    </div>

    @isset($footer)
        <div class="px-4 sm:px-6 py-3 border-t t-border" style="background-color: var(--color-bg-table-head)">
            {{ $footer }}
        </div>
    @endisset
</div>

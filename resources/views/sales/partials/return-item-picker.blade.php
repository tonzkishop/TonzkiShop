{{-- Product search + chosen item for the return/exchange form. `$picker` is the Alpine property holding its state. --}}
<div x-data="{ get p() { return $data.{{ $picker }} } }">
    <input type="hidden" name="{{ $inputName }}" :value="p.selected ? p.selected.id : ''" @if ($picker === 'exchanged') :disabled="type !== 'exchange'" @endif>

    <div x-show="p.selected" style="display: none;" class="flex items-center justify-between gap-4 rounded-lg border t-border px-4 py-3 mb-3">
        <div class="min-w-0">
            <div class="font-medium t-text-heading truncate" x-text="p.selected?.name"></div>
            <div class="text-xs t-text-muted">
                <span class="font-mono" x-text="p.selected?.sku"></span>
                &middot; <span x-text="money(p.selected?.price)"></span> each
                @if ($requireStock)
                    &middot; <span x-text="(p.selected?.quantity ?? 0) + ' in stock'"></span>
                @endif
            </div>
        </div>
        <button type="button" @click="p.selected = null" class="text-sm font-medium t-link shrink-0">Change</button>
    </div>

    <div x-show="! p.selected" class="relative" @click.away="p.results = []">
        <label for="{{ $inputId }}" class="sr-only">Search parts</label>
        <div class="relative">
            <span class="pointer-events-none absolute inset-y-0 left-0 pl-3 flex items-center t-text-muted">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
            </span>
            <input id="{{ $inputId }}" type="search" autocomplete="off"
                   x-model="p.query"
                   @input.debounce.300ms="p.search()"
                   @keydown.enter.prevent="p.results.length && p.choose(p.results[0])"
                   @keydown.escape="p.results = []"
                   placeholder="Search parts by name or SKU…"
                   class="t-input t-control t-control-icon">
            <span x-show="p.searching" style="display: none;" class="pointer-events-none absolute right-3 inset-y-0 flex items-center">
                <svg class="animate-spin h-5 w-5 t-accent" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
            </span>
        </div>

        <div x-show="p.results.length > 0" style="display: none;"
             class="absolute left-0 right-0 top-full z-30 mt-2 t-dropdown border rounded-xl max-h-80 overflow-auto theme-panel-enter" role="listbox">
            <template x-for="product in p.results" :key="product.id">
                <button type="button" @click="p.choose(product)" role="option"
                        @if ($requireStock) :disabled="product.quantity <= 0" @endif
                        class="w-full flex items-center justify-between gap-4 px-4 py-3 text-left border-b t-border-light last:border-0 transition-colors hover:bg-[var(--color-bg-hover)] disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:bg-transparent">
                    <span class="min-w-0">
                        <span class="block font-medium t-text-heading truncate" x-text="product.name"></span>
                        <span class="block text-xs t-text-muted">
                            <span class="font-mono" x-text="product.sku"></span>
                            @if ($requireStock)
                                &middot; <span x-text="product.quantity > 0 ? product.quantity + ' in stock' : 'Out of stock'" :class="product.quantity > 0 ? '' : 't-danger'"></span>
                            @endif
                        </span>
                    </span>
                    <span class="font-semibold t-text-heading tabular-nums shrink-0" x-text="money(product.price)"></span>
                </button>
            </template>
        </div>

        <div x-show="p.noResults" style="display: none;"
             class="absolute left-0 right-0 top-full z-30 mt-2 t-dropdown border rounded-xl px-4 py-3 text-sm t-text-muted" role="status">
            No parts match "<span x-text="p.query"></span>".
        </div>
    </div>

    @error($inputName)
        <p class="mt-1.5 text-sm t-danger">{{ $message }}</p>
    @enderror
</div>

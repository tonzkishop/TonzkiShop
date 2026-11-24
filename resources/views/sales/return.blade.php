<x-app-layout>
    <x-page-header title="Return / exchange" :subtitle="$saleItem ? 'For order '.$saleItem->sale->order_number : 'Take back an item, refund it, or swap it for another.'" :back="$saleItem ? route('sales.show', $saleItem->sale) : route('sales.index')" :back-label="$saleItem ? 'Back to sale' : 'Sales'" />

    @php $taxRate = \App\Services\SaleService::taxRate(); @endphp

    <div x-data="saleReturn()">
        <form action="{{ route('sales.returns.store') }}" method="POST" @submit="submitting = true">
            @csrf
            @if ($saleItem)
                <input type="hidden" name="sale_item_id" value="{{ $saleItem->id }}">
            @endif
            <input type="hidden" name="type" :value="type">

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6 items-start">
                <div class="lg:col-span-2 space-y-4 sm:space-y-6">
                    <x-card>
                        <div class="t-segmented mb-5" role="group" aria-label="Transaction type">
                            <button type="button" class="t-segment" @click="type = 'return'" :aria-pressed="type === 'return'" :aria-current="type === 'return' ? 'page' : null">Return</button>
                            <button type="button" class="t-segment" @click="type = 'exchange'" :aria-pressed="type === 'exchange'" :aria-current="type === 'exchange' ? 'page' : null">Exchange</button>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <x-field label="Customer name" for="customer_name" :required="true">
                                <input id="customer_name" type="text" name="customer_name" value="{{ old('customer_name', $saleItem?->sale->customer_name) }}" maxlength="255" placeholder="e.g. Juan Dela Cruz" class="t-input t-control" autocomplete="off" required>
                            </x-field>
                            <x-field label="Phone" for="customer_phone" :required="true">
                                <input id="customer_phone" type="tel" name="customer_phone" value="{{ old('customer_phone', $saleItem?->sale->customer_phone) }}" maxlength="50" pattern="\+?[0-9][0-9 \-]*" title="Use digits, spaces or hyphens, with an optional + at the start." placeholder="e.g. 0917 123 4567" class="t-input t-control" autocomplete="off" required>
                            </x-field>
                            <x-field label="Purchase date" for="purchase_date" :required="true">
                                <input id="purchase_date" type="date" name="purchase_date" x-model="purchaseDate" :min="listedOn" max="{{ now(\App\Support\ShopDate::TIMEZONE)->toDateString() }}" class="t-input t-control" @readonly($saleItem) required>
                                <p x-show="listedOn && ! dateTooEarly" style="display: none;" class="t-field-hint" x-text="'Earliest: ' + formatDate(listedOn) + ', when ' + returned.selected?.name + ' was added.'"></p>
                                <p x-show="dateTooEarly" style="display: none;" class="mt-1.5 text-sm t-danger" role="alert" x-text="returned.selected?.name + ' was only added on ' + formatDate(listedOn) + '. Pick that date or later.'"></p>
                            </x-field>
                        </div>
                    </x-card>

                    {{-- Not clipped: the search results have to overflow the card --}}
                    <x-card :clip="false" class="relative z-20" title="Item being returned">
                        @if ($saleItem)
                            <input type="hidden" name="product_id" value="{{ $saleItem->product_id }}">
                            <p class="font-medium t-text-heading">{{ $saleItem->product->name }}</p>
                            <p class="text-sm t-text-muted">{{ $saleItem->product->sku }} · {{ $saleItem->quantity }} purchased · {{ $saleItem->returnable_quantity }} available to return</p>
                        @else
                            @include('sales.partials.return-item-picker', ['picker' => 'returned', 'inputName' => 'product_id', 'inputId' => 'returned_search', 'requireStock' => false])
                        @endif
                    </x-card>

                    <x-card :clip="false" class="relative z-10" title="Exchanged for" x-show="type === 'exchange'" style="display: none;">
                        @include('sales.partials.return-item-picker', ['picker' => 'exchanged', 'inputName' => 'exchange_product_id', 'inputId' => 'exchanged_search', 'requireStock' => true])
                    </x-card>

                    <x-card title="Details">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <x-field label="Quantity" for="quantity" hint="Optional — defaults to 1.">
                                <input id="quantity" type="number" name="quantity" min="1" @if ($saleItem) max="{{ $saleItem->returnable_quantity }}" @endif x-model.number="quantity" placeholder="1" class="t-input t-control tabular-nums">
                            </x-field>

                            <fieldset class="sm:col-span-2">
                                <legend class="t-field-label">Reason <span class="t-danger" aria-hidden="true">*</span></legend>
                                <div class="flex flex-wrap gap-2">
                                    @foreach ($reasons as $value => $label)
                                        <label class="flex items-center gap-2 rounded-lg border t-border px-3 py-2 text-sm cursor-pointer has-[:checked]:border-[var(--color-accent)] has-[:checked]:t-text-heading">
                                            <input type="radio" name="reason" value="{{ $value }}" x-model="reason" required class="accent-[var(--color-accent)]">
                                            {{ $label }}
                                        </label>
                                    @endforeach
                                </div>
                                <p class="t-field-hint" x-show="reason" style="display: none;" x-text="reason === 'change_of_mind' ? 'The returned item goes back into stock.' : 'The returned item is not put back into stock.'"></p>
                                @error('reason')
                                    <p class="mt-1.5 text-sm t-danger">{{ $message }}</p>
                                @enderror
                            </fieldset>
                        </div>
                    </x-card>
                </div>

                <!-- Summary -->
                <div class="space-y-4 sm:space-y-6 lg:sticky lg:top-0">
                    <x-card title="Summary">
                        <dl class="space-y-2.5 text-sm">
                            <div class="flex justify-between gap-4">
                                <dt class="t-text-muted">Refund for returned item</dt>
                                <dd class="tabular-nums t-text-heading" x-text="money(-returnedTotal)"></dd>
                            </div>
                            <div class="flex justify-between gap-4" x-show="type === 'exchange'" style="display: none;">
                                <dt class="t-text-muted">Exchanged item</dt>
                                <dd class="tabular-nums t-text-heading" x-text="money(exchangedTotal)"></dd>
                            </div>
                            <div class="flex justify-between gap-4">
                                <dt class="t-text-muted" x-text="type === 'exchange' ? 'Net tax on exchange' : 'Refunded tax'"></dt>
                                <dd class="tabular-nums t-text-heading" x-text="money(tax)"></dd>
                            </div>
                            <div class="flex justify-between items-baseline pt-3 mt-1 border-t t-border">
                                <dt class="font-semibold t-text-heading" x-text="balance < 0 ? 'Refund to customer' : (balance > 0 ? 'Customer pays' : 'Balance')"></dt>
                                <dd class="text-2xl font-semibold tracking-tight tabular-nums t-text-heading" x-text="money(Math.abs(balance))"></dd>
                            </div>
                        </dl>
                        <p class="t-field-hint">Refunds include the tax paid on the original receipt. Replacements use the current tax rate.</p>

                        @if ($errors->any())
                            <div class="mt-4 rounded-lg border px-3 py-2 text-sm t-danger-bg" role="alert">
                                <ul class="list-disc pl-4 space-y-1">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <x-button type="submit" size="lg" class="w-full mt-5" x-bind:disabled="! ready || submitting">
                            <span x-text="submitting ? 'Saving…' : (type === 'exchange' ? 'Record exchange' : 'Record return')">Record return</span>
                        </x-button>
                    </x-card>
                </div>
            </div>
        </form>
    </div>

    @push('scripts')
    <script>
        document.addEventListener('alpine:init', () => {
            const CURRENCY = @js(\App\Support\Money::symbol());

            const picker = () => ({
                query: '',
                results: [],
                searching: false,
                noResults: false,
                selected: null,

                async search() {
                    this.noResults = false;
                    if (this.query.trim().length < 2) {
                        this.results = [];
                        return;
                    }

                    this.searching = true;
                    try {
                        const response = await fetch(`/api/products/search?q=${encodeURIComponent(this.query.trim())}`, { headers: { Accept: 'application/json' } });
                        if (response.ok) {
                            this.results = await response.json();
                            this.noResults = this.results.length === 0;
                        }
                    } catch (error) {
                        console.error('Search failed', error);
                    } finally {
                        this.searching = false;
                    }
                },

                choose(product) {
                    this.selected = { id: product.id, name: product.name, sku: product.sku, price: Number(product.price), quantity: product.quantity, listedOn: product.listed_on };
                    this.query = '';
                    this.results = [];
                    this.noResults = false;
                },
            });

            Alpine.data('saleReturn', () => ({
                type: @js(old('type', request('type') === 'exchange' ? 'exchange' : 'return')),
                reason: @js(old('reason', '')),
                quantity: @js(old('quantity') ? (int) old('quantity') : null),
                purchaseDate: @js($saleItem ? \App\Support\ShopDate::localDate($saleItem->sale->created_at) : old('purchase_date', '')),
                taxRate: @js($taxRate),
                submitting: false,
                returned: picker(),
                exchanged: picker(),

                init() {
                    const selected = @js($selectedProduct);
                    if (selected) this.returned.selected = selected;
                    window.addEventListener('pageshow', () => { this.submitting = false; });
                },

                money(value) {
                    const amount = Number(value || 0);
                    const sign = amount < 0 ? '-' : '';
                    return sign + CURRENCY + Math.abs(amount).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                },

                get qty() {
                    return Math.max(1, Number(this.quantity) || 1);
                },

                get returnedTotal() {
                    return this.returned.selected ? this.returned.selected.price * this.qty : 0;
                },

                get exchangedTotal() {
                    return this.type === 'exchange' && this.exchanged.selected ? this.exchanged.selected.price * this.qty : 0;
                },

                get tax() {
                    const item = this.returned.selected;
                    const refundCents = item?.returnableQuantity
                        ? Math.round(item.refundableTaxCents * this.qty / item.returnableQuantity)
                        : 0;
                    const replacementCents = Math.round(this.exchangedTotal * 100);
                    const rateBasisPoints = Math.round(this.taxRate * 10000);
                    return (Math.round(replacementCents * rateBasisPoints / 10000) - refundCents) / 100;
                },

                get balance() {
                    return this.exchangedTotal - this.returnedTotal + this.tax;
                },

                // Can't have been bought before the shop started carrying it
                get listedOn() {
                    return this.returned.selected?.listedOn || '';
                },

                get dateTooEarly() {
                    return Boolean(this.purchaseDate && this.listedOn && this.purchaseDate < this.listedOn);
                },

                formatDate(value) {
                    const [y, m, d] = value.split('-').map(Number);
                    return new Date(y, m - 1, d).toLocaleDateString(undefined, { month: 'long', day: 'numeric', year: 'numeric' });
                },

                get ready() {
                    return this.returned.selected && this.reason && ! this.dateTooEarly && (this.type === 'return' || this.exchanged.selected);
                },
            }));
        });
    </script>
    @endpush
</x-app-layout>

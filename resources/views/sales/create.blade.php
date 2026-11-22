<x-app-layout>
    <x-page-header title="New sale" subtitle="Add parts and labor, then check out." :back="route('sales.index')" back-label="Sales" />

    <div x-data="saleCart()">
        <form action="{{ route('sales.store') }}" method="POST" id="saleForm" @submit="submitting = true">
            @csrf

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6 items-start">
                <!-- Parts, labor -->
                <div class="lg:col-span-2 space-y-4 sm:space-y-6">

                    {{-- Not clipped: the results dropdown has to overflow the card --}}
                    <x-card :clip="false" class="relative z-20">
                        <label for="product_search" class="t-field-label">Add parts</label>
                        <div class="relative" @click.away="searchResults = []">
                            {{-- This wrapper holds only the input, so the icons stay centered on it --}}
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 pl-3 flex items-center t-text-muted">
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                                </span>
                                <input id="product_search" type="search" autocomplete="off"
                                       x-model="searchQuery"
                                       @input.debounce.300ms="searchProducts()"
                                       @keydown.enter.prevent="addFirstResult()"
                                       @keydown.escape="searchResults = []"
                                       placeholder="Search parts by name or SKU, then press Enter…"
                                       class="t-input t-control t-control-icon t-control-lg">
                                <span x-show="isSearching" style="display: none;" class="pointer-events-none absolute right-3 inset-y-0 flex items-center">
                                    <svg class="animate-spin h-5 w-5 t-accent" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                                </span>
                            </div>

                            <!-- Results float over the page instead of pushing it down -->
                            <div x-show="searchResults.length > 0" style="display: none;"
                                 class="absolute left-0 right-0 top-full z-30 mt-2 t-dropdown border rounded-xl max-h-80 overflow-auto theme-panel-enter" role="listbox">
                                <template x-for="product in searchResults" :key="product.id">
                                    <button type="button" @click="addToCart(product)" :disabled="product.quantity <= 0" role="option"
                                            class="w-full flex items-center justify-between gap-4 px-4 py-3 text-left border-b t-border-light last:border-0 transition-colors hover:bg-[var(--color-bg-hover)] disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:bg-transparent">
                                        <span class="min-w-0">
                                            <span class="block font-medium t-text-heading truncate" x-text="product.name"></span>
                                            <span class="block text-xs t-text-muted">
                                                <span class="font-mono" x-text="product.sku"></span>
                                                &middot;
                                                <span x-text="product.quantity > 0 ? product.quantity + ' in stock' : 'Out of stock'" :class="product.quantity > 0 ? '' : 't-danger'"></span>
                                            </span>
                                        </span>
                                        <span class="font-semibold t-text-heading tabular-nums shrink-0" x-text="money(product.price)"></span>
                                    </button>
                                </template>
                            </div>

                            <div x-show="noResults" style="display: none;"
                                 class="absolute left-0 right-0 top-full z-30 mt-2 t-dropdown border rounded-xl px-4 py-3 text-sm t-text-muted" role="status">
                                No parts match "<span x-text="searchQuery"></span>".
                            </div>
                        </div>
                    </x-card>

                    <!-- Parts in the order -->
                    <x-card :flush="true">
                        <x-slot name="header">
                            Parts
                            <span x-show="cart.length" style="display: none;" class="ml-2 t-tab-count" x-text="partCount"></span>
                        </x-slot>

                        <div x-show="notice" x-transition style="display: none;" class="mx-4 sm:mx-6 mt-4 flex items-center gap-2 rounded-lg border px-3 py-2 text-sm t-warning-bg" role="status">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            <span x-text="notice"></span>
                        </div>

                        <p x-show="cart.length === 0" class="px-4 sm:px-6 py-6 text-sm t-text-muted">No parts yet — search above to add them.</p>

                        <ul x-show="cart.length > 0" style="display: none;" class="divide-y divide-[var(--color-border-light)]">
                            <template x-for="(item, index) in cart" :key="item.id">
                                <li class="flex flex-wrap sm:flex-nowrap items-center gap-x-4 gap-y-3 px-4 sm:px-6 py-4">
                                    <input type="hidden" :name="'items['+index+'][product_id]'" :value="item.id">

                                    <div class="min-w-0 flex-1 basis-full sm:basis-auto">
                                        <div class="font-medium t-text-heading truncate" x-text="item.name"></div>
                                        <div class="text-xs t-text-muted">
                                            <span class="font-mono" x-text="item.sku"></span>
                                            &middot; <span x-text="money(item.price)"></span> each
                                            &middot; <span x-text="item.max_quantity + ' available'"></span>
                                        </div>
                                    </div>

                                    <div class="flex items-center rounded-lg border t-border overflow-hidden shrink-0">
                                        <button type="button" @click="decrementQty(item.id)" :disabled="item.quantity <= 1"
                                                class="w-9 h-9 flex items-center justify-center t-text-secondary hover:bg-[var(--color-bg-hover)] disabled:opacity-40" :aria-label="'Decrease ' + item.name">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" d="M20 12H4" /></svg>
                                        </button>
                                        <input type="number" :name="'items['+index+'][quantity]'" x-model.number="item.quantity" @change="validateQty(item)" min="1" :max="item.max_quantity"
                                               class="w-12 h-9 text-center text-sm font-semibold tabular-nums border-x t-border bg-transparent t-text-heading focus:outline-none" :aria-label="'Quantity of ' + item.name">
                                        <button type="button" @click="incrementQty(item.id)" :disabled="item.quantity >= item.max_quantity"
                                                class="w-9 h-9 flex items-center justify-center t-text-secondary hover:bg-[var(--color-bg-hover)] disabled:opacity-40" :aria-label="'Increase ' + item.name">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" d="M12 4v16m8-8H4" /></svg>
                                        </button>
                                    </div>

                                    <div class="w-24 text-right font-semibold t-text-heading tabular-nums ml-auto sm:ml-0" x-text="money(item.price * item.quantity)"></div>

                                    <button type="button" @click="removeFromCart(item.id)" class="p-2 rounded-lg t-text-muted hover:text-[var(--color-danger)] hover:bg-[var(--color-bg-hover)] transition-colors" :aria-label="'Remove ' + item.name">
                                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                    </button>
                                </li>
                            </template>
                        </ul>
                    </x-card>

                    <!-- Labor / services -->
                    <x-card :flush="true">
                        <x-slot name="header">
                            Labor &amp; services
                            <span x-show="labor.length" style="display: none;" class="ml-2 t-tab-count" x-text="labor.length"></span>
                        </x-slot>
                        <x-slot name="actions">
                            @can('manage-shop')
                            <a href="{{ route('services.index') }}" class="text-sm font-medium t-link">Manage services</a>
                            @endcan
                        </x-slot>

                        <div class="px-4 sm:px-6 py-4 border-b t-border-light">
                            <x-button variant="secondary" x-on:click="addLabor()">Add labor</x-button>
                            <p class="t-field-hint">Enter a labor charge directly. No saved service needed.</p>
                        </div>
                        @if ($services->isNotEmpty())
                            <div class="flex flex-col sm:flex-row gap-2 px-4 sm:px-6 py-4 border-b t-border-light">
                                <label for="service_picker" class="sr-only">Service to add</label>
                                <select id="service_picker" x-model="servicePick" class="t-input t-control flex-1">
                                    <option value="">Choose a service…</option>
                                    @foreach ($services as $service)
                                        <option value="{{ $service->id }}">{{ $service->name }} — @money($service->price)</option>
                                    @endforeach
                                </select>
                                <x-button variant="secondary" x-on:click="addService()" x-bind:disabled="! servicePick">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
                                    Add service
                                </x-button>
                            </div>
                        @endif

                        <p x-show="labor.length === 0" class="px-4 sm:px-6 py-6 text-sm t-text-muted">No labor on this sale.</p>

                        <ul x-show="labor.length > 0" style="display: none;" class="divide-y divide-[var(--color-border-light)]">
                            <template x-for="(job, index) in labor" :key="job.key">
                                <li class="px-4 sm:px-6 py-4">
                                    <input type="hidden" :name="'services['+index+'][service_id]'" :value="job.service_id">
                                    <input type="hidden" :name="'services['+index+'][quantity]'" value="1">

                                    <div class="flex items-start justify-between gap-3">
                                        <div class="font-medium t-text-heading" x-text="job.name"></div>
                                        <button type="button" @click="removeService(job.key)" class="p-1.5 -mt-1 rounded-lg t-text-muted hover:text-[var(--color-danger)] hover:bg-[var(--color-bg-hover)] transition-colors" :aria-label="'Remove ' + job.name">
                                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                                        </button>
                                    </div>

                                    <div x-show="! job.service_id" class="mt-3">
                                        <label class="t-field-label" :for="'job_description_' + job.key">Labor description (optional)</label>
                                        <input :id="'job_description_' + job.key" type="text" maxlength="255" :name="'services['+index+'][description]'" x-model="job.description" placeholder="Labor" class="t-input t-control">
                                    </div>

                                    <div class="mt-3 grid grid-cols-1 sm:grid-cols-3 gap-3">
                                        <div>
                                            <label class="t-field-label" :for="'job_employee_' + job.key">Done by</label>
                                            <select :id="'job_employee_' + job.key" :name="'services['+index+'][employee_id]'" x-model="job.employee_id" class="t-input t-control">
                                                <option value="">Not assigned</option>
                                                @foreach ($employees as $employee)
                                                    <option value="{{ $employee->id }}">{{ $employee->name }}{{ $employee->position ? ' · '.$employee->position : '' }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label class="t-field-label" :for="'job_price_' + job.key">Labor charge</label>
                                            <div class="relative">
                                                <span class="pointer-events-none absolute inset-y-0 left-0 pl-3 flex items-center text-sm t-text-muted">@currency</span>
                                                <input :id="'job_price_' + job.key" type="number" step="0.01" min="0" :name="'services['+index+'][price]'" x-model.number="job.price" class="t-input t-control t-control-icon tabular-nums" required>
                                            </div>
                                        </div>
                                        <div>
                                            <label class="t-field-label" :for="'job_commission_' + job.key">{{ auth()->user()->can('manage-shop') ? 'Commission' : 'Commission (optional)' }}</label>
                                            <div class="relative">
                                                <span class="pointer-events-none absolute inset-y-0 left-0 pl-3 flex items-center text-sm t-text-muted">@currency</span>
                                                <input :id="'job_commission_' + job.key" type="number" step="0.01" min="0" :name="'services['+index+'][commission]'" x-model.number="job.commission" class="t-input t-control t-control-icon tabular-nums" @can('manage-shop') required @endcan>
                                            </div>
                                        </div>
                                    </div>
                                </li>
                            </template>
                        </ul>
                    </x-card>
                </div>

                <!-- Checkout -->
                <div class="space-y-4 sm:space-y-6 lg:sticky lg:top-0">
                    <x-card title="Customer" description="Optional — leave blank for a walk-in.">
                        <div class="space-y-4">
                            <x-field label="Name" for="customer_name">
                                <input id="customer_name" type="text" name="customer_name" value="{{ old('customer_name') }}" maxlength="255" placeholder="e.g. Juan Dela Cruz" class="t-input t-control" autocomplete="off">
                            </x-field>
                            <x-field label="Phone" for="customer_phone">
                                <input id="customer_phone" type="tel" name="customer_phone" value="{{ old('customer_phone') }}" maxlength="50" pattern="\+?[0-9][0-9 \-]*" title="Use digits, spaces or hyphens, with an optional + at the start." placeholder="e.g. 0917 123 4567" class="t-input t-control" autocomplete="off">
                            </x-field>
                        </div>
                    </x-card>

                    @php $taxRate = \App\Services\SaleService::taxRate(); @endphp
                    <x-card title="Summary">
                        <dl class="space-y-2.5 text-sm">
                            <div class="flex justify-between">
                                <dt class="t-text-muted">Parts <span x-show="partCount" x-text="'(' + partCount + ')'"></span></dt>
                                <dd class="tabular-nums t-text-heading" x-text="money(partsTotal)"></dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="t-text-muted">Labor <span x-show="labor.length" x-text="'(' + labor.length + ')'"></span></dt>
                                <dd class="tabular-nums t-text-heading" x-text="money(laborTotal)"></dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="t-text-muted">Tax ({{ rtrim(rtrim(number_format($taxRate * 100, 2), '0'), '.') }}%)</dt>
                                <dd class="tabular-nums t-text-heading" x-text="money(tax)"></dd>
                            </div>
                            <div class="flex justify-between items-baseline pt-3 mt-1 border-t t-border">
                                <dt class="font-semibold t-text-heading">Total</dt>
                                <dd class="text-2xl font-semibold tracking-tight tabular-nums t-text-heading" x-text="money(total)"></dd>
                            </div>
                        </dl>

                        @if ($errors->any())
                            <div class="mt-4 rounded-lg border px-3 py-2 text-sm t-danger-bg" role="alert">
                                <ul class="list-disc pl-4 space-y-1">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <x-button type="submit" size="lg" class="w-full mt-5" x-bind:disabled="isEmpty || submitting">
                            <svg x-show="!submitting" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                            <svg x-show="submitting" style="display: none;" class="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                            <span x-text="submitting ? 'Completing…' : (isEmpty ? 'Add parts or labor to check out' : 'Complete sale · ' + money(total))">Complete sale</span>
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
            const SERVICES = @js($services->keyBy('id')->map(fn ($s) => ['name' => $s->name, 'price' => (float) $s->price, 'commission' => isset($s->default_commission) ? (float) $s->default_commission : null]));

            Alpine.data('saleCart', () => ({
                searchQuery: '',
                isSearching: false,
                searchResults: [],
                noResults: false,
                cart: [],
                labor: [],
                servicePick: '',
                nextKey: 1,
                notice: '',
                noticeTimer: null,
                submitting: false,
                taxRate: @js(\App\Services\SaleService::taxRate()),

                init() {
                    // Back/forward cache restores the page mid-submit; let the user try again
                    window.addEventListener('pageshow', () => { this.submitting = false; });

                    @if (! empty($preselectedProduct))
                        this.addToCart(@js($preselectedProduct->only(['id', 'name', 'sku', 'price', 'quantity'])));
                    @endif
                },

                money(value) {
                    return CURRENCY + Number(value || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                },

                get partCount() {
                    return this.cart.reduce((sum, item) => sum + (Number(item.quantity) || 0), 0);
                },

                get partsTotal() {
                    return this.cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
                },

                get laborTotal() {
                    return this.labor.reduce((sum, job) => sum + (Number(job.price) || 0), 0);
                },

                get isEmpty() {
                    return this.cart.length === 0 && this.labor.length === 0;
                },

                get tax() {
                    return (this.partsTotal + this.laborTotal) * this.taxRate;
                },

                get total() {
                    return this.partsTotal + this.laborTotal + this.tax;
                },

                flash(message) {
                    this.notice = message;
                    clearTimeout(this.noticeTimer);
                    this.noticeTimer = setTimeout(() => { this.notice = ''; }, 3500);
                },

                async searchProducts() {
                    this.noResults = false;
                    if (this.searchQuery.trim().length < 2) {
                        this.searchResults = [];
                        return;
                    }

                    this.isSearching = true;

                    try {
                        const response = await fetch(`/api/products/search?q=${encodeURIComponent(this.searchQuery.trim())}`, { headers: { Accept: 'application/json' } });
                        if (response.ok) {
                            this.searchResults = await response.json();
                            this.noResults = this.searchResults.length === 0;
                        }
                    } catch (error) {
                        console.error('Search failed', error);
                    } finally {
                        this.isSearching = false;
                    }
                },

                addFirstResult() {
                    const first = this.searchResults.find(p => p.quantity > 0);
                    if (first) this.addToCart(first);
                },

                addToCart(product) {
                    if (product.quantity <= 0) {
                        this.flash(`${product.name} is out of stock.`);
                        return;
                    }

                    const existing = this.cart.find(item => item.id === product.id);

                    if (existing) {
                        if (existing.quantity < product.quantity) {
                            existing.quantity++;
                        } else {
                            this.flash(`Only ${product.quantity} of ${product.name} in stock.`);
                        }
                    } else {
                        this.cart.push({
                            id: product.id,
                            name: product.name,
                            sku: product.sku,
                            price: Number(product.price),
                            max_quantity: product.quantity,
                            quantity: 1,
                        });
                    }

                    this.searchQuery = '';
                    this.searchResults = [];
                    this.noResults = false;
                },

                removeFromCart(id) {
                    this.cart = this.cart.filter(item => item.id !== id);
                },

                incrementQty(id) {
                    const item = this.cart.find(i => i.id === id);
                    if (item && item.quantity < item.max_quantity) {
                        item.quantity++;
                    }
                },

                decrementQty(id) {
                    const item = this.cart.find(i => i.id === id);
                    if (item && item.quantity > 1) {
                        item.quantity--;
                    }
                },

                validateQty(item) {
                    if (! item.quantity || item.quantity < 1) item.quantity = 1;
                    if (item.quantity > item.max_quantity) {
                        item.quantity = item.max_quantity;
                        this.flash(`Only ${item.max_quantity} of ${item.name} in stock.`);
                    }
                },

                addLabor() {
                    this.labor.push({
                        key: this.nextKey++,
                        service_id: '',
                        name: 'Labor',
                        description: '',
                        price: '',
                        commission: @js(auth()->user()->can('manage-shop') ? 0 : ''),
                        employee_id: '',
                    });
                },

                // A service can be added more than once (e.g. two tire installs), each with its own mechanic
                addService() {
                    const service = SERVICES[this.servicePick];
                    if (! service) return;

                    this.labor.push({
                        key: this.nextKey++,
                        service_id: Number(this.servicePick),
                        name: service.name,
                        description: '',
                        price: service.price,
                        commission: service.commission ?? '',
                        employee_id: '',
                    });
                    this.servicePick = '';
                },

                removeService(key) {
                    this.labor = this.labor.filter(job => job.key !== key);
                },
            }));
        });
    </script>
    @endpush
</x-app-layout>

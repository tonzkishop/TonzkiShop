<x-public-layout :store-name="$store->store_name" :title="$store->store_name.' — Motorcycle parts & service'">
    {{-- Hero --}}
    <section class="t-brand-panel">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-14 sm:py-20 grid grid-cols-1 lg:grid-cols-5 gap-10 items-center">
            <div class="lg:col-span-3">
                <p class="t-race-tag text-xs sm:text-sm"><span class="t-race-tag-bar">Motorcycle parts &amp; repair</span></p>
                <h1 class="mt-3 text-3xl sm:text-5xl font-semibold leading-tight tracking-tight text-white">
                    Check if your part is in stock <span class="t-brand-highlight">before you ride over.</span>
                </h1>
                <p class="mt-5 text-base sm:text-lg leading-relaxed max-w-xl">
                    Browse our parts with live availability, and see what our mechanics can do for your bike.
                </p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <x-button size="lg" href="#parts">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                        Check parts availability
                    </x-button>
                    <a href="#services" class="t-btn t-btn-lg border border-white/30 text-white hover:bg-white/10">See services</a>
                </div>
            </div>

            <div class="lg:col-span-2 rounded-2xl border border-white/15 bg-white/5 p-6 text-sm space-y-4">
                <img src="{{ asset('images/tonzki-logo.webp') }}" alt="{{ $store->store_name }}" class="t-brand-logo w-full h-auto" width="1999" height="855">
                <div class="font-semibold text-white">{{ $store->store_name }}</div>
                @if ($store->address)
                    <div class="flex gap-3">
                        <svg class="w-5 h-5 shrink-0 t-brand-highlight" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                        <span class="whitespace-pre-line">{{ $store->address }}</span>
                    </div>
                @endif
                @if ($store->business_email)
                    <div class="flex gap-3">
                        <svg class="w-5 h-5 shrink-0 t-brand-highlight" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>
                        <a href="mailto:{{ $store->business_email }}" class="hover:text-white underline-offset-2 hover:underline">{{ $store->business_email }}</a>
                    </div>
                @endif
                <div class="flex gap-3">
                    <svg class="w-5 h-5 shrink-0 t-brand-highlight" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                    <span>{{ $services->count() }} {{ Str::plural('service', $services->count()) }} &middot; {{ number_format($products->total()) }} parts listed</span>
                </div>
            </div>
        </div>
    </section>

    {{-- Services --}}
    <section id="services" class="scroll-mt-20 max-w-6xl mx-auto px-4 sm:px-6 py-14 sm:py-16">
        <div class="max-w-2xl">
            <h2 class="text-2xl sm:text-3xl font-semibold tracking-tight t-text-heading">Services</h2>
            <p class="mt-2 t-text-muted">Labor prices; parts are charged separately. Walk in or call ahead.</p>
        </div>

        @if ($services->isEmpty())
            <p class="mt-8 t-text-muted">Our service list is being updated — please call the shop for repairs.</p>
        @else
            <div class="mt-8 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach ($services as $service)
                    <article class="t-card rounded-xl border p-5 flex flex-col">
                        <div class="flex items-start justify-between gap-3">
                            <h3 class="font-semibold t-text-heading">{{ $service->name }}</h3>
                            <span class="t-tone-accent shrink-0 px-2.5 py-1 rounded-full text-sm font-semibold tabular-nums">@money($service->price)</span>
                        </div>
                        @if ($service->description)
                            <p class="mt-2 text-sm t-text-secondary leading-relaxed">{{ $service->description }}</p>
                        @endif
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    {{-- Parts availability --}}
    <section id="parts" class="scroll-mt-20 border-t t-border" style="background-color: var(--color-bg-hover)">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-14 sm:py-16">
            <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-6">
                <div class="max-w-2xl">
                    <h2 class="text-2xl sm:text-3xl font-semibold tracking-tight t-text-heading">Parts availability</h2>
                    <p class="mt-2 t-text-muted">Live from our shop inventory.</p>
                </div>

                <form method="GET" action="{{ route('home') }}#parts" class="flex flex-col sm:flex-row gap-2 w-full lg:w-auto" role="search">
                    <label for="part_search" class="sr-only">Search parts</label>
                    <div class="relative sm:w-72">
                        <span class="pointer-events-none absolute inset-y-0 left-0 pl-3 flex items-center t-text-muted">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                        </span>
                        <input id="part_search" type="search" name="q" value="{{ $search }}" placeholder="Part name or SKU…" class="t-input t-control t-control-icon">
                    </div>
                    <label for="part_category" class="sr-only">Category</label>
                    <select id="part_category" name="category" class="t-input t-control sm:w-44">
                        <option value="">All categories</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) $categoryId === (string) $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                    <x-button type="submit">Search</x-button>
                </form>
            </div>

            @if ($search !== '' || $categoryId)
                <p class="mt-4 text-sm t-text-muted">
                    {{ number_format($products->total()) }} {{ Str::plural('result', $products->total()) }}
                    @if ($search !== '') for "<span class="t-text-heading">{{ $search }}</span>"@endif
                    &middot; <a href="{{ route('home') }}#parts" class="t-link font-medium">Clear</a>
                </p>
            @endif

            @if ($products->isEmpty())
                <div class="mt-8 t-card rounded-xl border">
                    <x-empty-state title="No parts found" description="Try a different name, or call us — we may be able to order it in." />
                </div>
            @else
                <div class="mt-8 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                    @foreach ($products as $product)
                        @php
                            // Public wording; exact counts stay internal
                            [$label, $tone] = match (true) {
                                $product->quantity <= 0 => ['Out of stock', 'danger'],
                                $product->quantity <= $product->minimum_stock => ['Limited stock', 'warning'],
                                default => ['In stock', 'success'],
                            };
                        @endphp
                        <article class="t-card rounded-xl border overflow-hidden flex flex-col">
                            <div class="aspect-[4/3] t-surface flex items-center justify-center border-b t-border">
                                @if ($product->primary_image)
                                    <img src="{{ $product->primary_image->public_url }}" alt="{{ $product->name }}" class="w-full h-full object-cover" loading="lazy">
                                @else
                                    <svg class="w-10 h-10 t-text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg>
                                @endif
                            </div>
                            <div class="p-4 flex flex-col flex-1">
                                <div class="text-xs t-text-muted">{{ $product->category->name ?? 'Parts' }}</div>
                                <h3 class="mt-1 font-semibold t-text-heading leading-snug">{{ $product->name }}</h3>
                                <div class="mt-auto pt-4 flex items-center justify-between gap-2">
                                    <span class="text-lg font-semibold tabular-nums t-text-heading">@money($product->price)</span>
                                    <span class="t-tone-{{ $tone }} inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium whitespace-nowrap">
                                        <span class="t-dot" aria-hidden="true"></span>{{ $label }}
                                    </span>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                @if ($products->hasPages())
                    <div class="mt-8">{{ $products->links() }}</div>
                @endif
            @endif
        </div>
    </section>

    {{-- Contact --}}
    <section id="contact" class="scroll-mt-20 max-w-6xl mx-auto px-4 sm:px-6 py-14 sm:py-16">
        <div class="t-card rounded-2xl border p-6 sm:p-10 grid grid-cols-1 md:grid-cols-2 gap-8 items-center">
            <div>
                <h2 class="text-2xl font-semibold tracking-tight t-text-heading">Visit or get in touch</h2>
                <p class="mt-2 t-text-muted">Ask about a part, book a repair, or reserve something before you come in.</p>
            </div>
            <dl class="space-y-4 text-sm">
                <div>
                    <dt class="t-text-muted text-xs uppercase tracking-wider font-semibold">Address</dt>
                    <dd class="mt-1 t-text-heading whitespace-pre-line">{{ $store->address ?: 'Address coming soon' }}</dd>
                </div>
                <div>
                    <dt class="t-text-muted text-xs uppercase tracking-wider font-semibold">Email</dt>
                    <dd class="mt-1">
                        @if ($store->business_email)
                            <a href="mailto:{{ $store->business_email }}" class="t-link">{{ $store->business_email }}</a>
                        @else
                            <span class="t-text-muted">Not listed</span>
                        @endif
                    </dd>
                </div>
            </dl>
        </div>
    </section>
</x-public-layout>

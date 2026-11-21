<x-app-layout>
    <x-page-header :title="$supplier->name" :subtitle="'Supplier since '.$supplier->created_at->copy()->setTimezone('Asia/Manila')->format('F Y')" :back="route('suppliers.index', $supplier->is_active ? [] : ['status' => 'inactive'])" back-label="Suppliers">
        <x-button variant="secondary" :href="route('suppliers.edit', $supplier)">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
            Edit
        </x-button>
        @if ($supplier->email)
            <x-button :href="'mailto:'.$supplier->email">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>
                Email supplier
            </x-button>
        @endif
    </x-page-header>

    @unless ($supplier->is_active)
        <x-inactive-notice :action="route('suppliers.reactivate', $supplier)" description="This supplier is hidden from the supplier list and product forms." />
    @endunless

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6">
        <x-card class="lg:col-span-2" title="Supplier details">
            <dl>
                <div class="t-dl-row">
                    <dt class="t-dl-term">Contact person</dt>
                    <dd class="t-dl-value">{{ $supplier->contact_person ?: '—' }}</dd>
                </div>
                <div class="t-dl-row">
                    <dt class="t-dl-term">Email</dt>
                    <dd class="t-dl-value">
                        @if ($supplier->email)
                            <a href="mailto:{{ $supplier->email }}" class="t-link break-all">{{ $supplier->email }}</a>
                        @else
                            <span class="t-text-muted">Not provided</span>
                        @endif
                    </dd>
                </div>
                <div class="t-dl-row">
                    <dt class="t-dl-term">Phone</dt>
                    <dd class="t-dl-value">
                        @if ($supplier->phone)
                            <a href="tel:{{ $supplier->phone }}" class="t-link">{{ $supplier->phone }}</a>
                        @else
                            <span class="t-text-muted">Not provided</span>
                        @endif
                    </dd>
                </div>
                <div class="t-dl-row">
                    <dt class="t-dl-term">Address</dt>
                    <dd class="t-dl-value whitespace-pre-line">{{ $supplier->address ?: '—' }}</dd>
                </div>
                <div class="t-dl-row">
                    <dt class="t-dl-term">Notes</dt>
                    <dd class="t-dl-value whitespace-pre-line leading-relaxed">
                        @if ($supplier->notes)
                            {{ $supplier->notes }}
                        @else
                            <span class="t-text-muted">No notes yet.</span>
                        @endif
                    </dd>
                </div>
            </dl>
        </x-card>

        <div class="space-y-4 sm:space-y-6">
            <x-card>
                <div class="flex items-center gap-3">
                    <x-avatar :name="$supplier->name" size="lg" />
                    <div class="min-w-0">
                        <div class="font-semibold t-text-heading truncate">{{ $supplier->name }}</div>
                        <x-status-badge :status="$supplier->is_active ? 'Active' : 'Inactive'" class="mt-1" />
                    </div>
                </div>
                <dl class="mt-5 pt-4 border-t t-border-light space-y-2 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="t-text-muted">Added</dt>
                        <dd class="t-text-heading">{{ $supplier->created_at->copy()->setTimezone('Asia/Manila')->format('M j, Y') }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="t-text-muted">Last updated</dt>
                        <dd class="t-text-heading" title="{{ $supplier->updated_at->copy()->setTimezone('Asia/Manila')->format('M j, Y g:i A') }}">{{ $supplier->updated_at->diffForHumans() }}</dd>
                    </div>
                </dl>
            </x-card>

            @if ($supplier->is_active)
                <x-card>
                    <form action="{{ route('suppliers.destroy', $supplier) }}" method="POST" onsubmit="return confirm('Deactivate {{ addslashes($supplier->name) }}? They will move to the Inactive list.');">
                        @csrf
                        @method('DELETE')
                        <div class="text-sm font-medium t-text-heading">Deactivate supplier</div>
                        <p class="mt-1 text-sm t-text-muted">Moves them to the Inactive list. Their details are kept.</p>
                        <x-button type="submit" variant="secondary" size="sm" class="mt-3 hover:text-[var(--color-danger)]!">Deactivate</x-button>
                    </form>
                </x-card>
            @endif
        </div>
    </div>

    <!-- What this supplier supplies -->
    <x-card class="mt-4 sm:mt-6" title="Products supplied" :description="$products->isEmpty() ? null : $products->count().' '.Str::plural('part', $products->count()).' in inventory'" :flush="true">
        @if ($products->isEmpty())
            <x-empty-state title="No parts linked yet" description="Choose this supplier on a product's edit page to list it here.">
                <x-button variant="secondary" size="sm" :href="route('inventory.index')">Go to inventory</x-button>
            </x-empty-state>
        @else
            <div class="flex flex-wrap gap-2 px-4 sm:px-6 py-4 border-b t-border-light" aria-label="Categories supplied">
                @foreach ($categories as $category => $count)
                    <span class="t-tone-accent inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium">
                        {{ $category }} <span class="opacity-70">{{ $count }}</span>
                    </span>
                @endforeach
            </div>
            <div class="overflow-x-auto">
                <table class="t-table t-stack-table">
                    <thead>
                        <tr>
                            <th scope="col">Product</th>
                            <th scope="col">Category</th>
                            <th scope="col" class="t-num">Cost</th>
                            <th scope="col" class="t-num">In stock</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($products as $product)
                            <tr>
                                <td data-label="Product">
                                    <a href="{{ route('inventory.show', $product) }}" class="font-medium t-text-heading hover:text-[var(--color-accent)]">{{ $product->name }}</a>
                                    <div class="text-xs t-text-muted font-mono">{{ $product->sku }}</div>
                                </td>
                                <td data-label="Category">{{ $product->category->name ?? 'Uncategorized' }}</td>
                                <td data-label="Cost" class="t-num whitespace-nowrap">@money($product->cost)</td>
                                <td data-label="In stock" class="t-num t-text-heading">{{ $product->quantity }}</td>
                                <td data-label="Status"><x-status-badge :status="$product->stock_status" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-card>
</x-app-layout>

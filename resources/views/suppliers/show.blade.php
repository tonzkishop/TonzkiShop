<x-app-layout>
    <x-page-header :title="$supplier->name" :subtitle="'Supplier since '.$supplier->created_at->format('F Y')" :back="route('suppliers.index')" back-label="Suppliers">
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
                        <dd class="t-text-heading">{{ $supplier->created_at->format('M j, Y') }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="t-text-muted">Last updated</dt>
                        <dd class="t-text-heading" title="{{ $supplier->updated_at->format('M j, Y g:i A') }}">{{ $supplier->updated_at->diffForHumans() }}</dd>
                    </div>
                </dl>
            </x-card>

            <x-card>
                <form action="{{ route('suppliers.destroy', $supplier) }}" method="POST" onsubmit="return confirm('Deactivate {{ addslashes($supplier->name) }}? They will be hidden from the list.');">
                    @csrf
                    @method('DELETE')
                    <div class="text-sm font-medium t-text-heading">Deactivate supplier</div>
                    <p class="mt-1 text-sm t-text-muted">Hides them from the supplier list. Their details are kept.</p>
                    <x-button type="submit" variant="secondary" size="sm" class="mt-3 hover:text-[var(--color-danger)]!">Deactivate</x-button>
                </form>
            </x-card>
        </div>
    </div>
</x-app-layout>

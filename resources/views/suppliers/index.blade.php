<x-app-layout>
    <x-page-header title="Suppliers" subtitle="Who you buy parts from, and how to reach them.">
        <x-button :href="route('suppliers.create')">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
            Add supplier
        </x-button>
    </x-page-header>

    <x-card :flush="true">
        <!-- Toolbar -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 px-4 sm:px-6 py-4 border-b t-border">
            <form action="{{ route('suppliers.index') }}" method="GET" class="relative flex-1 max-w-md" role="search">
                <span class="pointer-events-none absolute inset-y-0 left-0 pl-3 flex items-center t-text-muted">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                </span>
                <label for="supplier_search" class="sr-only">Search suppliers</label>
                <input id="supplier_search" type="search" name="search" value="{{ request('search') }}" placeholder="Name, email, or contact person…" class="t-input t-control t-control-icon">
                @if ($status === 'inactive')
                    <input type="hidden" name="status" value="inactive">
                @endif
            </form>
            <div class="flex flex-wrap items-center gap-3 text-sm t-text-muted">
                @if (request('search'))
                    <a href="{{ route('suppliers.index', array_filter(['status' => $status === 'inactive' ? 'inactive' : null])) }}" class="font-medium t-link">Clear search</a>
                @endif
                <x-status-switch route="suppliers.index" :status="$status" :counts="$counts" label="Supplier status" />
            </div>
        </div>

        @if ($suppliers->isEmpty())
            @if (request('search'))
                <x-empty-state title="No suppliers match" description="Try a different name, email, or contact person.">
                    <x-button variant="secondary" size="sm" :href="route('suppliers.index', array_filter(['status' => $status === 'inactive' ? 'inactive' : null]))">Clear search</x-button>
                </x-empty-state>
            @elseif ($status === 'inactive')
                <x-empty-state title="No inactive suppliers" description="Suppliers you deactivate show up here, so you can bring them back later." />
            @else
                <x-empty-state title="No suppliers yet" description="Keep supplier contacts handy for when stock runs low.">
                    <x-button size="sm" :href="route('suppliers.create')">Add supplier</x-button>
                </x-empty-state>
            @endif
        @else
            <div class="overflow-x-auto">
                <table class="t-table t-stack-table">
                    <thead>
                        <tr>
                            <th scope="col">Supplier</th>
                            <th scope="col">Contact person</th>
                            <th scope="col">Phone</th>
                            <th scope="col" class="t-num">Products</th>
                            <th scope="col"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($suppliers as $supplier)
                            <tr>
                                <td data-label="Supplier">
                                    <a href="{{ route('suppliers.show', $supplier) }}" class="flex items-center gap-3 group">
                                        <x-avatar :name="$supplier->name" />
                                        <span class="min-w-0 text-left">
                                            <span class="block font-medium t-text-heading group-hover:text-[var(--color-accent)] transition-colors">{{ $supplier->name }}</span>
                                            <span class="block text-xs t-text-muted truncate">{{ $supplier->email ?? 'No email' }}</span>
                                        </span>
                                    </a>
                                </td>
                                <td data-label="Contact" class="t-text-heading">{{ $supplier->contact_person ?? '—' }}</td>
                                <td data-label="Phone" class="whitespace-nowrap">
                                    @if ($supplier->phone)
                                        <a href="tel:{{ $supplier->phone }}" class="hover:text-[var(--color-accent)]">{{ $supplier->phone }}</a>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td data-label="Products" class="t-num t-text-heading">{{ $supplier->products_count }}</td>
                                <td data-label="Actions" class="text-right">
                                    <div class="flex items-center justify-end gap-1">
                                        @if ($supplier->is_active)
                                            <x-button variant="ghost" size="sm" :href="route('suppliers.edit', $supplier)">Edit<span class="sr-only"> {{ $supplier->name }}</span></x-button>
                                            <form action="{{ route('suppliers.destroy', $supplier) }}" method="POST" onsubmit="return confirm('Deactivate {{ addslashes($supplier->name) }}? They will move to the Inactive list.');">
                                                @csrf
                                                @method('DELETE')
                                                <x-button type="submit" variant="ghost" size="sm" class="hover:text-[var(--color-danger)]!">Deactivate<span class="sr-only"> {{ $supplier->name }}</span></x-button>
                                            </form>
                                        @else
                                            <form action="{{ route('suppliers.remove', $supplier) }}" method="POST" onsubmit="return confirm('Remove this supplier from the list? Existing product links will be preserved.');">
                                                @csrf
                                                @method('DELETE')
                                                <x-button type="submit" variant="ghost" size="sm" class="t-tap w-20 text-[var(--color-danger)]! hover:bg-[var(--color-danger-bg)]!">Remove<span class="sr-only"> {{ $supplier->name }}</span></x-button>
                                            </form>
                                            <form action="{{ route('suppliers.reactivate', $supplier) }}" method="POST">
                                                @csrf
                                                @method('PATCH')
                                                <x-button type="submit" variant="ghost" size="sm" class="hover:text-[var(--color-success)]!">Reactivate<span class="sr-only"> {{ $supplier->name }}</span></x-button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if ($suppliers->hasPages())
            <div class="px-4 sm:px-6 py-4 border-t t-border">
                {{ $suppliers->links() }}
            </div>
        @endif
    </x-card>
</x-app-layout>

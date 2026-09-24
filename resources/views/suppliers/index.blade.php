<x-app-layout>
    <x-page-header title="Suppliers" subtitle="Manage your suppliers and vendors">
        <a href="{{ route('suppliers.create') }}" class="t-btn-accent px-4 py-2 rounded-lg font-medium text-sm transition-colors shadow-sm inline-flex items-center">
            <svg class="w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
            Add Supplier
        </a>
    </x-page-header>

    @if(session('success'))
        <div class="mb-6 p-4 t-success-bg border t-success rounded-lg text-sm flex items-center gap-2">
            <svg class="w-5 h-5 t-success shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
            {{ session('success') }}
        </div>
    @endif

    <x-card>
        <!-- Search -->
        <div class="mb-6 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <form action="{{ route('suppliers.index') }}" method="GET" class="w-full sm:w-1/2 md:w-1/3 relative">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg class="h-5 w-5 t-text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                </div>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search suppliers..." class="pl-10 w-full rounded-md t-border shadow-sm t-input sm:text-sm">
            </form>
            <div class="text-sm t-text-muted">
                {{ $suppliers->total() }} {{ Str::plural('supplier', $suppliers->total()) }}
            </div>
        </div>

        <!-- Table -->
        <div class="overflow-x-auto -mx-4 sm:-mx-6">
            <table class="w-full text-sm text-left t-stack-table">
                <thead class="text-xs uppercase t-table-head border-b">
                    <tr>
                        <th scope="col" class="px-6 py-3 font-semibold">Name</th>
                        <th scope="col" class="px-6 py-3 font-semibold">Contact Person</th>
                        <th scope="col" class="px-6 py-3 font-semibold">Email</th>
                        <th scope="col" class="px-6 py-3 font-semibold">Phone</th>
                        <th scope="col" class="px-6 py-3 font-semibold text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($suppliers as $supplier)
                        <tr class="t-table-row border-b">
                            <td data-label="Name" class="px-6 py-4 font-semibold t-text-heading">
                                <a href="{{ route('suppliers.show', $supplier) }}" class="hover:text-[var(--color-accent)] transition-colors">
                                    {{ $supplier->name }}
                                </a>
                            </td>
                            <td data-label="Contact" class="px-6 py-4 t-text-secondary">
                                {{ $supplier->contact_person ?? '—' }}
                            </td>
                            <td data-label="Email" class="px-6 py-4 t-text-secondary">
                                {{ $supplier->email ?? '—' }}
                            </td>
                            <td data-label="Phone" class="px-6 py-4 t-text-secondary">
                                {{ $supplier->phone ?? '—' }}
                            </td>
                            <td data-label="Actions" class="px-6 py-4 text-right">
                                <div class="flex items-center justify-end gap-3">
                                    <a href="{{ route('suppliers.edit', $supplier) }}" class="font-medium t-link transition-colors">Edit</a>
                                    <form action="{{ route('suppliers.destroy', $supplier) }}" method="POST" class="inline-block" onsubmit="return confirm('Are you sure you want to deactivate this supplier?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="font-medium t-danger hover:opacity-75 transition-colors">Deactivate</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr class="t-table-row">
                            <td colspan="5" class="px-6 py-12 text-center">
                                <div class="flex flex-col items-center justify-center">
                                    <svg class="w-12 h-12 opacity-50 mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" /></svg>
                                    <span class="t-text-muted font-medium">No suppliers found.</span>
                                    @if(request('search'))
                                        <a href="{{ route('suppliers.index') }}" class="mt-2 t-link text-sm">Clear search</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($suppliers->hasPages())
            <div class="mt-6">
                {{ $suppliers->links() }}
            </div>
        @endif
    </x-card>
</x-app-layout>

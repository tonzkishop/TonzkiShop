<x-app-layout>
    <x-page-header title="Customers" subtitle="Manage your customer directory">
        <a href="{{ route('customers.create') }}" class="t-btn-accent px-4 py-2 rounded-lg font-medium text-sm transition-colors shadow-sm inline-flex items-center">
            <svg class="w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
            Add Customer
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
            <form action="{{ route('customers.index') }}" method="GET" class="w-full sm:w-1/2 md:w-1/3 relative">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg class="h-5 w-5 t-text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                </div>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search customers..." class="pl-10 w-full rounded-md t-border shadow-sm t-input sm:text-sm">
            </form>
            <div class="text-sm t-text-muted">
                {{ $customers->total() }} {{ Str::plural('customer', $customers->total()) }}
            </div>
        </div>

        <!-- Table -->
        <div class="overflow-x-auto -mx-4 sm:-mx-6">
            <table class="w-full text-sm text-left t-stack-table">
                <thead class="text-xs uppercase t-table-head border-b">
                    <tr>
                        <th scope="col" class="px-6 py-3 font-semibold">Name</th>
                        <th scope="col" class="px-6 py-3 font-semibold">Email</th>
                        <th scope="col" class="px-6 py-3 font-semibold">Phone</th>
                        <th scope="col" class="px-6 py-3 font-semibold">Orders</th>
                        <th scope="col" class="px-6 py-3 font-semibold">Total Spent</th>
                        <th scope="col" class="px-6 py-3 font-semibold text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($customers as $customer)
                        <tr class="t-table-row border-b">
                            <td data-label="Name" class="px-6 py-4 font-semibold t-text-heading">
                                <a href="{{ route('customers.show', $customer) }}" class="hover:text-[var(--color-accent)] transition-colors">
                                    {{ $customer->name }}
                                </a>
                            </td>
                            <td data-label="Email" class="px-6 py-4 t-text-secondary">
                                {{ $customer->email ?? '—' }}
                            </td>
                            <td data-label="Phone" class="px-6 py-4 t-text-secondary">
                                {{ $customer->phone ?? '—' }}
                            </td>
                            <td data-label="Orders" class="px-6 py-4 t-text-heading">
                                {{ $customer->order_count }}
                            </td>
                            <td data-label="Total Spent" class="px-6 py-4 t-text-heading">
                                ${{ number_format($customer->total_spent, 2) }}
                            </td>
                            <td data-label="Actions" class="px-6 py-4 text-right">
                                <div class="flex items-center justify-end gap-3">
                                    <a href="{{ route('customers.edit', $customer) }}" class="font-medium t-link transition-colors">Edit</a>
                                    <form action="{{ route('customers.destroy', $customer) }}" method="POST" class="inline-block" onsubmit="return confirm('Are you sure you want to deactivate this customer?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="font-medium t-danger hover:opacity-75 transition-colors">Deactivate</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr class="t-table-row">
                            <td colspan="6" class="px-6 py-12 text-center">
                                <div class="flex flex-col items-center justify-center">
                                    <svg class="w-12 h-12 opacity-50 mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                                    <span class="t-text-muted font-medium">No customers found.</span>
                                    @if(request('search'))
                                        <a href="{{ route('customers.index') }}" class="mt-2 t-link text-sm">Clear search</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($customers->hasPages())
            <div class="mt-6">
                {{ $customers->links() }}
            </div>
        @endif
    </x-card>
</x-app-layout>

<x-app-layout>
    <x-page-header title="Customers" subtitle="Your customer directory and their purchase history.">
        <x-button :href="route('customers.create')">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
            Add customer
        </x-button>
    </x-page-header>

    <x-card :flush="true">
        <!-- Toolbar -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 px-4 sm:px-6 py-4 border-b t-border">
            <form action="{{ route('customers.index') }}" method="GET" class="relative flex-1 max-w-md" role="search">
                <span class="pointer-events-none absolute inset-y-0 left-0 pl-3 flex items-center t-text-muted">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                </span>
                <label for="customer_search" class="sr-only">Search customers</label>
                <input id="customer_search" type="search" name="search" value="{{ request('search') }}" placeholder="Name, email, or phone…" class="t-input t-control t-control-icon">
            </form>
            <div class="flex items-center gap-3 text-sm t-text-muted">
                @if (request('search'))
                    <a href="{{ route('customers.index') }}" class="font-medium t-link">Clear search</a>
                @endif
                <span>{{ number_format($customers->total()) }} {{ Str::plural('customer', $customers->total()) }}</span>
            </div>
        </div>

        @if ($customers->isEmpty())
            @if (request('search'))
                <x-empty-state title="No customers match" description="Try a different name, email, or phone number.">
                    <x-button variant="secondary" size="sm" :href="route('customers.index')">Clear search</x-button>
                </x-empty-state>
            @else
                <x-empty-state title="No customers yet" description="Add customers to track who buys what.">
                    <x-button size="sm" :href="route('customers.create')">Add customer</x-button>
                </x-empty-state>
            @endif
        @else
            <div class="overflow-x-auto">
                <table class="t-table t-stack-table">
                    <thead>
                        <tr>
                            <th scope="col">Customer</th>
                            <th scope="col">Phone</th>
                            <th scope="col" class="t-num">Orders</th>
                            <th scope="col" class="t-num">Total spent</th>
                            <th scope="col"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($customers as $customer)
                            <tr>
                                <td data-label="Customer">
                                    <a href="{{ route('customers.show', $customer) }}" class="flex items-center gap-3 group">
                                        <x-avatar :name="$customer->name" />
                                        <span class="min-w-0 text-left">
                                            <span class="block font-medium t-text-heading group-hover:text-[var(--color-accent)] transition-colors">{{ $customer->name }}</span>
                                            <span class="block text-xs t-text-muted truncate">{{ $customer->email ?? 'No email' }}</span>
                                        </span>
                                    </a>
                                </td>
                                <td data-label="Phone" class="whitespace-nowrap">{{ $customer->phone ?? '—' }}</td>
                                <td data-label="Orders" class="t-num t-text-heading">{{ $customer->order_count }}</td>
                                <td data-label="Total spent" class="t-num font-semibold t-text-heading whitespace-nowrap">@money($customer->total_spent)</td>
                                <td data-label="Actions" class="text-right">
                                    <div class="flex items-center justify-end gap-1">
                                        <x-button variant="ghost" size="sm" :href="route('customers.edit', $customer)">Edit<span class="sr-only"> {{ $customer->name }}</span></x-button>
                                        <form action="{{ route('customers.destroy', $customer) }}" method="POST" onsubmit="return confirm('Deactivate {{ addslashes($customer->name) }}? They will be hidden from the directory.');">
                                            @csrf
                                            @method('DELETE')
                                            <x-button type="submit" variant="ghost" size="sm" class="hover:text-[var(--color-danger)]!">Deactivate<span class="sr-only"> {{ $customer->name }}</span></x-button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if ($customers->hasPages())
            <div class="px-4 sm:px-6 py-4 border-t t-border">
                {{ $customers->links() }}
            </div>
        @endif
    </x-card>
</x-app-layout>

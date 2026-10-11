<x-app-layout>
    @php
        $totalSpent = $customer->total_spent;
        $orderCount = $customer->order_count;
        $completedCount = $recentSales->where('status', 'completed')->count();
        $lastOrder = $recentSales->first();
    @endphp

    <x-page-header :title="$customer->name" :subtitle="'Customer since '.$customer->created_at->format('F Y')" :back="route('customers.index')" back-label="Customers">
        <x-button variant="secondary" :href="route('customers.edit', $customer)">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
            Edit
        </x-button>
        <x-button :href="route('sales.create')">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
            New sale
        </x-button>
    </x-page-header>

    <!-- Quick stats -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-6 mb-4 sm:mb-6">
        <x-stat-card label="Total spent" :value="\App\Support\Money::format($totalSpent)" tone="accent">
            <x-slot name="icon"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg></x-slot>
            completed orders only
        </x-stat-card>
        <x-stat-card label="Orders" :value="number_format($orderCount)" tone="success">
            <x-slot name="icon"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" /></svg></x-slot>
            @if ($completedCount > 0)
                avg @money($totalSpent / max($completedCount, 1)) per completed order
            @endif
        </x-stat-card>
        <x-stat-card label="Last purchase" :value="$lastOrder ? $lastOrder->created_at->diffForHumans() : 'Never'" tone="neutral">
            <x-slot name="icon"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg></x-slot>
            @if ($lastOrder)
                {{ $lastOrder->created_at->format('M j, Y') }}
            @endif
        </x-stat-card>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6">
        <!-- Contact -->
        <div class="space-y-4 sm:space-y-6">
            <x-card title="Contact">
                <div class="flex items-center gap-3 mb-5">
                    <x-avatar :name="$customer->name" size="lg" />
                    <div class="min-w-0">
                        <div class="font-semibold t-text-heading truncate">{{ $customer->name }}</div>
                        <x-status-badge :status="$customer->is_active ? 'Active' : 'Inactive'" class="mt-1" />
                    </div>
                </div>

                <dl class="space-y-4 text-sm">
                    <div>
                        <dt class="text-xs t-text-muted">Email</dt>
                        <dd class="mt-0.5">
                            @if ($customer->email)
                                <a href="mailto:{{ $customer->email }}" class="t-link break-all">{{ $customer->email }}</a>
                            @else
                                <span class="t-text-muted">Not provided</span>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs t-text-muted">Phone</dt>
                        <dd class="mt-0.5">
                            @if ($customer->phone)
                                <a href="tel:{{ $customer->phone }}" class="t-link">{{ $customer->phone }}</a>
                            @else
                                <span class="t-text-muted">Not provided</span>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs t-text-muted">Address</dt>
                        <dd class="mt-0.5 t-text-heading whitespace-pre-line">{{ $customer->address ?: '—' }}</dd>
                    </div>
                </dl>
            </x-card>

            <x-card>
                <form action="{{ route('customers.destroy', $customer) }}" method="POST" onsubmit="return confirm('Deactivate {{ addslashes($customer->name) }}? They will be hidden from the directory.');">
                    @csrf
                    @method('DELETE')
                    <div class="text-sm font-medium t-text-heading">Deactivate customer</div>
                    <p class="mt-1 text-sm t-text-muted">Hides them from the directory and new sales. Past orders are kept.</p>
                    <x-button type="submit" variant="secondary" size="sm" class="mt-3 hover:text-[var(--color-danger)]!">Deactivate</x-button>
                </form>
            </x-card>
        </div>

        <!-- Purchase history -->
        <x-card class="lg:col-span-2" title="Purchase history" :description="$orderCount > $recentSales->count() ? 'Latest '.$recentSales->count().' of '.$orderCount.' orders' : null" :flush="true">
            @if ($recentSales->isEmpty())
                <x-empty-state title="No purchases yet" description="Orders for this customer will appear here.">
                    <x-button size="sm" :href="route('sales.create')">New sale</x-button>
                </x-empty-state>
            @else
                <div class="overflow-x-auto">
                    <table class="t-table t-stack-table">
                        <thead>
                            <tr>
                                <th scope="col">Order</th>
                                <th scope="col">Date</th>
                                <th scope="col" class="t-num">Items</th>
                                <th scope="col">Status</th>
                                <th scope="col" class="t-num">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentSales as $sale)
                                <tr>
                                    <td data-label="Order"><a href="{{ route('sales.show', $sale) }}" class="font-semibold t-text-heading hover:text-[var(--color-accent)]">{{ $sale->order_number }}</a></td>
                                    <td data-label="Date" class="whitespace-nowrap">{{ $sale->created_at->format('M j, Y') }}</td>
                                    <td data-label="Items" class="t-num">{{ $sale->items->sum('quantity') }}</td>
                                    <td data-label="Status"><x-status-badge :status="$sale->status" /></td>
                                    <td data-label="Total" class="t-num font-semibold t-text-heading whitespace-nowrap">@money($sale->total)</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>
    </div>
</x-app-layout>

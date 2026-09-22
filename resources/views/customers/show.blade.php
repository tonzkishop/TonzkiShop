<x-app-layout>
    <x-page-header title="Customer Details" subtitle="Customers / {{ $customer->name }}">
        <a href="{{ route('customers.edit', $customer) }}" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-medium text-sm transition-colors shadow-sm">
            Edit Customer
        </a>
    </x-page-header>

    @if(session('success'))
        <div class="mb-6 p-4 bg-green-50 border border-green-200 text-green-700 rounded-lg text-sm flex items-center gap-2">
            <svg class="w-5 h-5 text-green-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
            {{ session('success') }}
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Customer Info -->
        <x-card class="lg:col-span-2">
            <x-slot name="header">Customer Information</x-slot>

            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-8 gap-y-6">
                <div>
                    <dt class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1">Full Name</dt>
                    <dd class="text-base font-medium text-gray-900">{{ $customer->name }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1">Email</dt>
                    <dd class="text-base text-gray-900">
                        @if($customer->email)
                            <a href="mailto:{{ $customer->email }}" class="text-blue-600 hover:underline">{{ $customer->email }}</a>
                        @else
                            —
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1">Phone</dt>
                    <dd class="text-base text-gray-900">
                        @if($customer->phone)
                            <a href="tel:{{ $customer->phone }}" class="text-blue-600 hover:underline">{{ $customer->phone }}</a>
                        @else
                            —
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1">Status</dt>
                    <dd>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $customer->is_active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                            {{ $customer->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1">Address</dt>
                    <dd class="text-base text-gray-900">{{ $customer->address ?? '—' }}</dd>
                </div>
            </dl>
        </x-card>

        <!-- Stats Sidebar -->
        <div class="space-y-6">
            <x-card>
                <x-slot name="header">Purchase Summary</x-slot>
                <div class="space-y-4">
                    <div class="border border-gray-200 rounded-lg p-4 relative">
                        <div class="absolute top-4 right-4 w-2 h-2 rounded-full bg-blue-500"></div>
                        <div class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1">Total Spent</div>
                        <div class="text-2xl font-semibold text-gray-900">${{ number_format($customer->total_spent, 2) }}</div>
                    </div>
                    <div class="border border-gray-200 rounded-lg p-4 relative">
                        <div class="absolute top-4 right-4 w-2 h-2 rounded-full bg-amber-500"></div>
                        <div class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1">Total Orders</div>
                        <div class="text-2xl font-semibold text-gray-900">{{ $customer->order_count }}</div>
                    </div>
                </div>
                <div class="mt-4 text-xs text-gray-500 space-y-1">
                    <div>Customer since {{ $customer->created_at->format('M d, Y') }}</div>
                    <div>Updated {{ $customer->updated_at->diffForHumans() }}</div>
                </div>
            </x-card>

            <x-card>
                <x-slot name="header">Actions</x-slot>
                <div class="space-y-3">
                    <a href="{{ route('customers.edit', $customer) }}" class="w-full inline-flex items-center justify-center px-4 py-2 border border-gray-300 bg-white text-gray-700 rounded-lg text-sm font-medium shadow-sm hover:bg-gray-50 transition-colors">
                        <svg class="w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                        Edit Customer
                    </a>
                    <form action="{{ route('customers.destroy', $customer) }}" method="POST" onsubmit="return confirm('Are you sure you want to deactivate this customer?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="w-full inline-flex items-center justify-center px-4 py-2 border border-red-300 bg-white text-red-700 rounded-lg text-sm font-medium shadow-sm hover:bg-red-50 transition-colors">
                            <svg class="w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" /></svg>
                            Deactivate
                        </button>
                    </form>
                </div>
            </x-card>
        </div>
    </div>

    <!-- Purchase History -->
    <div class="mt-8">
        <x-card>
            <x-slot name="header">Purchase History</x-slot>

            <div class="overflow-x-auto -mx-6">
                <table class="w-full text-sm text-left text-gray-500">
                    <thead class="text-xs text-gray-500 uppercase bg-gray-50 border-b border-gray-200">
                        <tr>
                            <th scope="col" class="px-6 py-3 font-semibold">Order #</th>
                            <th scope="col" class="px-6 py-3 font-semibold">Date</th>
                            <th scope="col" class="px-6 py-3 font-semibold">Items</th>
                            <th scope="col" class="px-6 py-3 font-semibold">Total</th>
                            <th scope="col" class="px-6 py-3 font-semibold">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentSales as $sale)
                            <tr class="bg-white border-b border-gray-100 hover:bg-gray-50 transition-colors">
                                <td class="px-6 py-4 font-semibold text-gray-900">
                                    {{ $sale->order_number }}
                                </td>
                                <td class="px-6 py-4">
                                    {{ $sale->created_at->format('M d, Y') }}
                                </td>
                                <td class="px-6 py-4">
                                    {{ $sale->items->count() }} {{ Str::plural('item', $sale->items->count()) }}
                                </td>
                                <td class="px-6 py-4 text-gray-900 font-medium">
                                    ${{ number_format($sale->total, 2) }}
                                </td>
                                <td class="px-6 py-4">
                                    @php
                                        $statusClasses = match($sale->status) {
                                            'completed' => 'bg-green-100 text-green-800',
                                            'pending' => 'bg-yellow-100 text-yellow-800',
                                            'cancelled' => 'bg-red-100 text-red-800',
                                            default => 'bg-gray-100 text-gray-800',
                                        };
                                    @endphp
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $statusClasses }}">
                                        {{ ucfirst($sale->status) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr class="bg-white">
                                <td colspan="5" class="px-6 py-12 text-center">
                                    <div class="flex flex-col items-center justify-center">
                                        <svg class="w-12 h-12 text-gray-300 mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" /></svg>
                                        <span class="text-gray-500 font-medium">No purchase history yet.</span>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
</x-app-layout>

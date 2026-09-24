<x-app-layout>
    <x-page-header title="Sales History" subtitle="View and manage all sales transactions">
        <a href="{{ route('sales.create') }}" class="t-btn-accent px-4 py-2 rounded-lg font-medium text-sm transition-colors shadow-sm inline-flex items-center">
            <svg class="w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
            New Sale
        </a>
    </x-page-header>

    @if(session('success'))
        <div class="mb-6 p-4 t-success-bg border t-success rounded-lg text-sm flex items-center gap-2">
            <svg class="w-5 h-5 t-success shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
            {{ session('success') }}
        </div>
    @endif

    <!-- Status Tabs -->
    <div class="mb-6 border-b t-border">
        <nav class="-mb-px flex space-x-8" aria-label="Tabs">
            @php
                $currentStatus = request('status', 'all');
            @endphp
            
            <a href="{{ route('sales.index') }}" class="{{ $currentStatus === 'all' ? 'border-[var(--color-accent)] t-text-primary' : 'border-transparent t-text-muted hover:t-border-light hover:t-text-primary' }} whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm transition-colors">
                All Orders <span class="{{ $currentStatus === 'all' ? 't-accent-bg' : 't-badge' }} ml-2 py-0.5 px-2.5 rounded-full text-xs">{{ $counts['all'] }}</span>
            </a>
            
            <a href="{{ route('sales.index', ['status' => 'completed']) }}" class="{{ $currentStatus === 'completed' ? 'border-[var(--color-accent)] t-text-primary' : 'border-transparent t-text-muted hover:t-border-light hover:t-text-primary' }} whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm transition-colors">
                Completed <span class="{{ $currentStatus === 'completed' ? 't-accent-bg' : 't-badge' }} ml-2 py-0.5 px-2.5 rounded-full text-xs">{{ $counts['completed'] }}</span>
            </a>
            
            <a href="{{ route('sales.index', ['status' => 'pending']) }}" class="{{ $currentStatus === 'pending' ? 'border-[var(--color-accent)] t-text-primary' : 'border-transparent t-text-muted hover:t-border-light hover:t-text-primary' }} whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm transition-colors">
                Pending <span class="{{ $currentStatus === 'pending' ? 't-accent-bg' : 't-badge' }} ml-2 py-0.5 px-2.5 rounded-full text-xs">{{ $counts['pending'] }}</span>
            </a>

            <a href="{{ route('sales.index', ['status' => 'cancelled']) }}" class="{{ $currentStatus === 'cancelled' ? 'border-[var(--color-accent)] t-text-primary' : 'border-transparent t-text-muted hover:t-border-light hover:t-text-primary' }} whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm transition-colors">
                Cancelled <span class="{{ $currentStatus === 'cancelled' ? 't-accent-bg' : 't-badge' }} ml-2 py-0.5 px-2.5 rounded-full text-xs">{{ $counts['cancelled'] }}</span>
            </a>
        </nav>
    </div>

    <x-card>
        <!-- Search and filters -->
        <div class="mb-6 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <form action="{{ route('sales.index') }}" method="GET" class="w-full sm:w-1/2 md:w-1/3 relative">
                @if(request('status'))
                    <input type="hidden" name="status" value="{{ request('status') }}">
                @endif
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg class="h-5 w-5 t-text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                </div>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by order number or customer..." class="pl-10 w-full rounded-md t-border shadow-sm t-input sm:text-sm">
            </form>
        </div>

        <!-- Table -->
        <div class="overflow-x-auto -mx-4 sm:-mx-6">
            <table class="w-full text-sm text-left t-stack-table">
                <thead class="text-xs uppercase t-table-head border-b">
                    <tr>
                        <th scope="col" class="px-6 py-3 font-semibold">Order Number</th>
                        <th scope="col" class="px-6 py-3 font-semibold">Date</th>
                        <th scope="col" class="px-6 py-3 font-semibold">Customer</th>
                        <th scope="col" class="px-6 py-3 font-semibold">Status</th>
                        <th scope="col" class="px-6 py-3 font-semibold">Total</th>
                        <th scope="col" class="px-6 py-3 font-semibold text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($sales as $sale)
                        <tr class="t-table-row border-b">
                            <td data-label="Order" class="px-6 py-4 font-semibold t-text-heading">
                                <a href="{{ route('sales.show', $sale) }}" class="hover:text-[var(--color-accent)] transition-colors">
                                    {{ $sale->order_number }}
                                </a>
                            </td>
                            <td data-label="Date" class="px-6 py-4 t-text-secondary">
                                {{ $sale->created_at->format('M d, Y g:i A') }}
                            </td>
                            <td data-label="Customer" class="px-6 py-4">
                                @if($sale->customer)
                                    <a href="{{ route('customers.show', $sale->customer) }}" class="t-text-primary hover:text-[var(--color-accent)] hover:underline">
                                        {{ $sale->customer->name }}
                                    </a>
                                @else
                                    <span class="t-text-secondary">Walk-in Customer</span>
                                @endif
                            </td>
                            <td data-label="Status" class="px-6 py-4">
                                @php
                                    $statusClasses = match($sale->status) {
                                        'completed' => 't-success-bg',
                                        'pending' => 't-warning-bg',
                                        'cancelled' => 't-danger-bg',
                                        default => 't-badge',
                                    };
                                @endphp
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $statusClasses }} border">
                                    {{ ucfirst($sale->status) }}
                                </span>
                            </td>
                            <td data-label="Total" class="px-6 py-4 t-text-heading font-semibold">
                                ${{ number_format($sale->total, 2) }}
                            </td>
                            <td data-label="Actions" class="px-6 py-4 text-right space-x-3">
                                <a href="{{ route('sales.show', $sale) }}" class="font-medium t-link">View details</a>
                            </td>
                        </tr>
                    @empty
                        <tr class="t-table-row">
                            <td colspan="6" class="px-6 py-12 text-center t-text-muted">
                                <div class="flex flex-col items-center justify-center">
                                    <svg class="w-12 h-12 opacity-50 mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" /></svg>
                                    <span class="t-text-secondary">No sales found matching your criteria.</span>
                                    @if(request('search') || request('status'))
                                        <a href="{{ route('sales.index') }}" class="mt-2 t-link">Clear filters</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-6">
            {{ $sales->links() }}
        </div>
    </x-card>
</x-app-layout>

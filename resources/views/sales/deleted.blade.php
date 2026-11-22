<x-app-layout>
    <x-page-header title="Recently Deleted" :back="route('sales.index')" back-label="Sales">
        @unless ($sales->isEmpty())
            <form method="POST" action="{{ route('sales.deleted.restore-all') }}" onsubmit="return confirm('Recover all deleted transactions and reapply their stock and financial effects?');">
                @csrf
                @method('PATCH')
                <x-button type="submit" variant="secondary">Recover all</x-button>
            </form>
            <form method="POST" action="{{ route('sales.deleted.purge-all') }}" onsubmit="return confirm('Permanently delete all transactions in Recently Deleted? This cannot be undone.');">
                @csrf
                @method('DELETE')
                <x-button type="submit" variant="danger">Delete all permanently</x-button>
            </form>
        @endunless
    </x-page-header>

    <x-card :flush="true">
        @if ($sales->isEmpty())
            <x-empty-state title="No deleted transactions" description="Deleted sales, returns, and exchanges will appear here." />
        @else
            <div class="overflow-x-auto">
                <table class="t-table t-stack-table">
                    <thead>
                        <tr>
                            <th scope="col">Transaction</th>
                            <th scope="col">Customer</th>
                            <th scope="col">Deleted</th>
                            <th scope="col" class="t-num">Total</th>
                            <th scope="col" class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($sales as $sale)
                            <tr>
                                <td data-label="Transaction">
                                    <div class="font-medium t-text-heading">{{ $sale->order_number }}</div>
                                    <div class="text-xs t-text-muted">{{ $sale->type_label }}</div>
                                </td>
                                <td data-label="Customer">{{ $sale->customer_label }}</td>
                                <td data-label="Deleted" class="whitespace-nowrap">{{ $sale->deleted_at->copy()->setTimezone('Asia/Manila')->format('M j, Y g:i A') }}</td>
                                <td data-label="Total" class="t-num whitespace-nowrap">@money($sale->total)</td>
                                <td data-label="Actions" class="text-right">
                                    <div class="flex flex-wrap justify-end gap-2">
                                        <form method="POST" action="{{ route('sales.deleted.restore', $sale) }}">
                                            @csrf
                                            @method('PATCH')
                                            <x-button type="submit" variant="secondary" size="sm" :aria-label="'Recover '.$sale->order_number">Recover</x-button>
                                        </form>
                                        <form method="POST" action="{{ route('sales.deleted.purge', $sale) }}" onsubmit="return confirm('Permanently delete this transaction? This cannot be undone.');">
                                            @csrf
                                            @method('DELETE')
                                            <x-button type="submit" variant="ghost" size="sm" class="t-danger" :aria-label="'Permanently delete '.$sale->order_number">Delete permanently</x-button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if ($sales->hasPages())
            <div class="px-4 sm:px-6 py-4 border-t t-border">{{ $sales->links() }}</div>
        @endif
    </x-card>
</x-app-layout>

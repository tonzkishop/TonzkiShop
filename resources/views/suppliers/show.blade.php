<x-app-layout>
    <x-page-header title="Supplier Details" subtitle="Suppliers / {{ $supplier->name }}">
        <a href="{{ route('suppliers.edit', $supplier) }}" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-medium text-sm transition-colors shadow-sm">
            Edit Supplier
        </a>
    </x-page-header>

    @if(session('success'))
        <div class="mb-6 p-4 bg-green-50 border border-green-200 text-green-700 rounded-lg text-sm flex items-center gap-2">
            <svg class="w-5 h-5 text-green-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
            {{ session('success') }}
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Supplier Info Card -->
        <x-card class="lg:col-span-2">
            <x-slot name="header">Supplier Information</x-slot>

            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-8 gap-y-6">
                <div>
                    <dt class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1">Supplier Name</dt>
                    <dd class="text-base font-medium text-gray-900">{{ $supplier->name }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1">Contact Person</dt>
                    <dd class="text-base font-medium text-gray-900">{{ $supplier->contact_person ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1">Email</dt>
                    <dd class="text-base text-gray-900">
                        @if($supplier->email)
                            <a href="mailto:{{ $supplier->email }}" class="text-blue-600 hover:underline">{{ $supplier->email }}</a>
                        @else
                            —
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1">Phone</dt>
                    <dd class="text-base text-gray-900">
                        @if($supplier->phone)
                            <a href="tel:{{ $supplier->phone }}" class="text-blue-600 hover:underline">{{ $supplier->phone }}</a>
                        @else
                            —
                        @endif
                    </dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1">Address</dt>
                    <dd class="text-base text-gray-900">{{ $supplier->address ?? '—' }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1">Notes</dt>
                    <dd class="text-base text-gray-600 leading-relaxed">{{ $supplier->notes ?? 'No additional notes.' }}</dd>
                </div>
            </dl>
        </x-card>

        <!-- Quick Stats Sidebar -->
        <div class="space-y-6">
            <x-card>
                <x-slot name="header">Status</x-slot>
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $supplier->is_active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                        {{ $supplier->is_active ? 'Active' : 'Inactive' }}
                    </span>
                </div>
                <div class="mt-4 text-xs text-gray-500 space-y-1">
                    <div>Added {{ $supplier->created_at->format('M d, Y') }}</div>
                    <div>Updated {{ $supplier->updated_at->diffForHumans() }}</div>
                </div>
            </x-card>

            <x-card>
                <x-slot name="header">Actions</x-slot>
                <div class="space-y-3">
                    <a href="{{ route('suppliers.edit', $supplier) }}" class="w-full inline-flex items-center justify-center px-4 py-2 border border-gray-300 bg-white text-gray-700 rounded-lg text-sm font-medium shadow-sm hover:bg-gray-50 transition-colors">
                        <svg class="w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                        Edit Supplier
                    </a>
                    <form action="{{ route('suppliers.destroy', $supplier) }}" method="POST" onsubmit="return confirm('Are you sure you want to deactivate this supplier?');">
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
</x-app-layout>

<x-app-layout>
    <x-page-header title="Edit supplier" :subtitle="$supplier->name" :back="route('suppliers.show', $supplier)" back-label="Back to supplier" />

    <form action="{{ route('suppliers.update', $supplier) }}" method="POST">
        @csrf
        @method('PUT')

        @include('suppliers.partials.form')

        <div class="mt-6 flex flex-col-reverse sm:flex-row sm:justify-end gap-3">
            <x-button variant="secondary" :href="route('suppliers.show', $supplier)">Cancel</x-button>
            <x-button type="submit">Save changes</x-button>
        </div>
    </form>
</x-app-layout>

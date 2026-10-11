<x-app-layout>
    <x-page-header title="Add supplier" subtitle="Save a supplier's contact details." :back="route('suppliers.index')" back-label="Suppliers" />

    <form action="{{ route('suppliers.store') }}" method="POST">
        @csrf

        @include('suppliers.partials.form')

        <div class="mt-6 flex flex-col-reverse sm:flex-row sm:justify-end gap-3">
            <x-button variant="secondary" :href="route('suppliers.index')">Cancel</x-button>
            <x-button type="submit">Save supplier</x-button>
        </div>
    </form>
</x-app-layout>

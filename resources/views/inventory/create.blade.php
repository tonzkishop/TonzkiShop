<x-app-layout>
    <x-page-header title="Add product" subtitle="Create a new part and add it to your inventory." :back="route('inventory.index')" back-label="Inventory" />

    <form action="{{ route('inventory.store') }}" method="POST" enctype="multipart/form-data">
        @csrf

        @include('inventory.partials.form')

        <div class="mt-6 flex flex-col-reverse sm:flex-row sm:justify-end gap-3">
            <x-button variant="secondary" :href="route('inventory.index')">Cancel</x-button>
            <x-button type="submit">Save product</x-button>
        </div>
    </form>
</x-app-layout>

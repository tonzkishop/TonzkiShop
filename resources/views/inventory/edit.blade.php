<x-app-layout>
    <x-page-header title="Edit product" :subtitle="$product->name" :back="route('inventory.show', $product)" back-label="Back to product" />

    <form action="{{ route('inventory.update', $product) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <input type="hidden" name="original_quantity" value="{{ old('original_quantity', old('quantity', $product->quantity)) }}">

        @include('inventory.partials.form')

        <div class="mt-6 flex flex-col-reverse sm:flex-row sm:justify-end gap-3">
            <x-button variant="secondary" :href="route('inventory.show', $product)">Cancel</x-button>
            <x-button type="submit">Save changes</x-button>
        </div>
    </form>
</x-app-layout>

<x-app-layout>
    <x-page-header title="Edit customer" :subtitle="$customer->name" :back="route('customers.show', $customer)" back-label="Back to customer" />

    <form action="{{ route('customers.update', $customer) }}" method="POST">
        @csrf
        @method('PUT')

        @include('customers.partials.form')

        <div class="mt-6 flex flex-col-reverse sm:flex-row sm:justify-end gap-3">
            <x-button variant="secondary" :href="route('customers.show', $customer)">Cancel</x-button>
            <x-button type="submit">Save changes</x-button>
        </div>
    </form>
</x-app-layout>

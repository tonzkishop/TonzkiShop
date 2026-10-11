<x-app-layout>
    <x-page-header title="Add customer" subtitle="Save their details to speed up future sales." :back="route('customers.index')" back-label="Customers" />

    <form action="{{ route('customers.store') }}" method="POST">
        @csrf

        @include('customers.partials.form')

        <div class="mt-6 flex flex-col-reverse sm:flex-row sm:justify-end gap-3">
            <x-button variant="secondary" :href="route('customers.index')">Cancel</x-button>
            <x-button type="submit">Save customer</x-button>
        </div>
    </form>
</x-app-layout>

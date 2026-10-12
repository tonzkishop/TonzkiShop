<x-app-layout>
    <x-page-header title="Add service" subtitle="Labor the shop offers, with its price and commission." :back="route('services.index')" back-label="Services" />

    <form action="{{ route('services.store') }}" method="POST">
        @csrf

        @include('services.partials.form')

        <div class="mt-6 flex flex-col-reverse sm:flex-row sm:justify-end gap-3">
            <x-button variant="secondary" :href="route('services.index')">Cancel</x-button>
            <x-button type="submit">Save service</x-button>
        </div>
    </form>
</x-app-layout>

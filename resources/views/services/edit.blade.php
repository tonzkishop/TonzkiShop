<x-app-layout>
    <x-page-header title="Edit service" :subtitle="$service->name" :back="route('services.index')" back-label="Services" />

    <form action="{{ route('services.update', $service) }}" method="POST">
        @csrf
        @method('PUT')

        @include('services.partials.form')

        <div class="mt-6 flex flex-col-reverse sm:flex-row sm:justify-end gap-3">
            <x-button variant="secondary" :href="route('services.index')">Cancel</x-button>
            <x-button type="submit">Save changes</x-button>
        </div>
    </form>
</x-app-layout>

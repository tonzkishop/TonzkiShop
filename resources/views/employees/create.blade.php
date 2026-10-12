<x-app-layout>
    <x-page-header title="Add employee" subtitle="Add a team member and how they're paid." :back="route('employees.index')" back-label="Employees" />

    <form action="{{ route('employees.store') }}" method="POST">
        @csrf

        @include('employees.partials.form')

        <div class="mt-6 flex flex-col-reverse sm:flex-row sm:justify-end gap-3">
            <x-button variant="secondary" :href="route('employees.index')">Cancel</x-button>
            <x-button type="submit">Save employee</x-button>
        </div>
    </form>
</x-app-layout>

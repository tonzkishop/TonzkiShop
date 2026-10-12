<x-app-layout>
    <x-page-header title="Edit employee" :subtitle="$employee->name" :back="route('employees.show', $employee)" back-label="Back to employee" />

    <form action="{{ route('employees.update', $employee) }}" method="POST">
        @csrf
        @method('PUT')

        @include('employees.partials.form')

        <div class="mt-6 flex flex-col-reverse sm:flex-row sm:justify-end gap-3">
            <x-button variant="secondary" :href="route('employees.show', $employee)">Cancel</x-button>
            <x-button type="submit">Save changes</x-button>
        </div>
    </form>
</x-app-layout>

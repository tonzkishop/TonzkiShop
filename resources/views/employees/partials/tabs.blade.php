{{-- Team / Payroll switcher shared by the employee list and payroll pages --}}
<nav class="t-tabs mb-5" aria-label="Employees">
    <x-tab :href="route('employees.index')" :active="request()->routeIs('employees.index')">Team</x-tab>
    <x-tab :href="route('employees.payroll')" :active="request()->routeIs('employees.payroll')">Payroll</x-tab>
</nav>

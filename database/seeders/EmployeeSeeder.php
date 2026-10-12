<?php

namespace Database\Seeders;

use App\Models\Employee;
use Illuminate\Database\Seeder;

class EmployeeSeeder extends Seeder
{
    public function run(): void
    {
        $employees = [
            ['name' => 'Mark Reyes', 'position' => 'Senior Mechanic', 'phone' => '0917 555 0101', 'pay_type' => 'commission', 'hired_at' => '2023-03-01'],
            ['name' => 'Jun Dela Cruz', 'position' => 'Mechanic', 'phone' => '0917 555 0202', 'pay_type' => 'commission', 'hired_at' => '2024-06-15'],
            ['name' => 'Liza Santos', 'position' => 'Cashier', 'phone' => '0917 555 0303', 'pay_type' => 'fixed', 'salary' => 1200, 'pay_frequency' => 'monthly', 'hired_at' => '2023-01-10'],
            ['name' => 'Paolo Garcia', 'position' => 'Helper', 'phone' => '0917 555 0404', 'pay_type' => 'fixed', 'salary' => 25, 'pay_frequency' => 'daily', 'hired_at' => '2025-02-01'],
        ];

        foreach ($employees as $employee) {
            Employee::create($employee + ['is_active' => true]);
        }
    }
}

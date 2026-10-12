<?php

namespace Database\Factories;

use App\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Employee>
 */
class EmployeeFactory extends Factory
{
    /**
     * Define the model's default state: a fixed, monthly-salaried employee.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'position' => fake()->randomElement(['Mechanic', 'Cashier', 'Helper']),
            'phone' => fake()->phoneNumber(),
            'email' => fake()->unique()->safeEmail(),
            'pay_type' => 'fixed',
            'salary' => 1200,
            'pay_frequency' => 'monthly',
            'hired_at' => fake()->dateTimeBetween('-3 years', '-1 month')->format('Y-m-d'),
            'is_active' => true,
        ];
    }

    public function commission(): static
    {
        return $this->state(fn () => ['pay_type' => 'commission', 'salary' => null, 'pay_frequency' => null]);
    }
}

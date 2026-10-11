<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->words(3, true),
            'sku' => strtoupper(fake()->unique()->bothify('??-####')),
            'category_id' => Category::factory(),
            'description' => fake()->optional()->sentence(),
            'price' => fake()->randomFloat(2, 50, 2000),
            'cost' => fn (array $attributes) => round($attributes['price'] * 0.6, 2),
            'quantity' => fake()->numberBetween(10, 50),
            'minimum_stock' => 5,
            'status' => 'active',
            'is_active' => true,
        ];
    }

    /**
     * At or below its low-stock level, but not empty.
     */
    public function lowStock(): static
    {
        return $this->state(fn () => ['quantity' => 2, 'minimum_stock' => 5]);
    }

    public function outOfStock(): static
    {
        return $this->state(fn () => ['quantity' => 0]);
    }
}

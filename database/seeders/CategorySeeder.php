<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Brakes', 'description' => 'Brake components including calipers, pads, and lines.'],
            ['name' => 'Exhaust', 'description' => 'Exhaust systems, slip-ons, and headers.'],
            ['name' => 'Tires', 'description' => 'Motorcycle tires for various terrains.'],
            ['name' => 'Suspension', 'description' => 'Forks, rear shocks, and related components.'],
            ['name' => 'Drivetrain', 'description' => 'Chains, sprockets, and belts.'],
            ['name' => 'Engine', 'description' => 'Filters, spark plugs, and internal engine parts.'],
            ['name' => 'Controls', 'description' => 'Handlebars, grips, levers, and pedals.'],
            ['name' => 'Accessories', 'description' => 'General motorcycle accessories.'],
            ['name' => 'Other', 'description' => 'Miscellaneous parts.'],
        ];

        foreach ($categories as $category) {
            Category::create($category);
        }
    }
}

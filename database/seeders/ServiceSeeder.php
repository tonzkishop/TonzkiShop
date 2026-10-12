<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        $services = [
            ['name' => 'Oil change', 'description' => 'Drain and refill engine oil, check oil filter.', 'price' => 15, 'default_commission' => 5],
            ['name' => 'General tune-up', 'description' => 'Spark plug, air filter, carburetor/throttle body cleaning and adjustment.', 'price' => 45, 'default_commission' => 15],
            ['name' => 'Brake pad replacement', 'description' => 'Replace front or rear brake pads and bleed the line if needed. Parts sold separately.', 'price' => 25, 'default_commission' => 8],
            ['name' => 'Tire installation', 'description' => 'Mount and balance one tire. Tire sold separately.', 'price' => 20, 'default_commission' => 6],
            ['name' => 'Chain clean and adjust', 'description' => 'Clean, lubricate, and set chain slack.', 'price' => 10, 'default_commission' => 3],
            ['name' => 'Electrical diagnosis', 'description' => 'Trace lighting, charging, or starting problems.', 'price' => 30, 'default_commission' => 10],
        ];

        foreach ($services as $service) {
            Service::create($service + ['is_active' => true]);
        }
    }
}

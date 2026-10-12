<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            CategorySeeder::class,
            SupplierSeeder::class, // before products, which reference their supplier
            ProductSeeder::class,
            EmployeeSeeder::class,
            ServiceSeeder::class,
            // SaleSeeder::class, // We'll add this later or create sales manually for charts
            StoreSettingSeeder::class,
        ]);
    }
}

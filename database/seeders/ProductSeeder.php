<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            [
                'name' => 'Brembo Brake Caliper',
                'sku' => 'BR-4402',
                'supplier_name' => 'Parts Unlimited',
                'category_name' => 'Brakes',
                'price' => 189.00,
                'cost' => 120.00,
                'quantity' => 24,
                'minimum_stock' => 5,
                'status' => 'active',
            ],
            [
                'name' => 'Akrapovič Exhaust System',
                'sku' => 'EX-1098',
                'supplier_name' => 'Drag Specialties',
                'category_name' => 'Exhaust',
                'price' => 899.00,
                'cost' => 600.00,
                'quantity' => 8,
                'minimum_stock' => 10, // Will be "Low stock"
                'status' => 'active',
            ],
            [
                'name' => 'Michelin Road 6 Tire',
                'sku' => 'TR-6621',
                'supplier_name' => 'Tucker Rocky',
                'category_name' => 'Tires',
                'price' => 219.00,
                'cost' => 150.00,
                'quantity' => 42,
                'minimum_stock' => 10,
                'status' => 'active',
            ],
            [
                'name' => 'Ohlins Rear Shock',
                'sku' => 'SU-2177',
                'supplier_name' => 'Parts Unlimited',
                'category_name' => 'Suspension',
                'price' => 649.00,
                'cost' => 450.00,
                'quantity' => 0,
                'minimum_stock' => 5, // Will be "Out of stock"
                'status' => 'active',
            ],
            [
                'name' => 'DID X-Ring Chain',
                'sku' => 'DR-9105',
                'supplier_name' => 'WPS Western Power Sports',
                'category_name' => 'Drivetrain',
                'price' => 129.00,
                'cost' => 80.00,
                'quantity' => 31,
                'minimum_stock' => 10,
                'status' => 'active',
            ],
            [
                'name' => 'K&N Air Filter',
                'sku' => 'EN-4064',
                'supplier_name' => 'WPS Western Power Sports',
                'category_name' => 'Engine',
                'price' => 74.00,
                'cost' => 40.00,
                'quantity' => 15,
                'minimum_stock' => 5,
                'status' => 'active',
            ],
            [
                'name' => 'Renthal Handlebar',
                'sku' => 'CO-3382',
                'supplier_name' => "Biker's Choice",
                'category_name' => 'Controls',
                'price' => 119.00,
                'cost' => 75.00,
                'quantity' => 6,
                'minimum_stock' => 10, // Will be "Low stock"
                'status' => 'active',
            ],
            [
                'name' => 'NGK Iridium Spark Plug',
                'sku' => 'EN-1890',
                'supplier_name' => 'Mid-USA Motorcycle Parts',
                'category_name' => 'Engine',
                'price' => 22.00,
                'cost' => 10.00,
                'quantity' => 96,
                'minimum_stock' => 20,
                'status' => 'active',
            ],
        ];

        foreach ($products as $data) {
            $category = Category::where('name', $data['category_name'])->first();
            $data['category_id'] = $category->id;
            $data['supplier_id'] = Supplier::where('name', $data['supplier_name'])->value('id');
            unset($data['category_name'], $data['supplier_name']);

            Product::create($data);
        }
    }
}

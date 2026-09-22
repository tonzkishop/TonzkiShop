<?php

namespace Database\Seeders;

use App\Models\Customer;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        $customers = [
            ['name' => 'Liam Chen', 'email' => 'liam@example.com', 'phone' => '+1 415 555 0134', 'address' => 'San Francisco, CA'],
            ['name' => 'Emma Davis', 'email' => 'emma@example.com', 'phone' => '+1 212 555 0188', 'address' => 'New York, NY'],
            ['name' => 'Noah Smith', 'email' => 'noah@example.com', 'phone' => '+1 617 555 0112', 'address' => 'Boston, MA'],
            ['name' => 'Olivia Wilson', 'email' => 'olivia@example.com', 'phone' => '+1 305 555 0165', 'address' => 'Miami, FL'],
            ['name' => 'Ethan Brown', 'email' => 'ethan@example.com', 'phone' => '+1 206 555 0148', 'address' => 'Seattle, WA'],
            ['name' => 'Sophia Miller', 'email' => 'sophia@example.com', 'phone' => '+1 312 555 0179', 'address' => 'Chicago, IL'],
            ['name' => 'Mason Taylor', 'email' => 'mason@example.com', 'phone' => '+1 718 555 0192', 'address' => 'Brooklyn, NY'],
        ];

        foreach ($customers as $customer) {
            Customer::create($customer);
        }
    }
}

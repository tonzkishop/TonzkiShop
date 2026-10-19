<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Set SEED_USER_PASSWORD on public deployments; 'password' is for local dev only
        $password = Hash::make(env('SEED_USER_PASSWORD', 'password'));

        User::create([
            'name' => 'Tonzki Tonzki',
            'email' => 'admin@tonzkimcshop.com',
            'password' => $password,
            'role' => 'admin',
            'is_active' => true,
        ]);

        User::create([
            'name' => 'Staff User',
            'email' => 'staff@tonzkimcshop.com',
            'password' => $password,
            'role' => 'staff',
            'is_active' => true,
        ]);
    }
}

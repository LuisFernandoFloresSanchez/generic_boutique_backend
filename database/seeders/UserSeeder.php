<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;

class UserSeeder extends Seeder
{
     /**
     * Run the database seeds.
     * how to use the seeder [php artisan db:seed --class=UserSeeeder]]
     */
    public function run()
    {
        User::create([
            'name' => 'John Doe',
            'email' => 'user@example.com',
            'phone' => '6141234567',
            'password' => 'password123',
            'role' => 'user',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}


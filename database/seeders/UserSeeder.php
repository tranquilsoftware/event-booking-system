<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

use App\Models\User; # use our User  model
use Illuminate\Support\Facades\Hash; # native hash library (store password)

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        /// TEST ACCS
        // Create admin user (Only if doesnt exist)
        if (!User::where('name', 'admin')->exists()) {
            User::create([
                'name' => 'admin',
                'email' => 'admin@events.com',
                'password' => Hash::make('password'),
                'is_admin' => true,
            ]);
        }

        if (!User::where('name', 'user')->exists()) {
            // Create  user that isnt admin
            User::create([
                'name' => 'user',
                'email' => 'user@events.com',
                'password' => Hash::make('password'),
                'is_admin' => false,
            ]);
        }
    }
}

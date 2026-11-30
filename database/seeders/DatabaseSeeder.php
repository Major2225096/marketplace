<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Set DEMO_PASSWORD on any server reachable from the internet.
        User::create([
            'name' => 'Platform Admin',
            'email' => 'admin@example.com',
            'password' => config('marketplace.demo_password'),
            'role' => UserRole::Admin,
            'created_at' => now()->subMonths(6),
        ]);

        // Makers, catalogue, customers, reviews and ~90 days of trading history.
        $this->call(ShowcaseSeeder::class);
    }
}

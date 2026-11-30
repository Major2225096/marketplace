<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Seller> */
class SellerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->state(['role' => UserRole::Seller]),
            'store_name' => fake()->company(),
            'commission_bps' => 1000,
        ];
    }

    public function connected(): static
    {
        return $this->state(fn () => [
            'stripe_account_id' => 'acct_'.fake()->unique()->bothify('????????????????'),
            'transfers_enabled' => true,
            'payouts_enabled' => true,
            'details_submitted' => true,
        ]);
    }
}

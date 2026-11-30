<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Set DEMO_PASSWORD on any server reachable from the internet.
        $password = env('DEMO_PASSWORD', 'password');

        User::create(['name' => 'Platform Admin', 'email' => 'admin@example.com', 'password' => $password, 'role' => UserRole::Admin]);
        User::create(['name' => 'Casey Customer', 'email' => 'customer@example.com', 'password' => $password, 'role' => UserRole::Customer]);

        // Optionally attach existing test-mode connected accounts so checkout works
        // without onboarding: STRIPE_DEMO_ACCOUNTS=acct_aaa,acct_bbb,acct_ccc
        $accounts = array_values(array_filter(explode(',', (string) env('STRIPE_DEMO_ACCOUNTS', ''))));

        $catalog = [
            ['Northwind Ceramics', 1000, [
                ['Stoneware mug', 1800, 'Hand-thrown 350 ml mug with a speckled glaze.'],
                ['Serving bowl', 4500, 'Wide shallow bowl, dishwasher safe.'],
                ['Espresso cup set (4)', 3200, 'Four 90 ml cups with saucers.'],
            ]],
            ['Copperleaf Coffee', 1200, [
                ['Ethiopia Guji, 250 g', 1650, 'Light roast. Notes of peach and jasmine.'],
                ['House blend, 1 kg', 3900, 'Medium roast for espresso and filter.'],
                ['Pour-over kit', 5400, 'Dripper, filters and a gooseneck kettle.'],
            ]],
            ['Fernway Textiles', 800, [
                ['Linen tea towel', 1400, 'Stonewashed linen, 50 × 70 cm.'],
                ['Wool throw', 8900, 'Merino blend throw, 130 × 180 cm.'],
            ]],
        ];

        foreach ($catalog as $i => [$store, $bps, $products]) {
            $user = User::create([
                'name' => $store.' Owner',
                'email' => 'seller'.($i + 1).'@example.com',
                'password' => $password,
                'role' => UserRole::Seller,
            ]);

            $seller = Seller::create([
                'user_id' => $user->id,
                'store_name' => $store,
                'commission_bps' => $bps,
                'stripe_account_id' => $accounts[$i] ?? null,
                'transfers_enabled' => isset($accounts[$i]),
                'payouts_enabled' => isset($accounts[$i]),
                'details_submitted' => isset($accounts[$i]),
            ]);

            foreach ($products as [$name, $price, $description]) {
                $seller->products()->create(['name' => $name, 'price' => $price, 'description' => $description, 'stock' => 25]);
            }
        }
    }
}

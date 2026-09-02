<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlansSeeder extends Seeder
{
    public function run(): void
    {
        Plan::query()->updateOrCreate(
            ['slug' => 'starter'],
            [
                'name' => 'Starter',
                'price_monthly' => 499,
                'price_yearly' => 4990,
                'currency' => 'EGP',
                'users_limit' => 5,
                'contacts_limit' => 1000,
                'messages_limit' => 5000,
                'channels_limit' => 1,
                'storage_limit_mb' => 512,
                'automation_limit' => 10,
                'quick_replies_limit' => 50,
                'is_active' => true,
                'sort_order' => 1,
            ]
        );

        Plan::query()->updateOrCreate(
            ['slug' => 'growth'],
            [
                'name' => 'Growth',
                'price_monthly' => 999,
                'price_yearly' => 9990,
                'currency' => 'EGP',
                'users_limit' => 15,
                'contacts_limit' => 5000,
                'messages_limit' => 20000,
                'channels_limit' => 3,
                'storage_limit_mb' => 2048,
                'automation_limit' => 50,
                'quick_replies_limit' => 200,
                'is_active' => true,
                'sort_order' => 2,
            ]
        );
    }
}

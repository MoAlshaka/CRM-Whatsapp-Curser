<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            PlansSeeder::class,
            PlatformAdminSeeder::class,
            DemoTenantSeeder::class,
            DemoContactSeeder::class,
            DemoLeadSeeder::class,
            DemoWhatsAppSeeder::class,
            DemoProductSeeder::class,
            DemoOrderSeeder::class,
        ]);
    }
}

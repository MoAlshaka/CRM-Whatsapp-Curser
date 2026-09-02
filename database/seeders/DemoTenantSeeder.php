<?php

namespace Database\Seeders;

use App\Actions\Auth\RegisterTenantAction;
use Illuminate\Database\Seeder;

class DemoTenantSeeder extends Seeder
{
    public function run(): void
    {
        $action = app(RegisterTenantAction::class);

        $owner = $action->execute([
            'company_name' => 'Demo Company',
            'name' => 'Demo Owner',
            'email' => 'owner@demo.local',
            'password' => 'password',
        ]);

        $owner->forceFill(['email_verified_at' => now()])->save();
    }
}

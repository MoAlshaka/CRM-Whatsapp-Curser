<?php

namespace Database\Seeders;

use App\Models\PlatformUser;
use Illuminate\Database\Seeder;

class PlatformAdminSeeder extends Seeder
{
    public function run(): void
    {
        PlatformUser::query()->updateOrCreate(
            ['email' => 'admin@platform.local'],
            [
                'name' => 'Platform Admin',
                'password' => 'password',
                'email_verified_at' => now(),
                'is_active' => true,
            ]
        );
    }
}

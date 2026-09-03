<?php

namespace Database\Seeders;

use App\Actions\Auth\RegisterTenantAction;
use App\Actions\Tenants\EnsureTenantRolesAction;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class DemoTenantSeeder extends Seeder
{
    public function run(): void
    {
        $existingOwner = User::query()->where('email', 'owner@demo.local')->first();

        if ($existingOwner) {
            $this->ensureOwnerAccess($existingOwner);

            return;
        }

        $owner = app(RegisterTenantAction::class)->execute([
            'company_name' => 'Demo Company',
            'name' => 'Demo Owner',
            'email' => 'owner@demo.local',
            'password' => 'password',
        ]);

        $owner->forceFill(['email_verified_at' => now()])->save();
        $owner->tenant->forceFill(['onboarding_completed_at' => now()])->save();
    }

    private function ensureOwnerAccess(User $owner): void
    {
        $tenant = $owner->tenant;

        if (! $tenant) {
            return;
        }

        app(EnsureTenantRolesAction::class)->execute($tenant);

        app(PermissionRegistrar::class)->setPermissionsTeamId($tenant->id);

        $ownerRole = Role::query()
            ->where('name', RolesAndPermissionsSeeder::ROLE_OWNER)
            ->where('tenant_id', $tenant->id)
            ->firstOrFail();

        if (! $owner->hasRole($ownerRole)) {
            $owner->assignRole($ownerRole);
        }

        $owner->forceFill([
            'is_tenant_owner' => true,
            'email_verified_at' => $owner->email_verified_at ?? now(),
        ])->save();

        if ($tenant->onboarding_completed_at === null) {
            $tenant->forceFill(['onboarding_completed_at' => now()])->save();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}

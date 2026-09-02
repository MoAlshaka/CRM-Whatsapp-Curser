<?php

namespace App\Actions\Tenants;

use App\Models\Tenant;
use App\Support\TenantRoleCatalog;
use Database\Seeders\RolesAndPermissionsSeeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

final class EnsureTenantRolesAction
{
    public function execute(Tenant $tenant): void
    {
        app(PermissionRegistrar::class)->setPermissionsTeamId($tenant->id);

        foreach (TenantRoleCatalog::definitions() as $roleName => $permissions) {
            $role = Role::query()->firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
                'tenant_id' => $tenant->id,
            ]);

            $role->syncPermissions(
                Permission::query()->whereIn('name', $permissions)->where('guard_name', 'web')->pluck('name')
            );
        }

        Role::query()->firstOrCreate(
            [
                'name' => RolesAndPermissionsSeeder::ROLE_OWNER,
                'guard_name' => 'web',
                'tenant_id' => $tenant->id,
            ]
        )->syncPermissions(
            Permission::query()->where('guard_name', 'web')->pluck('name')
        );
    }
}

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

        foreach (TenantRoleCatalog::retiredNames() as $retiredName) {
            $retired = Role::query()
                ->where('tenant_id', $tenant->id)
                ->where('name', $retiredName)
                ->first();

            if (! $retired) {
                continue;
            }

            $retired->users()->detach();
            $retired->syncPermissions([]);
            $retired->delete();
        }

        $ownerRole = Role::query()->firstOrCreate(
            [
                'name' => RolesAndPermissionsSeeder::ROLE_OWNER,
                'guard_name' => 'web',
                'tenant_id' => $tenant->id,
            ]
        );
        $ownerRole->forceFill(['is_system' => true])->save();
        $ownerRole->syncPermissions(
            Permission::query()->where('guard_name', 'web')->pluck('name')
        );
    }
}

<?php

namespace App\Actions\Roles;

use App\Actions\Audit\LogActivityAction;
use App\Models\User;
use App\Support\TenantRoleCatalog;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

final class CreateTenantRoleAction
{
    public function execute(array $data, User $actor): Role
    {
        $tenantId = (int) $actor->tenant_id;
        $name = trim((string) ($data['name'] ?? ''));

        if ($name === '') {
            throw ValidationException::withMessages([
                'name' => [__('roles.name_required')],
            ]);
        }

        if (TenantRoleCatalog::isReservedName($name)) {
            throw ValidationException::withMessages([
                'name' => [__('roles.reserved_name')],
            ]);
        }

        app(PermissionRegistrar::class)->setPermissionsTeamId($tenantId);

        if (Role::query()->where('tenant_id', $tenantId)->where('name', $name)->exists()) {
            throw ValidationException::withMessages([
                'name' => [__('roles.duplicate_name')],
            ]);
        }

        $permissionNames = $this->allowedPermissions($data['permissions'] ?? []);

        return DB::transaction(function () use ($name, $permissionNames, $actor, $tenantId) {
            $role = Role::query()->create([
                'name' => $name,
                'guard_name' => 'web',
                'tenant_id' => $tenantId,
            ]);

            $role->forceFill(['is_system' => false])->save();

            $role->syncPermissions($permissionNames);

            app(LogActivityAction::class)->execute(
                'roles.created',
                $role,
                ['name' => $name],
                $actor,
                $tenantId,
            );

            return $role->fresh(['permissions']);
        });
    }

    /**
     * @param  array<int, string>  $permissions
     * @return array<int, string>
     */
    private function allowedPermissions(array $permissions): array
    {
        return Permission::query()
            ->where('guard_name', 'web')
            ->whereIn('name', array_values(array_intersect($permissions, RolesAndPermissionsSeeder::PERMISSIONS)))
            ->pluck('name')
            ->all();
    }
}

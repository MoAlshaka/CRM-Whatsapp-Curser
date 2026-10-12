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

final class UpdateTenantRoleAction
{
    public function execute(Role $role, array $data, User $actor): Role
    {
        $tenantId = (int) $actor->tenant_id;

        app(PermissionRegistrar::class)->setPermissionsTeamId($tenantId);

        if ((int) $role->tenant_id !== $tenantId) {
            abort(403);
        }

        if (TenantRoleCatalog::OWNER === $role->name || $role->is_system) {
            throw ValidationException::withMessages([
                'name' => [__('roles.owner_locked')],
            ]);
        }

        $name = trim((string) ($data['name'] ?? $role->name));

        if ($name === '') {
            throw ValidationException::withMessages([
                'name' => [__('roles.name_required')],
            ]);
        }

        if (TenantRoleCatalog::isReservedName($name) && $name !== $role->name) {
            throw ValidationException::withMessages([
                'name' => [__('roles.reserved_name')],
            ]);
        }

        $duplicate = Role::query()
            ->where('tenant_id', $tenantId)
            ->where('name', $name)
            ->whereKeyNot($role->id)
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'name' => [__('roles.duplicate_name')],
            ]);
        }

        $permissionNames = Permission::query()
            ->where('guard_name', 'web')
            ->whereIn('name', array_values(array_intersect($data['permissions'] ?? [], RolesAndPermissionsSeeder::PERMISSIONS)))
            ->pluck('name')
            ->all();

        return DB::transaction(function () use ($role, $name, $permissionNames, $actor, $tenantId) {
            $role->name = $name;
            $role->save();
            $role->syncPermissions($permissionNames);

            app(LogActivityAction::class)->execute(
                'roles.updated',
                $role,
                ['name' => $name],
                $actor,
                $tenantId,
            );

            return $role->fresh(['permissions']);
        });
    }
}

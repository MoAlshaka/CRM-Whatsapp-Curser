<?php

namespace App\Support;

use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

final class TenantRoles
{
    /** @return \Illuminate\Support\Collection<int, Role> */
    public static function forTenant(int $tenantId)
    {
        app(PermissionRegistrar::class)->setPermissionsTeamId($tenantId);

        return Role::query()
            ->where('tenant_id', $tenantId)
            ->withCount('users')
            ->with('permissions')
            ->orderByDesc('is_system')
            ->orderBy('name')
            ->get();
    }

    /** @return \Illuminate\Support\Collection<int, Role> */
    public static function assignableForTenant(int $tenantId)
    {
        app(PermissionRegistrar::class)->setPermissionsTeamId($tenantId);

        return Role::query()
            ->where('tenant_id', $tenantId)
            ->where('name', '!=', TenantRoleCatalog::OWNER)
            ->orderByDesc('is_system')
            ->orderBy('name')
            ->get();
    }

    public static function isOwnerRole(Role $role): bool
    {
        return $role->name === TenantRoleCatalog::OWNER;
    }

    public static function canEdit(Role $role): bool
    {
        return ! self::isOwnerRole($role);
    }

    public static function canDelete(Role $role): bool
    {
        return ! $role->is_system;
    }

    public static function label(Role $role): string
    {
        $key = 'team.roles.'.$role->name;
        $translated = __($key);

        return $translated === $key ? $role->name : $translated;
    }

    public static function permissionLabel(string $permission): string
    {
        $labels = trans('roles.permission_labels');

        if (is_array($labels) && isset($labels[$permission])) {
            return $labels[$permission];
        }

        return $permission;
    }
}

<?php

namespace App\Policies\Concerns;

use App\Models\User;
use Spatie\Permission\PermissionRegistrar;

trait AuthorizesTenantPermissions
{
    protected function allows(User $user, string $permission, ?int $resourceTenantId = null): bool
    {
        if ($user->tenant_id) {
            app(PermissionRegistrar::class)->setPermissionsTeamId($user->tenant_id);
        }

        $allowed = $user->is_tenant_owner || $user->can($permission);

        if ($resourceTenantId === null) {
            return $allowed;
        }

        return $allowed && $resourceTenantId === $user->tenant_id;
    }
}

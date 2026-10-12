<?php

namespace App\Actions\Roles;

use App\Actions\Audit\LogActivityAction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

final class DeleteTenantRoleAction
{
    public function execute(Role $role, User $actor): void
    {
        $tenantId = (int) $actor->tenant_id;

        app(PermissionRegistrar::class)->setPermissionsTeamId($tenantId);

        if ((int) $role->tenant_id !== $tenantId) {
            abort(403);
        }

        if ($role->is_system || $role->name === \App\Support\TenantRoleCatalog::OWNER) {
            throw ValidationException::withMessages([
                'role' => [__('roles.system_locked')],
            ]);
        }

        if ($role->users()->exists()) {
            throw ValidationException::withMessages([
                'role' => [__('roles.has_members')],
            ]);
        }

        DB::transaction(function () use ($role, $actor, $tenantId): void {
            app(LogActivityAction::class)->execute(
                'roles.deleted',
                $role,
                ['name' => $role->name],
                $actor,
                $tenantId,
            );

            $role->delete();
        });
    }
}

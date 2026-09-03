<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Contracts\PermissionsTeamResolver;
use Spatie\Permission\DefaultTeamResolver;

final class TenantPermissionsTeamResolver extends DefaultTeamResolver implements PermissionsTeamResolver
{
    public function getPermissionsTeamId(): int|string|null
    {
        $teamId = parent::getPermissionsTeamId();

        if ($teamId !== null) {
            return $teamId;
        }

        $contextTenantId = app(TenantContext::class)->id();

        if ($contextTenantId !== null) {
            return $contextTenantId;
        }

        $user = Auth::guard('web')->user() ?? Auth::guard('sanctum')->user();

        return $user?->tenant_id;
    }

    public function setPermissionsTeamId(int|string|Model|null $id): void
    {
        parent::setPermissionsTeamId($id);
    }
}

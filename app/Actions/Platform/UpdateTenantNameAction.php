<?php

namespace App\Actions\Platform;

use App\Actions\Audit\LogActivityAction;
use App\Models\Tenant;

final class UpdateTenantNameAction
{
    public function execute(Tenant $tenant, string $name): Tenant
    {
        $tenant->forceFill(['name' => trim($name)])->save();

        $updated = $tenant->fresh();

        app(LogActivityAction::class)->execute(
            'tenant.name_updated',
            $updated,
            ['name' => $updated->name],
        );

        return $updated;
    }
}

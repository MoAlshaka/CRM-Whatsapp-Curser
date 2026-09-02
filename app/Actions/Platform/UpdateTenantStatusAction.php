<?php

namespace App\Actions\Platform;

use App\Models\Tenant;

final class UpdateTenantStatusAction
{
    public function execute(Tenant $tenant, string $status): Tenant
    {
        if (! in_array($status, ['active', 'suspended'], true)) {
            throw new \InvalidArgumentException('Invalid tenant status');
        }

        $tenant->forceFill(['status' => $status])->save();

        return $tenant->fresh(['activeSubscription.plan']);
    }
}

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

        $updated = $tenant->fresh(['activeSubscription.plan']);

        app(\App\Actions\Audit\LogActivityAction::class)->execute(
            'tenant.status_changed',
            $updated,
            ['status' => $status],
        );

        return $updated;
    }
}

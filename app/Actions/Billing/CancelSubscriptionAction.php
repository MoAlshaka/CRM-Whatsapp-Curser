<?php

namespace App\Actions\Billing;

use App\Models\Subscription;
use App\Models\Tenant;

final class CancelSubscriptionAction
{
    public function execute(Tenant $tenant): Subscription
    {
        $subscription = $tenant->activeSubscription()->firstOrFail();

        $subscription->forceFill([
            'status' => 'cancelled',
            'cancelled_at' => now(),
        ])->save();

        $fresh = $subscription->fresh(['plan']);

        app(\App\Actions\Audit\LogActivityAction::class)->execute(
            'subscription.cancelled',
            $fresh,
            ['plan' => $fresh->plan?->slug],
            tenantId: $tenant->id,
        );

        return $fresh;
    }
}

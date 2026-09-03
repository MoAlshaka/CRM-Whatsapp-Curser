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

        return $subscription->fresh(['plan']);
    }
}

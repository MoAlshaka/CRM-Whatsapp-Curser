<?php

namespace App\Services\Billing;

use App\Models\Subscription;
use App\Models\Tenant;

final class SubscriptionAccess
{
    public function allows(Tenant $tenant): bool
    {
        $subscription = $this->current($tenant);

        if (! $subscription) {
            return false;
        }

        if ($this->isOpen($subscription)) {
            return true;
        }

        if (in_array($subscription->status, ['trialing', 'active'], true)) {
            $subscription->forceFill(['status' => 'past_due'])->save();
        }

        return false;
    }

    public function isOpen(Subscription $subscription): bool
    {
        if ($subscription->status === 'trialing' && $subscription->trial_ends_at?->isFuture()) {
            return true;
        }

        return $subscription->status === 'active' && $subscription->current_period_end?->isFuture();
    }

    public function current(Tenant $tenant): ?Subscription
    {
        return $tenant->activeSubscription()->first()
            ?? $tenant->subscriptions()->latest('id')->first();
    }
}

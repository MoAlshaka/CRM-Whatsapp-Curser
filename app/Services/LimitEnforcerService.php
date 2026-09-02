<?php

namespace App\Services;

use App\Models\Tenant;

final class LimitEnforcerService
{
    public function allows(Tenant $tenant, string $metric, int $increment = 1): bool
    {
        $subscription = $tenant->activeSubscription()->with('plan')->first();

        if (! $subscription?->plan) {
            return true;
        }

        $plan = $subscription->plan;
        $limit = $this->planLimit($plan, $metric);

        if ($limit === null) {
            return true;
        }

        $current = $this->currentUsage($tenant, $metric);

        return ($current + $increment) <= $limit;
    }

    public function remaining(Tenant $tenant, string $metric): ?int
    {
        $subscription = $tenant->activeSubscription()->with('plan')->first();

        if (! $subscription?->plan) {
            return null;
        }

        $limit = $this->planLimit($subscription->plan, $metric);

        if ($limit === null) {
            return null;
        }

        return max(0, $limit - $this->currentUsage($tenant, $metric));
    }

    public function planLimit(\App\Models\Plan $plan, string $metric): ?int
    {
        return match ($metric) {
            'users' => $plan->users_limit,
            'contacts' => $plan->contacts_limit,
            'messages' => $plan->messages_limit,
            'channels' => $plan->channels_limit,
            'quick_replies' => $plan->quick_replies_limit,
            default => null,
        };
    }

    public function currentUsage(Tenant $tenant, string $metric): int
    {
        return match ($metric) {
            'users' => $tenant->users()->count(),
            'contacts' => \App\Models\Contact::query()->where('tenant_id', $tenant->id)->count(),
            'messages' => \App\Models\Message::query()->where('tenant_id', $tenant->id)->count(),
            'channels' => \App\Models\Channel::query()->where('tenant_id', $tenant->id)->count(),
            default => 0,
        };
    }
}

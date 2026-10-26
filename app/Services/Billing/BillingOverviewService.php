<?php

namespace App\Services\Billing;

use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Services\LimitEnforcerService;
use App\Services\TenantSettingsService;

final class BillingOverviewService
{
    public function __construct(
        private readonly LimitEnforcerService $limits,
        private readonly TenantSettingsService $settings,
    ) {}

    /**
     * @return array{
     *     subscription: Subscription|null,
     *     plan: Plan|null,
     *     status_label: string,
     *     trial_days_left: int|null,
     *     period_end: string|null,
     *     usage: array<string, array{used: int, limit: int|null, remaining: int|null, percent: int|null}>
     * }
     */
    public function forTenant(Tenant $tenant): array
    {
        $subscription = $tenant->activeSubscription()->with('plan')->first();
        $plan = $subscription?->plan;

        $metrics = ['users', 'contacts', 'messages', 'channels'];
        $usage = [];

        foreach ($metrics as $metric) {
            $used = $this->limits->currentUsage($tenant, $metric);
            $limit = $plan ? $this->limits->planLimit($plan, $metric) : null;
            $remaining = $this->limits->remaining($tenant, $metric);
            $percent = ($limit && $limit > 0) ? min(100, (int) round(($used / $limit) * 100)) : null;

            $usage[$metric] = [
                'used' => $used,
                'limit' => $limit,
                'remaining' => $remaining,
                'percent' => $percent,
            ];
        }

        return [
            'subscription' => $subscription,
            'plan' => $plan,
            'status_label' => $this->statusLabel($subscription),
            'trial_days_left' => $this->trialDaysLeft($subscription),
            'period_end' => $subscription?->current_period_end?->format('Y-m-d'),
            'access_open' => $subscription ? app(SubscriptionAccess::class)->isOpen($subscription) : false,
            'usage' => $usage,
            'currency' => $this->settings->currency($tenant),
        ];
    }

    /**
     * @return \Illuminate\Support\Collection<int, Plan>
     */
    public function availablePlans(): \Illuminate\Support\Collection
    {
        return Plan::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();
    }

    private function statusLabel(?Subscription $subscription): string
    {
        if (! $subscription) {
            return 'none';
        }

        return $subscription->status;
    }

    private function trialDaysLeft(?Subscription $subscription): ?int
    {
        if (! $subscription || $subscription->status !== 'trialing' || ! $subscription->trial_ends_at) {
            return null;
        }

        $days = now()->diffInDays($subscription->trial_ends_at, false);

        return max(0, (int) $days);
    }
}

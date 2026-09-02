<?php

namespace App\Services\Dashboard;

use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;

final class PlatformDashboardService
{
    /**
     * @return array{
     *     total_tenants: int,
     *     active_tenants: int,
     *     trialing_tenants: int,
     *     active_subscriptions: int,
     *     mrr: string,
     *     mrr_raw: float,
     *     failed_jobs: int
     * }
     */
    public function kpis(): array
    {
        $totalTenants = Tenant::query()->count();
        $activeTenants = Tenant::query()->where('status', 'active')->count();

        $trialingTenants = Subscription::query()
            ->where('status', 'trialing')
            ->distinct('tenant_id')
            ->count('tenant_id');

        $activeSubscriptions = Subscription::query()
            ->whereIn('status', ['active', 'trialing'])
            ->count();

        $mrrRaw = (float) Subscription::query()
            ->where('status', 'active')
            ->join('plans', 'plans.id', '=', 'subscriptions.plan_id')
            ->sum('plans.price_monthly');

        $failedJobs = $this->failedJobsCount();

        return [
            'total_tenants' => $totalTenants,
            'active_tenants' => $activeTenants,
            'trialing_tenants' => $trialingTenants,
            'active_subscriptions' => $activeSubscriptions,
            'mrr_raw' => $mrrRaw,
            'mrr' => number_format($mrrRaw, 2).' EGP',
            'failed_jobs' => $failedJobs,
        ];
    }

    /**
     * @return \Illuminate\Support\Collection<int, array{plan: Plan, subscribers: int}>
     */
    public function planBreakdown(): \Illuminate\Support\Collection
    {
        return Plan::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(function (Plan $plan): array {
                $subscribers = Subscription::query()
                    ->where('plan_id', $plan->id)
                    ->whereIn('status', ['active', 'trialing'])
                    ->count();

                return [
                    'plan' => $plan,
                    'subscribers' => $subscribers,
                ];
            });
    }

    private function failedJobsCount(): int
    {
        if (! DB::getSchemaBuilder()->hasTable('failed_jobs')) {
            return 0;
        }

        return (int) DB::table('failed_jobs')->count();
    }
}

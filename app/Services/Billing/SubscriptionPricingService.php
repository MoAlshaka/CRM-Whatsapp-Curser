<?php

namespace App\Services\Billing;

use App\Enums\BillingCycle;
use App\Models\Plan;
use App\Models\Tenant;
use App\Services\LimitEnforcerService;

final class SubscriptionPricingService
{
    public function subtotal(Plan $plan, BillingCycle $cycle): float
    {
        return match ($cycle) {
            BillingCycle::Monthly => (float) $plan->price_monthly,
            BillingCycle::Yearly => (float) $plan->price_yearly,
        };
    }

    public function tax(float $subtotal): float
    {
        $rate = (float) config('billing.tax_rate', 0);

        return round($subtotal * ($rate / 100), 2);
    }

    public function total(float $subtotal, float $tax): float
    {
        return round($subtotal + $tax, 2);
    }

    /**
     * @return array{start: \Illuminate\Support\Carbon, end: \Illuminate\Support\Carbon}
     */
    public function period(BillingCycle $cycle): array
    {
        $start = now();

        return [
            'start' => $start,
            'end' => match ($cycle) {
                BillingCycle::Monthly => $start->copy()->addMonth(),
                BillingCycle::Yearly => $start->copy()->addYear(),
            },
        ];
    }

    public function assertUsageFitsPlan(Tenant $tenant, Plan $plan, LimitEnforcerService $limits): void
    {
        foreach (['users', 'contacts', 'messages', 'channels'] as $metric) {
            $limit = $limits->planLimit($plan, $metric);
            $used = $limits->currentUsage($tenant, $metric);

            if ($limit !== null && $used > $limit) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'plan' => [__('billing.usage_exceeds_plan', [
                        'metric' => __('billing.metric_'.$metric),
                    ])],
                ]);
            }
        }
    }
}

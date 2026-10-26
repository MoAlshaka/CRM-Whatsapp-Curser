<?php

namespace App\Actions\Platform;

use App\Actions\Audit\LogActivityAction;
use App\Actions\Billing\CompleteSubscriptionPaymentAction;
use App\Enums\BillingCycle;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Services\Billing\InvoiceNumberGenerator;
use App\Services\Billing\SubscriptionPricingService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RenewSubscriptionManuallyAction
{
    public function __construct(
        private readonly InvoiceNumberGenerator $invoiceNumbers,
        private readonly SubscriptionPricingService $pricing,
        private readonly CompleteSubscriptionPaymentAction $completePayment,
        private readonly LogActivityAction $audit,
    ) {}

    public function execute(Tenant $tenant, Plan $plan, BillingCycle $cycle): Subscription
    {
        if (! $plan->is_active) {
            throw ValidationException::withMessages([
                'plan' => [__('billing.plan_unavailable')],
            ]);
        }

        $subscription = $tenant->subscriptions()->latest('id')->first();

        if (! $subscription) {
            throw ValidationException::withMessages([
                'plan' => [__('billing.no_subscription')],
            ]);
        }

        return DB::transaction(function () use ($tenant, $plan, $cycle, $subscription) {
            $subtotal = $this->pricing->subtotal($plan, $cycle);
            $tax = $this->pricing->tax($subtotal);
            $total = $this->pricing->total($subtotal, $tax);
            $period = $this->pricing->period($cycle);

            $invoice = Invoice::query()->create([
                'tenant_id' => $tenant->id,
                'subscription_id' => $subscription->id,
                'plan_id' => $plan->id,
                'number' => $this->invoiceNumbers->generate($tenant),
                'billing_cycle' => $cycle->value,
                'subtotal' => $subtotal,
                'tax_total' => $tax,
                'total' => $total,
                'currency' => $plan->currency,
                'status' => InvoiceStatus::Open->value,
                'period_start' => $period['start'],
                'period_end' => $period['end'],
                'issued_at' => now(),
            ]);

            $payment = Payment::query()->create([
                'tenant_id' => $tenant->id,
                'invoice_id' => $invoice->id,
                'subscription_id' => $subscription->id,
                'amount' => $total,
                'currency' => $plan->currency,
                'method' => PaymentMethod::Manual->value,
                'provider' => 'manual',
                'status' => PaymentStatus::Pending->value,
            ]);

            $this->completePayment->execute($payment, [], true);

            $fresh = $subscription->fresh(['plan']);

            $this->audit->execute(
                'subscription.renewed_manually',
                $fresh,
                ['plan' => $plan->slug, 'cycle' => $cycle->value],
                null,
                $tenant->id,
            );

            return $fresh;
        });
    }
}

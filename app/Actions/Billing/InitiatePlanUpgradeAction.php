<?php

namespace App\Actions\Billing;

use App\Contracts\Billing\PaymentProviderContract;
use App\Enums\BillingCycle;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Billing\InvoiceNumberGenerator;
use App\Services\Billing\SubscriptionAccess;
use App\Services\Billing\SubscriptionPricingService;
use App\Services\LimitEnforcerService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class InitiatePlanUpgradeAction
{
    public function __construct(
        private readonly InvoiceNumberGenerator $invoiceNumbers,
        private readonly SubscriptionPricingService $pricing,
        private readonly LimitEnforcerService $limits,
        private readonly PaymentProviderContract $paymentProvider,
        private readonly CompleteSubscriptionPaymentAction $completePayment,
        private readonly SubscriptionAccess $access,
    ) {}

    /**
     * @return array{payment: Payment, invoice: Invoice, redirect_url: string|null, completed: bool}
     */
    public function execute(Tenant $tenant, Plan $plan, BillingCycle $cycle, User $actor): array
    {
        if (! $plan->is_active) {
            throw ValidationException::withMessages([
                'plan' => [__('billing.plan_unavailable')],
            ]);
        }

        $this->pricing->assertUsageFitsPlan($tenant, $plan, $this->limits);

        $subscription = $tenant->activeSubscription()->first()
            ?? $tenant->subscriptions()->latest('id')->first();

        if (! $subscription) {
            throw ValidationException::withMessages([
                'plan' => [__('billing.no_subscription')],
            ]);
        }

        if ($this->access->isOpen($subscription) && $subscription->plan_id === $plan->id && $subscription->billing_cycle === $cycle->value) {
            throw ValidationException::withMessages([
                'plan' => [__('billing.already_on_plan')],
            ]);
        }

        return DB::transaction(function () use ($tenant, $plan, $cycle, $subscription, $actor) {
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
                'method' => PaymentMethod::Online->value,
                'provider' => config('billing.payment_provider'),
                'status' => PaymentStatus::Pending->value,
            ]);

            $init = $this->paymentProvider->initiate($payment, $invoice);

            $payment->forceFill([
                'transaction_reference' => $init['provider_reference'],
                'status' => PaymentStatus::Processing->value,
            ])->save();

            if ($init['auto_complete']) {
                $this->completePayment->execute($payment, ['reference' => $init['provider_reference']]);

                app(\App\Actions\Audit\LogActivityAction::class)->execute(
                    'subscription.upgraded',
                    $subscription,
                    ['plan' => $plan->slug, 'cycle' => $cycle->value],
                    $actor,
                    $tenant->id,
                );

                return [
                    'payment' => $payment->fresh(['invoice.plan']),
                    'invoice' => $invoice->fresh(['plan']),
                    'redirect_url' => null,
                    'completed' => true,
                ];
            }

            app(\App\Actions\Audit\LogActivityAction::class)->execute(
                'subscription.upgrade_started',
                $subscription,
                ['plan' => $plan->slug, 'cycle' => $cycle->value],
                $actor,
                $tenant->id,
            );

            return [
                'payment' => $payment->fresh(['invoice.plan']),
                'invoice' => $invoice->fresh(['plan']),
                'redirect_url' => $init['redirect_url'],
                'completed' => false,
            ];
        });
    }
}

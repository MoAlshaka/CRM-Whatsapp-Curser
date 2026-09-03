<?php

namespace App\Actions\Billing;

use App\Contracts\Billing\PaymentProviderContract;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\Subscription;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CompleteSubscriptionPaymentAction
{
    public function __construct(
        private readonly PaymentProviderContract $paymentProvider,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function execute(Payment $payment, array $payload = [], bool $manual = false): Payment
    {
        if ($payment->status === PaymentStatus::Succeeded->value) {
            return $payment;
        }

        if (! $manual) {
            $verification = $this->paymentProvider->verify($payment, $payload);

            if (! $verification['success']) {
                $payment->forceFill([
                    'status' => PaymentStatus::Failed->value,
                    'failure_reason' => $verification['failure_reason'],
                ])->save();

                $payment->invoice?->forceFill([
                    'status' => InvoiceStatus::Failed->value,
                ])->save();

                throw ValidationException::withMessages([
                    'payment' => [__('billing.payment_failed')],
                ]);
            }
        }

        return DB::transaction(function () use ($payment, $manual) {
            $invoice = $payment->invoice()->lockForUpdate()->firstOrFail();
            $subscription = Subscription::query()->lockForUpdate()->findOrFail($payment->subscription_id);

            $payment->forceFill([
                'status' => PaymentStatus::Succeeded->value,
                'paid_at' => now(),
                'method' => $manual ? 'manual' : $payment->method,
            ])->save();

            $invoice->forceFill([
                'status' => InvoiceStatus::Paid->value,
                'paid_at' => now(),
            ])->save();

            $subscription->forceFill([
                'plan_id' => $invoice->plan_id,
                'billing_cycle' => $invoice->billing_cycle,
                'status' => 'active',
                'trial_ends_at' => null,
                'current_period_start' => $invoice->period_start,
                'current_period_end' => $invoice->period_end,
                'cancelled_at' => null,
                'paused_at' => null,
            ])->save();

            return $payment->fresh(['invoice.plan']);
        });
    }
}

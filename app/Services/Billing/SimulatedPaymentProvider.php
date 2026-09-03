<?php

namespace App\Services\Billing;

use App\Contracts\Billing\PaymentProviderContract;
use App\Enums\BillingCycle;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Tenant;
use Illuminate\Support\Str;

final class SimulatedPaymentProvider implements PaymentProviderContract
{
    public function initiate(Payment $payment, Invoice $invoice): array
    {
        $reference = 'sim_'.Str::uuid()->toString();

        return [
            'provider_reference' => $reference,
            'redirect_url' => route('app.billing.payment.return', [
                'locale' => app()->getLocale(),
                'payment' => $payment->id,
                'reference' => $reference,
            ]),
            'auto_complete' => (bool) config('billing.auto_complete'),
        ];
    }

    public function verify(Payment $payment, array $payload = []): array
    {
        $reference = $payload['reference'] ?? $payment->transaction_reference;

        if (! $reference || $reference !== $payment->transaction_reference) {
            return [
                'success' => false,
                'failure_reason' => 'Invalid payment reference',
            ];
        }

        return [
            'success' => true,
            'failure_reason' => null,
        ];
    }
}

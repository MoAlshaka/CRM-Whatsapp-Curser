<?php

namespace App\Contracts\Billing;

use App\Models\Invoice;
use App\Models\Payment;

interface PaymentProviderContract
{
    /**
     * @return array{provider_reference: string, redirect_url: string|null, auto_complete: bool}
     */
    public function initiate(Payment $payment, Invoice $invoice): array;

    /**
     * @param  array<string, mixed>  $payload
     * @return array{success: bool, failure_reason: string|null}
     */
    public function verify(Payment $payment, array $payload = []): array;
}

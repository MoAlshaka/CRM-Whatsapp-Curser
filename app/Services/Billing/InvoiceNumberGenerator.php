<?php

namespace App\Services\Billing;

use App\Models\Invoice;
use App\Models\Tenant;

final class InvoiceNumberGenerator
{
    public function generate(Tenant $tenant): string
    {
        $lastNumber = Invoice::query()
            ->withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->orderByDesc('id')
            ->value('number');

        $sequence = 1;

        if (is_string($lastNumber) && preg_match('/(\d+)$/', $lastNumber, $matches)) {
            $sequence = ((int) $matches[1]) + 1;
        }

        return sprintf('INV-%06d', $sequence);
    }
}

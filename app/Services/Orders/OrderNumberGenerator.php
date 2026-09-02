<?php

namespace App\Services\Orders;

use App\Models\Order;
use App\Models\Tenant;

final class OrderNumberGenerator
{
    public function generate(Tenant $tenant): string
    {
        $lastNumber = Order::query()
            ->withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->orderByDesc('id')
            ->value('number');

        $sequence = 1;

        if (is_string($lastNumber) && preg_match('/(\d+)$/', $lastNumber, $matches)) {
            $sequence = ((int) $matches[1]) + 1;
        }

        return sprintf('ORD-%06d', $sequence);
    }
}

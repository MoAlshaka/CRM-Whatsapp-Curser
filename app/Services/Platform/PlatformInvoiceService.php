<?php

namespace App\Services\Platform;

use App\Models\Invoice;

final class PlatformInvoiceService
{
    /**
     * @return array{invoices: \Illuminate\Contracts\Pagination\LengthAwarePaginator}
     */
    public function paginate(array $filters = [], int $perPage = 15): array
    {
        $query = Invoice::query()
            ->withoutGlobalScope('tenant')
            ->with(['tenant', 'plan'])
            ->latest('issued_at');

        if ($search = $filters['search'] ?? null) {
            $query->where(function ($builder) use ($search): void {
                $builder->where('number', 'like', "%{$search}%")
                    ->orWhereHas('tenant', function ($tenantQuery) use ($search): void {
                        $tenantQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('slug', 'like', "%{$search}%");
                    });
            });
        }

        if ($status = $filters['status'] ?? null) {
            $query->where('status', $status);
        }

        return [
            'invoices' => $query->paginate($perPage),
        ];
    }
}

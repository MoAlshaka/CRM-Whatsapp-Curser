<?php

namespace App\Services\Platform;

use App\Models\Subscription;

final class PlatformSubscriptionService
{
    /**
     * @return array{subscriptions: \Illuminate\Contracts\Pagination\LengthAwarePaginator}
     */
    public function paginate(array $filters = [], int $perPage = 15): array
    {
        $query = Subscription::query()
            ->with(['tenant', 'plan'])
            ->latest('updated_at');

        if ($search = $filters['search'] ?? null) {
            $query->whereHas('tenant', function ($builder) use ($search): void {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        if ($status = $filters['status'] ?? null) {
            $query->where('status', $status);
        }

        if ($planId = $filters['plan_id'] ?? null) {
            $query->where('plan_id', $planId);
        }

        return [
            'subscriptions' => $query->paginate($perPage),
        ];
    }
}

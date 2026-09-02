<?php

namespace App\Services\Platform;

use App\Models\Tenant;
use App\Services\Billing\BillingOverviewService;
use App\Services\LimitEnforcerService;

final class PlatformTenantService
{
    public function __construct(
        private readonly LimitEnforcerService $limits,
        private readonly BillingOverviewService $billing,
    ) {}

    /**
     * @return array{tenants: \Illuminate\Contracts\Pagination\LengthAwarePaginator}
     */
    public function paginate(array $filters = [], int $perPage = 15): array
    {
        $query = Tenant::query()
            ->with(['activeSubscription.plan'])
            ->withCount('users');

        if ($search = $filters['search'] ?? null) {
            $query->where(function ($builder) use ($search): void {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        if ($status = $filters['status'] ?? null) {
            $query->where('status', $status);
        }

        return [
            'tenants' => $query->latest('created_at')->paginate($perPage),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function detail(Tenant $tenant): array
    {
        set_tenant($tenant);

        return [
            'tenant' => $tenant->load(['activeSubscription.plan', 'settings']),
            'usage' => $this->billing->forTenant($tenant)['usage'],
            'users_count' => $tenant->users()->count(),
            'contacts_count' => $this->limits->currentUsage($tenant, 'contacts'),
            'messages_count' => $this->limits->currentUsage($tenant, 'messages'),
        ];
    }
}

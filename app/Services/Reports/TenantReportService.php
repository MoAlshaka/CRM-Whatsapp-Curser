<?php

namespace App\Services\Reports;

use App\Enums\OrderStatus;
use App\Models\Lead;
use App\Models\Order;
use App\Models\PipelineStage;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantSettingsService;

final class TenantReportService
{
    public function __construct(
        private readonly TenantSettingsService $settings,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function summary(Tenant $tenant): array
    {
        $revenue = (float) Order::query()
            ->where('tenant_id', $tenant->id)
            ->where('status', OrderStatus::Delivered)
            ->sum('grand_total');

        $ordersByStatus = Order::query()
            ->where('tenant_id', $tenant->id)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $leadsByStatus = Lead::query()
            ->where('tenant_id', $tenant->id)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $topOwners = User::query()
            ->where('tenant_id', $tenant->id)
            ->whereHas('leads')
            ->withCount('leads')
            ->orderByDesc('leads_count')
            ->limit(5)
            ->get(['id', 'name'])
            ->map(fn (User $user) => [
                'name' => $user->name,
                'total' => $user->leads_count,
            ]);

        return [
            'revenue' => $this->settings->formatMoney($tenant, $revenue),
            'revenue_raw' => $revenue,
            'orders_by_status' => $ordersByStatus,
            'leads_by_status' => $leadsByStatus,
            'top_owners' => $topOwners,
            'total_contacts' => \App\Models\Contact::query()->where('tenant_id', $tenant->id)->count(),
            'total_leads' => Lead::query()->where('tenant_id', $tenant->id)->count(),
            'total_orders' => Order::query()->where('tenant_id', $tenant->id)->count(),
        ];
    }

    /**
     * @return \Illuminate\Support\Collection<int, array{stage: string, total: int}>
     */
    public function leadsByStage(Tenant $tenant): \Illuminate\Support\Collection
    {
        return Lead::query()
            ->where('tenant_id', $tenant->id)
            ->selectRaw('stage_id, count(*) as total')
            ->groupBy('stage_id')
            ->get()
            ->map(function ($row) {
                $stage = PipelineStage::query()->find($row->stage_id);

                return [
                    'stage' => $stage?->name ?? '—',
                    'total' => (int) $row->total,
                ];
            })
            ->sortByDesc('total')
            ->values();
    }
}

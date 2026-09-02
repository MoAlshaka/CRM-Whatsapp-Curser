<?php

use App\Services\Dashboard\PlatformDashboardService;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts.platform')] class extends Component
{
    /** @var array<string, mixed> */
    public array $kpis = [];

    public function mount(PlatformDashboardService $dashboard): void
    {
        $this->kpis = $dashboard->kpis();
    }

    public function with(PlatformDashboardService $dashboard): array
    {
        return [
            'planBreakdown' => $dashboard->planBreakdown(),
        ];
    }
};
?>

<div class="space-y-6">
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <x-ui.kpi-card :label="__('app.kpi_tenants')" :value="(string) ($kpis['total_tenants'] ?? 0)" />
        <x-ui.kpi-card :label="__('app.kpi_active_subscriptions')" :value="(string) ($kpis['active_subscriptions'] ?? 0)" />
        <x-ui.kpi-card :label="__('app.kpi_mrr')" :value="$kpis['mrr'] ?? '0 EGP'" />
        <x-ui.kpi-card :label="__('app.kpi_failed_jobs')" :value="(string) ($kpis['failed_jobs'] ?? 0)" />
    </div>

    <div class="crm-card">
        <h3 class="mb-4 text-lg font-semibold text-text-primary">{{ __('billing.plan_breakdown') }}</h3>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-slate-700/50 text-text-secondary">
                        <th class="px-4 py-2 text-start">{{ __('billing.plan') }}</th>
                        <th class="px-4 py-2 text-start">{{ __('billing.price_monthly') }}</th>
                        <th class="px-4 py-2 text-start">{{ __('billing.subscribers') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($planBreakdown as $row)
                        <tr class="border-b border-slate-700/30">
                            <td class="px-4 py-3 font-medium text-text-primary">{{ $row['plan']->name }}</td>
                            <td class="px-4 py-3">{{ number_format((float) $row['plan']->price_monthly, 2) }} {{ $row['plan']->currency }}</td>
                            <td class="px-4 py-3">{{ $row['subscribers'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="px-4 py-6 text-center text-text-muted">{{ __('billing.no_plans') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

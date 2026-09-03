<?php

use App\Services\Dashboard\PlatformDashboardService;
use App\Services\Monitoring\ProductionReadinessService;
use App\Services\Monitoring\SystemHealthService;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts.platform')] class extends Component
{
    /** @var array<string, mixed> */
    public array $kpis = [];

    /** @var array<string, mixed> */
    public array $health = [];

    public function mount(PlatformDashboardService $dashboard, SystemHealthService $health): void
    {
        $this->kpis = $dashboard->kpis();
        $this->health = $health->snapshot();
    }

    public function with(PlatformDashboardService $dashboard, SystemHealthService $health, ProductionReadinessService $readiness): array
    {
        return [
            'planBreakdown' => $dashboard->planBreakdown(),
            'recentActivity' => $health->recentActivity(),
            'productionChecks' => $readiness->checks(),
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

    <div class="grid gap-4 lg:grid-cols-2">
        <div class="crm-card">
            <h3 class="mb-4 text-lg font-semibold text-text-primary">{{ __('monitoring.system_health') }}</h3>
            <dl class="space-y-3 text-sm">
                <div class="flex items-center justify-between gap-4">
                    <dt class="text-text-secondary">{{ __('monitoring.database') }}</dt>
                    <dd @class([
                        'font-medium',
                        'text-primary' => ($health['database'] ?? false),
                        'text-red-400' => ! ($health['database'] ?? false),
                    ])>
                        {{ ($health['database'] ?? false) ? __('monitoring.healthy') : __('monitoring.unhealthy') }}
                    </dd>
                </div>
                <div class="flex items-center justify-between gap-4">
                    <dt class="text-text-secondary">{{ __('monitoring.cache') }}</dt>
                    <dd @class([
                        'font-medium',
                        'text-primary' => ($health['cache'] ?? false),
                        'text-red-400' => ! ($health['cache'] ?? false),
                    ])>
                        {{ ($health['cache'] ?? false) ? __('monitoring.healthy') : __('monitoring.unhealthy') }}
                    </dd>
                </div>
                <div class="flex items-center justify-between gap-4 border-t border-slate-700/50 pt-3">
                    <dt class="text-text-secondary">{{ __('monitoring.last_backup') }}</dt>
                    <dd class="text-end font-medium text-text-primary">
                        {{ $health['last_backup_human'] ?? __('monitoring.no_backup_yet') }}
                    </dd>
                </div>
                @if ($health['backup_size'] ?? null)
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-text-secondary">{{ __('monitoring.backup_size') }}</dt>
                        <dd class="font-medium text-text-primary">{{ $health['backup_size'] }}</dd>
                    </div>
                @endif
                <p @class([
                    'rounded-lg px-3 py-2 text-xs',
                    'bg-red-500/10 text-red-400' => ($health['backup_stale'] ?? true),
                    'bg-primary/10 text-primary' => ! ($health['backup_stale'] ?? true),
                ])>
                    {{ ($health['backup_stale'] ?? true) ? __('monitoring.backup_stale') : __('monitoring.backup_ok') }}
                </p>
            </dl>
        </div>

        <div class="crm-card">
            <h3 class="mb-4 text-lg font-semibold text-text-primary">{{ __('monitoring.recent_activity') }}</h3>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-700/50 text-text-secondary">
                            <th class="px-2 py-2 text-start">{{ __('monitoring.when') }}</th>
                            <th class="px-2 py-2 text-start">{{ __('monitoring.action') }}</th>
                            <th class="px-2 py-2 text-start">{{ __('monitoring.actor') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentActivity as $log)
                            <tr class="border-b border-slate-700/30">
                                <td class="px-2 py-2 text-text-secondary">{{ $log->created_at?->diffForHumans() }}</td>
                                <td class="px-2 py-2">{{ __('monitoring.actions.'.$log->action, [], app()->getLocale()) !== 'monitoring.actions.'.$log->action ? __('monitoring.actions.'.$log->action) : $log->action }}</td>
                                <td class="px-2 py-2 text-text-secondary">{{ $log->actor?->name ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-2 py-6 text-center text-text-muted">{{ __('monitoring.no_activity') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="crm-card">
        <h3 class="mb-4 text-lg font-semibold text-text-primary">{{ __('monitoring.production_readiness') }}</h3>
        <dl class="grid gap-3 md:grid-cols-2">
            @foreach ($productionChecks as $check)
                <div class="flex items-center justify-between gap-4 rounded-lg bg-slate-900/40 px-3 py-2 text-sm">
                    <dt class="text-text-secondary">{{ __('monitoring.checks.'.$check['key']) }}</dt>
                    <dd @class(['font-medium', 'text-primary' => $check['ok'], 'text-red-400' => ! $check['ok']])>
                        {{ $check['ok'] ? __('monitoring.healthy') : $check['detail'] }}
                    </dd>
                </div>
            @endforeach
        </dl>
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

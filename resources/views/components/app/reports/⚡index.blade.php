<?php

use App\Services\Reports\TenantReportService;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts.app')] class extends Component
{
    /** @var array<string, mixed> */
    public array $summary = [];

    /** @var \Illuminate\Support\Collection<int, array{stage: string, total: int}> */
    public $leadsByStage;

    public function mount(TenantReportService $reports): void
    {
        abort_unless(auth()->user()?->can('reports.view'), 403);

        $tenant = auth()->user()->tenant;
        $this->summary = $reports->summary($tenant);
        $this->leadsByStage = $reports->leadsByStage($tenant);
    }
};
?>

<div>
    <div class="mb-6">
        <h2 class="text-xl font-semibold text-text-primary">{{ __('reports.title') }}</h2>
        <p class="text-sm text-text-secondary">{{ __('reports.subtitle') }}</p>
    </div>

    <div class="mb-6 grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <x-ui.kpi-card :label="__('reports.revenue')" :value="$summary['revenue'] ?? '0'" />
        <x-ui.kpi-card :label="__('reports.total_contacts')" :value="(string) ($summary['total_contacts'] ?? 0)" />
        <x-ui.kpi-card :label="__('reports.total_leads')" :value="(string) ($summary['total_leads'] ?? 0)" />
        <x-ui.kpi-card :label="__('reports.total_orders')" :value="(string) ($summary['total_orders'] ?? 0)" />
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="crm-card overflow-x-auto">
            <h3 class="mb-4 text-lg font-semibold text-text-primary">{{ __('reports.orders_by_status') }}</h3>
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-slate-700/50 text-text-secondary">
                        <th class="px-4 py-2 text-start">{{ __('reports.status') }}</th>
                        <th class="px-4 py-2 text-start">{{ __('reports.count') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($summary['orders_by_status'] ?? [] as $status => $total)
                        <tr class="border-b border-slate-700/30">
                            <td class="px-4 py-3">{{ __('orders.status_'.$status, [], app()->getLocale()) !== 'orders.status_'.$status ? __('orders.status_'.$status) : $status }}</td>
                            <td class="px-4 py-3">{{ $total }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="2" class="px-4 py-6 text-center text-text-secondary">{{ __('reports.no_data') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="crm-card overflow-x-auto">
            <h3 class="mb-4 text-lg font-semibold text-text-primary">{{ __('reports.leads_by_status') }}</h3>
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-slate-700/50 text-text-secondary">
                        <th class="px-4 py-2 text-start">{{ __('reports.status') }}</th>
                        <th class="px-4 py-2 text-start">{{ __('reports.count') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($summary['leads_by_status'] ?? [] as $status => $total)
                        <tr class="border-b border-slate-700/30">
                            <td class="px-4 py-3">{{ __('leads.status_'.$status, [], app()->getLocale()) !== 'leads.status_'.$status ? __('leads.status_'.$status) : $status }}</td>
                            <td class="px-4 py-3">{{ $total }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="2" class="px-4 py-6 text-center text-text-secondary">{{ __('reports.no_data') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="crm-card overflow-x-auto">
            <h3 class="mb-4 text-lg font-semibold text-text-primary">{{ __('reports.leads_by_stage') }}</h3>
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-slate-700/50 text-text-secondary">
                        <th class="px-4 py-2 text-start">{{ __('reports.stage') }}</th>
                        <th class="px-4 py-2 text-start">{{ __('reports.count') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($leadsByStage as $row)
                        <tr class="border-b border-slate-700/30">
                            <td class="px-4 py-3">{{ $row['stage'] }}</td>
                            <td class="px-4 py-3">{{ $row['total'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="2" class="px-4 py-6 text-center text-text-secondary">{{ __('reports.no_data') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="crm-card overflow-x-auto">
            <h3 class="mb-4 text-lg font-semibold text-text-primary">{{ __('reports.top_agents') }}</h3>
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-slate-700/50 text-text-secondary">
                        <th class="px-4 py-2 text-start">{{ __('reports.agent') }}</th>
                        <th class="px-4 py-2 text-start">{{ __('reports.count') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($summary['top_owners'] ?? [] as $row)
                        <tr class="border-b border-slate-700/30">
                            <td class="px-4 py-3">{{ $row['name'] }}</td>
                            <td class="px-4 py-3">{{ $row['total'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="2" class="px-4 py-6 text-center text-text-secondary">{{ __('reports.no_data') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

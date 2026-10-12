<?php

use App\Services\Dashboard\TenantDashboardService;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts.app')] class extends Component
{
    /** @var array<string, mixed> */
    public array $kpis = [];

    public function mount(TenantDashboardService $dashboard): void
    {
        abort_unless(auth()->user()?->can('dashboard.view'), 403);

        if ($tenant = tenant()) {
            $this->kpis = $dashboard->kpis($tenant);
        }
    }
};
?>

<div class="space-y-6">
    @if (config('platform.beta'))
        <div class="rounded-xl border border-primary/30 bg-primary/10 px-4 py-3 text-sm text-primary">
            {{ __('app.beta_banner') }}
        </div>
    @endif

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <x-ui.kpi-card :label="__('app.kpi_leads')" :value="(string) ($kpis['total_leads'] ?? 0)" />
        <x-ui.kpi-card :label="__('app.kpi_conversations')" :value="(string) ($kpis['open_conversations'] ?? 0)" />
        <x-ui.kpi-card :label="__('app.kpi_orders')" :value="(string) ($kpis['delivered_orders'] ?? 0)" />
        <x-ui.kpi-card :label="__('app.kpi_revenue')" :value="$kpis['revenue'] ?? '0'" />
    </div>
</div>

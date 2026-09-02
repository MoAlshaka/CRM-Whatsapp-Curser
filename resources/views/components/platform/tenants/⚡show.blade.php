<?php

use App\Models\Tenant;
use App\Services\Platform\PlatformTenantService;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts.platform')] class extends Component
{
    /** @var array<string, mixed> */
    public array $detail = [];

    public function mount(Tenant $tenant, PlatformTenantService $service): void
    {
        $this->detail = $service->detail($tenant);
    }
};
?>

<div>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-semibold text-text-primary">{{ __('tenants.detail_title') }}</h2>
            <p class="text-sm text-text-secondary">{{ $detail['tenant']->name ?? '' }}</p>
        </div>
        <a href="{{ route('platform.tenants', ['locale' => app()->getLocale()]) }}" class="text-sm text-primary hover:underline">{{ __('tenants.back') }}</a>
    </div>

    @php $tenant = $detail['tenant']; @endphp

    <div class="mb-6 grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <x-ui.kpi-card :label="__('tenants.status')" :value="$tenant->status === 'active' ? __('tenants.status_active') : __('tenants.status_suspended')" />
        <x-ui.kpi-card :label="__('tenants.plan')" :value="$tenant->activeSubscription?->plan?->name ?? '—'" />
        <x-ui.kpi-card :label="__('tenants.users')" :value="(string) ($detail['users_count'] ?? 0)" />
        <x-ui.kpi-card :label="__('reports.total_contacts')" :value="(string) ($detail['contacts_count'] ?? 0)" />
    </div>

    <div class="crm-card">
        <h3 class="mb-4 text-lg font-semibold text-text-primary">{{ __('tenants.usage') }}</h3>
        <dl class="grid gap-4 sm:grid-cols-2">
            @foreach (['users', 'contacts', 'messages', 'channels'] as $metric)
                @php $row = $detail['usage'][$metric] ?? null; @endphp
                @if ($row)
                    <div class="rounded-lg border border-slate-700/40 p-4">
                        <dt class="text-sm text-text-secondary">{{ __('billing.metric_'.$metric) }}</dt>
                        <dd class="mt-1 text-lg font-semibold text-text-primary">
                            {{ $row['used'] ?? 0 }}
                            @if (! empty($row['limit']))
                                <span class="text-sm font-normal text-text-muted">/ {{ $row['limit'] }}</span>
                            @endif
                        </dd>
                    </div>
                @endif
            @endforeach
        </dl>
    </div>
</div>

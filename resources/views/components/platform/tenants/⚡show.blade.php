<?php

use App\Actions\Platform\UpdateTenantNameAction;
use App\Actions\Platform\UpdateTenantStatusAction;
use App\Models\Tenant;
use App\Services\Platform\PlatformTenantService;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts.platform')] class extends Component
{
    public int $tenantId;

    public string $formName = '';

    public function mount(Tenant $tenant): void
    {
        $this->tenantId = $tenant->id;
        $this->formName = $tenant->name;
    }

    public function saveName(UpdateTenantNameAction $action): void
    {
        $validated = $this->validate([
            'formName' => ['required', 'string', 'max:255'],
        ]);

        $tenant = Tenant::query()->findOrFail($this->tenantId);
        $updated = $action->execute($tenant, $validated['formName']);
        $this->formName = $updated->name;
        $this->dispatch('notify', type: 'success', message: __('tenants.name_updated'));
    }

    public function updateStatus(string $status, UpdateTenantStatusAction $action): void
    {
        $tenant = Tenant::query()->findOrFail($this->tenantId);
        $action->execute($tenant, $status);
        $this->dispatch('notify', type: 'success', message: __('tenants.status_updated'));
    }

    public function with(PlatformTenantService $service): array
    {
        $tenant = Tenant::query()->findOrFail($this->tenantId);

        return [
            'detail' => $service->detail($tenant),
        ];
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

    <div class="crm-card mb-6">
        <h3 class="mb-4 text-lg font-semibold text-text-primary">{{ __('tenants.edit_name') }}</h3>
        <form wire:submit="saveName" class="flex flex-wrap items-end gap-3">
            <div class="min-w-[16rem] flex-1">
                <label class="mb-1 block text-sm text-text-secondary">{{ __('tenants.name') }}</label>
                <input wire:model="formName" type="text" class="crm-input">
                @error('formName') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
            </div>
            <button type="submit" class="crm-btn-primary !w-auto px-5 py-3">{{ __('tenants.save') }}</button>
            @if ($tenant->status === 'active')
                <button type="button" wire:click="updateStatus('suspended')" class="inline-flex rounded-md p-2 text-red-400 hover:text-red-300" title="{{ __('tenants.suspend') }}" aria-label="{{ __('tenants.suspend') }}">
                    <x-ui.action-icon name="suspend" />
                </button>
            @else
                <button type="button" wire:click="updateStatus('active')" class="inline-flex rounded-md p-2 text-primary hover:text-primary-hover" title="{{ __('tenants.activate') }}" aria-label="{{ __('tenants.activate') }}">
                    <x-ui.action-icon name="activate" />
                </button>
            @endif
        </form>
    </div>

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

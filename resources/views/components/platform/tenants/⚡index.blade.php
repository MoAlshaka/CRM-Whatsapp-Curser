<?php

use App\Actions\Platform\UpdateTenantStatusAction;
use App\Models\Tenant;
use App\Services\Platform\PlatformTenantService;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.platform')] class extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updateStatus(int $tenantId, string $status, UpdateTenantStatusAction $action): void
    {
        $tenant = Tenant::query()->findOrFail($tenantId);
        $action->execute($tenant, $status);
        $this->dispatch('notify', type: 'success', message: __('tenants.status_updated'));
    }

    public function with(PlatformTenantService $service): array
    {
        return $service->paginate([
            'search' => $this->search,
            'status' => $this->statusFilter ?: null,
        ]);
    }
};
?>

<div>
    <div class="mb-6">
        <h2 class="text-xl font-semibold text-text-primary">{{ __('tenants.title') }}</h2>
        <p class="text-sm text-text-secondary">{{ __('tenants.subtitle') }}</p>
    </div>

    <div class="mb-4 flex flex-wrap gap-3">
        <input wire:model.live.debounce.300ms="search" type="search" class="crm-input max-w-xs" placeholder="{{ __('tenants.search_placeholder') }}">
        <x-ui.select-menu>
<select wire:model.live="statusFilter" class="crm-input max-w-[180px]">
            <option value="">{{ __('tenants.all_statuses') }}</option>
            <option value="active">{{ __('tenants.status_active') }}</option>
            <option value="suspended">{{ __('tenants.status_suspended') }}</option>
        </select>
</x-ui.select-menu>
    </div>

    <div class="crm-card overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead>
                <tr class="border-b border-slate-700/50 text-text-secondary">
                    <th class="px-4 py-3 text-start">{{ __('tenants.name') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('tenants.plan') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('tenants.users') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('tenants.status') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('tenants.created') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('tenants.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($tenants as $tenant)
                    <tr class="border-b border-slate-700/30" wire:key="tenant-{{ $tenant->id }}">
                        <td class="px-4 py-3">
                            <a href="{{ route('platform.tenants.show', ['locale' => app()->getLocale(), 'tenant' => $tenant->id]) }}" class="font-medium text-primary hover:underline">
                                {{ $tenant->name }}
                            </a>
                            <p class="text-xs text-text-muted">{{ $tenant->slug }}</p>
                        </td>
                        <td class="px-4 py-3 text-text-secondary">{{ $tenant->activeSubscription?->plan?->name ?? '—' }}</td>
                        <td class="px-4 py-3">{{ $tenant->users_count }}</td>
                        <td class="px-4 py-3">
                            <span @class([
                                'text-primary' => $tenant->status === 'active',
                                'text-red-400' => $tenant->status === 'suspended',
                            ])>
                                {{ $tenant->status === 'active' ? __('tenants.status_active') : __('tenants.status_suspended') }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-text-secondary">{{ $tenant->created_at?->format('Y-m-d') }}</td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap gap-1">
                                <a href="{{ route('platform.tenants.show', ['locale' => app()->getLocale(), 'tenant' => $tenant->id]) }}" class="inline-flex rounded-md p-1.5 text-text-secondary hover:text-text-primary" title="{{ __('tenants.view') }}" aria-label="{{ __('tenants.view') }}">
                                    <x-ui.action-icon name="view" />
                                </a>
                                @if ($tenant->status === 'active')
                                    <button type="button" wire:click="updateStatus({{ $tenant->id }}, 'suspended')" class="inline-flex rounded-md p-1.5 text-red-400 hover:text-red-300" title="{{ __('tenants.suspend') }}" aria-label="{{ __('tenants.suspend') }}">
                                        <x-ui.action-icon name="suspend" />
                                    </button>
                                @else
                                    <button type="button" wire:click="updateStatus({{ $tenant->id }}, 'active')" class="inline-flex rounded-md p-1.5 text-primary hover:text-primary-hover" title="{{ __('tenants.activate') }}" aria-label="{{ __('tenants.activate') }}">
                                        <x-ui.action-icon name="activate" />
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-text-secondary">{{ __('tenants.no_results') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $tenants->links() }}
    </div>
</div>

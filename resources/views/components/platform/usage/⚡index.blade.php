<?php

use App\Models\Tenant;
use App\Services\LimitEnforcerService;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.platform')] class extends Component
{
    use WithPagination;

    public string $search = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function with(LimitEnforcerService $limits): array
    {
        $tenants = Tenant::query()
            ->with(['activeSubscription.plan'])
            ->when($this->search !== '', fn ($q) => $q->where('name', 'like', '%'.$this->search.'%'))
            ->latest()
            ->paginate(15);

        $rows = $tenants->getCollection()->map(function (Tenant $tenant) use ($limits) {
            $plan = $tenant->activeSubscription?->plan;

            return [
                'tenant' => $tenant,
                'plan' => $plan?->name ?? '—',
                'users' => $limits->currentUsage($tenant, 'users'),
                'users_limit' => $plan?->users_limit,
                'contacts' => $limits->currentUsage($tenant, 'contacts'),
                'contacts_limit' => $plan?->contacts_limit,
                'messages' => $limits->currentUsage($tenant, 'messages'),
                'messages_limit' => $plan?->messages_limit,
                'channels' => $limits->currentUsage($tenant, 'channels'),
                'channels_limit' => $plan?->channels_limit,
            ];
        });

        $tenants->setCollection($rows);

        return ['rows' => $tenants];
    }
};
?>

<div>
    <div class="mb-6">
        <h2 class="text-xl font-semibold text-text-primary">{{ __('platform.usage') }}</h2>
        <p class="text-sm text-text-secondary">{{ __('platform.usage_subtitle') }}</p>
    </div>

    <div class="mb-4">
        <input wire:model.live.debounce.300ms="search" type="search" class="crm-input max-w-xs" placeholder="{{ __('platform.search_tenants') }}">
    </div>

    <div class="crm-card overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead>
                <tr class="border-b border-slate-700/50 text-text-secondary">
                    <th class="px-4 py-3 text-start">{{ __('platform.tenant') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('platform.plan') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('platform.users') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('platform.contacts') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('platform.messages') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('platform.channels') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr class="border-b border-slate-700/30" wire:key="usage-{{ $row['tenant']->id }}">
                        <td class="px-4 py-3 font-medium text-text-primary">{{ $row['tenant']->name }}</td>
                        <td class="px-4 py-3 text-text-secondary">{{ $row['plan'] }}</td>
                        <td class="px-4 py-3 text-text-secondary">{{ $row['users'] }} / {{ $row['users_limit'] ?? '∞' }}</td>
                        <td class="px-4 py-3 text-text-secondary">{{ $row['contacts'] }} / {{ $row['contacts_limit'] ?? '∞' }}</td>
                        <td class="px-4 py-3 text-text-secondary">{{ $row['messages'] }} / {{ $row['messages_limit'] ?? '∞' }}</td>
                        <td class="px-4 py-3 text-text-secondary">{{ $row['channels'] }} / {{ $row['channels_limit'] ?? '∞' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-text-secondary">{{ __('platform.no_tenants') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $rows->links() }}</div>
</div>

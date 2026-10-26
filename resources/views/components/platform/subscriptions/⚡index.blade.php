<?php

use App\Actions\Platform\RenewSubscriptionManuallyAction;
use App\Enums\BillingCycle;
use App\Models\Plan;
use App\Models\Subscription;
use App\Services\Platform\PlatformSubscriptionService;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.platform')] class extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = '';

    public ?int $renewingId = null;

    public string $renewPlanId = '';

    public string $renewCycle = 'monthly';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function openRenew(int $subscriptionId): void
    {
        $subscription = Subscription::query()->findOrFail($subscriptionId);
        $this->renewingId = $subscription->id;
        $this->renewPlanId = (string) $subscription->plan_id;
        $this->renewCycle = $subscription->billing_cycle ?: 'monthly';
    }

    public function renew(RenewSubscriptionManuallyAction $action): void
    {
        $validated = $this->validate([
            'renewPlanId' => ['required', 'integer', 'exists:plans,id'],
            'renewCycle' => ['required', 'in:monthly,yearly'],
        ]);

        $subscription = Subscription::query()->with('tenant')->findOrFail($this->renewingId);
        $plan = Plan::query()->where('is_active', true)->findOrFail($validated['renewPlanId']);

        $action->execute($subscription->tenant, $plan, BillingCycle::from($validated['renewCycle']));

        $this->renewingId = null;
        $this->dispatch('notify', type: 'success', message: __('billing.renewed_manually'));
    }

    public function cancelRenew(): void
    {
        $this->renewingId = null;
    }

    public function with(PlatformSubscriptionService $service): array
    {
        return array_merge(
            $service->paginate([
                'search' => $this->search,
                'status' => $this->statusFilter ?: null,
            ]),
            ['plans' => Plan::query()->orderBy('sort_order')->get()]
        );
    }
};
?>

<div>
    <div class="mb-6">
        <h2 class="text-xl font-semibold text-text-primary">{{ __('billing.subscriptions_title') }}</h2>
        <p class="text-sm text-text-secondary">{{ __('billing.subscriptions_subtitle') }}</p>
    </div>

    <div class="mb-4 flex flex-wrap gap-3">
        <input wire:model.live.debounce.300ms="search" type="search" class="crm-input max-w-xs" placeholder="{{ __('billing.search_tenant') }}">
        <x-ui.select-menu>
<select wire:model.live="statusFilter" class="crm-input max-w-[180px]">
            <option value="">{{ __('billing.all_statuses') }}</option>
            <option value="trialing">{{ __('billing.status_trialing') }}</option>
            <option value="active">{{ __('billing.status_active') }}</option>
            <option value="past_due">{{ __('billing.status_past_due') }}</option>
            <option value="cancelled">{{ __('billing.status_cancelled') }}</option>
            <option value="paused">{{ __('billing.status_paused') }}</option>
        </select>
</x-ui.select-menu>
    </div>

    <div class="crm-card overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead>
                <tr class="border-b border-slate-700/50 text-text-secondary">
                    <th class="px-4 py-3 text-start">{{ __('billing.tenant') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('billing.plan') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('billing.cycle') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('billing.status') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('billing.period_ends_label') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('tenants.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($subscriptions as $subscription)
                    <tr class="border-b border-slate-700/30" wire:key="sub-{{ $subscription->id }}">
                        <td class="px-4 py-3">
                            <p class="font-medium text-text-primary">{{ $subscription->tenant?->name }}</p>
                            <p class="text-xs text-text-muted">{{ $subscription->tenant?->slug }}</p>
                        </td>
                        <td class="px-4 py-3">{{ $subscription->plan?->name }}</td>
                        <td class="px-4 py-3">{{ __('billing.cycle_'.$subscription->billing_cycle) }}</td>
                        <td class="px-4 py-3">{{ __('billing.status_'.$subscription->status) }}</td>
                        <td class="px-4 py-3 text-text-secondary">{{ $subscription->current_period_end?->format('Y-m-d') ?? '—' }}</td>
                        <td class="px-4 py-3">
                            <button type="button" wire:click="openRenew({{ $subscription->id }})" class="text-sm text-primary hover:underline">
                                {{ __('billing.renew_cash') }}
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-6 text-center text-text-secondary">{{ __('billing.no_subscriptions') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $subscriptions->links() }}</div>

    @if ($renewingId)
        <x-ui.modal :title="__('billing.renew_for_tenant')" on-close="cancelRenew">
            <form wire:submit="renew" class="space-y-4">
                <div>
                    <label class="mb-1 block text-sm text-text-secondary">{{ __('billing.plan') }}</label>
                    <x-ui.select-menu>
                        <select wire:model="renewPlanId" class="crm-input">
                            @foreach ($plans->where('is_active', true) as $plan)
                                <option value="{{ $plan->id }}">{{ $plan->name }}</option>
                            @endforeach
                        </select>
                    </x-ui.select-menu>
                    @error('renewPlanId') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="mb-1 block text-sm text-text-secondary">{{ __('billing.cycle') }}</label>
                    <x-ui.select-menu>
                        <select wire:model="renewCycle" class="crm-input">
                            <option value="monthly">{{ __('billing.cycle_monthly') }}</option>
                            <option value="yearly">{{ __('billing.cycle_yearly') }}</option>
                        </select>
                    </x-ui.select-menu>
                </div>
                <div class="flex justify-end gap-3">
                    <button type="button" wire:click="cancelRenew" class="crm-btn-secondary">{{ __('orders.close') }}</button>
                    <button type="submit" class="crm-btn-primary !w-auto px-5">{{ __('billing.renew_cash') }}</button>
                </div>
            </form>
        </x-ui.modal>
    @endif
</div>

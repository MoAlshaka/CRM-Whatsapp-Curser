<?php

use App\Actions\Billing\CancelSubscriptionAction;
use App\Actions\Billing\InitiatePlanUpgradeAction;
use App\Enums\BillingCycle;
use App\Models\Invoice;
use App\Models\Plan;
use App\Services\Billing\BillingOverviewService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts.app')] class extends Component
{
    use AuthorizesRequests;

    /** @var array<string, mixed> */
    public array $overview = [];

    public string $billingCycle = 'monthly';

    public function mount(BillingOverviewService $billing): void
    {
        abort_unless(auth()->user()?->can('billing.manage'), 403);

        if ($tenant = $this->currentTenant()) {
            $this->overview = $billing->forTenant($tenant);
            $this->billingCycle = $tenant->activeSubscription?->billing_cycle ?? 'monthly';
        }
    }

    public function upgrade(int $planId, InitiatePlanUpgradeAction $action): void
    {
        abort_unless(auth()->user()?->can('billing.manage'), 403);

        $plan = Plan::query()->where('is_active', true)->findOrFail($planId);
        $cycle = BillingCycle::from($this->billingCycle);

        try {
            $result = $action->execute($this->currentTenant(), $plan, $cycle, auth()->user());
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                $this->addError('billing', $messages[0]);
            }

            return;
        }

        if ($result['completed']) {
            $this->refreshOverview();
            $this->dispatch('notify', type: 'success', message: __('billing.upgrade_success'));

            return;
        }

        if ($result['redirect_url']) {
            $this->redirect($result['redirect_url']);

            return;
        }
    }

    public function cancel(CancelSubscriptionAction $action): void
    {
        abort_unless(auth()->user()?->can('billing.manage'), 403);

        $action->execute($this->currentTenant());
        $this->refreshOverview();
        $this->dispatch('notify', type: 'success', message: __('billing.cancelled'));
    }

    private function currentTenant(): \App\Models\Tenant
    {
        $tenant = auth()->user()?->tenant;
        abort_if(! $tenant, 403);
        set_tenant($tenant);

        return $tenant;
    }

    private function refreshOverview(): void
    {
        $tenant = $this->currentTenant();
        $this->overview = app(BillingOverviewService::class)->forTenant($tenant);
        $this->billingCycle = $tenant->activeSubscription?->billing_cycle ?? $this->billingCycle;
    }

    public function with(BillingOverviewService $billing): array
    {
        return [
            'plans' => $billing->availablePlans(),
            'invoices' => Invoice::query()->with('plan')->latest('issued_at')->limit(10)->get(),
        ];
    }
};
?>

<div>
    <div class="mb-6">
        <h2 class="text-xl font-semibold text-text-primary">{{ __('billing.title') }}</h2>
        <p class="text-sm text-text-secondary">{{ __('billing.subtitle') }}</p>
    </div>

    @error('billing')
        <div class="crm-card mb-4 border border-red-500/40 text-sm text-red-400">{{ $message }}</div>
    @enderror

    @if (session('billing_notice'))
        <div class="crm-card mb-4 border border-amber-500/40 text-sm text-amber-300">{{ session('billing_notice') }}</div>
    @endif

    @if (session('billing_success'))
        <div class="crm-card mb-4 border border-primary/40 text-sm text-primary">{{ session('billing_success') }}</div>
    @endif

    @if ($overview['plan'] ?? null)
        <div class="crm-card mb-6">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="text-sm text-text-secondary">{{ __('billing.current_plan') }}</p>
                    <h3 class="text-2xl font-bold text-text-primary">{{ $overview['plan']->name }}</h3>
                    <p class="mt-1 text-text-secondary">
                        {{ number_format((float) $overview['plan']->price_monthly, 2) }}
                        {{ $overview['plan']->currency }} / {{ __('billing.month') }}
                    </p>
                </div>
                <div class="text-end">
                    <span class="rounded-full bg-primary/10 px-3 py-1 text-sm text-primary">
                        {{ __('billing.status_'.$overview['status_label']) }}
                    </span>
                    @if ($overview['trial_days_left'] !== null)
                        <p class="mt-2 text-xs text-text-muted">
                            {{ __('billing.trial_days_left', ['days' => $overview['trial_days_left']]) }}
                        </p>
                    @endif
                    @if ($overview['period_end'])
                        <p class="mt-1 text-xs text-text-muted">
                            {{ __('billing.period_ends', ['date' => $overview['period_end']]) }}
                        </p>
                    @endif
                    @if (in_array($overview['status_label'], ['active', 'trialing', 'past_due'], true))
                        <button type="button" wire:click="cancel" wire:confirm="{{ __('billing.cancel_confirm') }}" class="mt-3 text-xs text-red-400 hover:underline">
                            {{ __('billing.cancel_subscription') }}
                        </button>
                    @endif
                </div>
            </div>
        </div>

        <div class="crm-card mb-6">
            <h3 class="mb-4 text-lg font-semibold text-text-primary">{{ __('billing.usage') }}</h3>
            <div class="space-y-4">
                @foreach (['users', 'contacts', 'messages', 'channels'] as $metric)
                    @php $row = $overview['usage'][$metric] ?? null; @endphp
                    @if ($row)
                        <div>
                            <div class="mb-1 flex justify-between text-sm">
                                <span class="text-text-secondary">{{ __('billing.metric_'.$metric) }}</span>
                                <span class="text-text-primary">
                                    {{ $row['used'] }}
                                    @if ($row['limit'])
                                        / {{ $row['limit'] }}
                                    @endif
                                </span>
                            </div>
                            @if ($row['limit'])
                                <div class="h-2 overflow-hidden rounded-full bg-slate-800">
                                    <div class="h-full rounded-full bg-primary" style="width: {{ $row['percent'] }}%"></div>
                                </div>
                            @endif
                        </div>
                    @endif
                @endforeach
            </div>
        </div>
    @else
        <div class="crm-card mb-6 text-text-secondary">{{ __('billing.no_subscription') }}</div>
    @endif

    <div class="crm-card mb-6">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <h3 class="text-lg font-semibold text-text-primary">{{ __('billing.available_plans') }}</h3>
            <x-ui.select-menu>
<select wire:model="billingCycle" class="crm-input max-w-[160px]">
                <option value="monthly">{{ __('billing.cycle_monthly') }}</option>
                <option value="yearly">{{ __('billing.cycle_yearly') }}</option>
            </select>
</x-ui.select-menu>
        </div>
        <div class="grid gap-4 md:grid-cols-2">
            @foreach ($plans as $plan)
                @php
                    $isCurrent = ($overview['plan']?->id ?? null) === $plan->id;
                    $price = $billingCycle === 'yearly' ? $plan->price_yearly : $plan->price_monthly;
                @endphp
                <div @class(['rounded-xl border p-4', 'border-primary bg-primary/5' => $isCurrent, 'border-slate-700/50' => ! $isCurrent])>
                    <h4 class="font-semibold text-text-primary">{{ $plan->name }}</h4>
                    <p class="mt-1 text-2xl font-bold text-primary">
                        {{ number_format((float) $price, 0) }}
                        <span class="text-sm font-normal text-text-secondary">{{ $plan->currency }}/{{ $billingCycle === 'yearly' ? __('billing.year') : __('billing.month') }}</span>
                    </p>
                    <ul class="mt-3 space-y-1 text-sm text-text-secondary">
                        <li>{{ __('billing.limit_users', ['count' => $plan->users_limit]) }}</li>
                        <li>{{ __('billing.limit_contacts', ['count' => number_format($plan->contacts_limit)]) }}</li>
                        <li>{{ __('billing.limit_messages', ['count' => number_format($plan->messages_limit)]) }}</li>
                        <li>{{ __('billing.limit_channels', ['count' => $plan->channels_limit]) }}</li>
                    </ul>
                    @if (! $isCurrent)
                        <button type="button" wire:click="upgrade({{ $plan->id }})" class="crm-btn-primary mt-4 !w-auto px-4 py-2 text-sm">
                            {{ __('billing.upgrade') }}
                        </button>
                    @elseif (! ($overview['access_open'] ?? false))
                        <button type="button" wire:click="upgrade({{ $plan->id }})" class="crm-btn-primary mt-4 !w-auto px-4 py-2 text-sm">
                            {{ __('billing.renew_subscription') }}
                        </button>
                    @else
                        <p class="mt-4 text-xs text-primary">{{ __('billing.current_plan_badge') }}</p>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    <div class="crm-card">
        <h3 class="mb-4 text-lg font-semibold text-text-primary">{{ __('billing.invoices') }}</h3>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-slate-700/50 text-text-secondary">
                        <th class="px-4 py-2 text-start">{{ __('billing.invoice_number') }}</th>
                        <th class="px-4 py-2 text-start">{{ __('billing.plan') }}</th>
                        <th class="px-4 py-2 text-start">{{ __('billing.total') }}</th>
                        <th class="px-4 py-2 text-start">{{ __('billing.status') }}</th>
                        <th class="px-4 py-2 text-start">{{ __('billing.issued_at') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($invoices as $invoice)
                        <tr class="border-b border-slate-700/30" wire:key="invoice-{{ $invoice->id }}">
                            <td class="px-4 py-3 font-medium text-text-primary">{{ $invoice->number }}</td>
                            <td class="px-4 py-3">{{ $invoice->plan?->name }}</td>
                            <td class="px-4 py-3">{{ number_format((float) $invoice->total, 2) }} {{ $invoice->currency }}</td>
                            <td class="px-4 py-3">{{ __('billing.invoice_status_'.$invoice->status) }}</td>
                            <td class="px-4 py-3 text-text-secondary">{{ $invoice->issued_at?->format('Y-m-d') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-6 text-center text-text-secondary">{{ __('billing.no_invoices') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

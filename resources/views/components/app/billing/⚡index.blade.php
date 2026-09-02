<?php

use App\Services\Billing\BillingOverviewService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts.app')] class extends Component
{
    use AuthorizesRequests;

    /** @var array<string, mixed> */
    public array $overview = [];

    public function mount(BillingOverviewService $billing): void
    {
        abort_unless(auth()->user()?->can('billing.manage'), 403);

        if ($tenant = tenant()) {
            $this->overview = $billing->forTenant($tenant);
        }
    }

    public function with(BillingOverviewService $billing): array
    {
        return [
            'plans' => $billing->availablePlans(),
        ];
    }
};
?>

<div>
    <div class="mb-6">
        <h2 class="text-xl font-semibold text-text-primary">{{ __('billing.title') }}</h2>
        <p class="text-sm text-text-secondary">{{ __('billing.subtitle') }}</p>
    </div>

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

    <div class="crm-card">
        <h3 class="mb-4 text-lg font-semibold text-text-primary">{{ __('billing.available_plans') }}</h3>
        <div class="grid gap-4 md:grid-cols-2">
            @foreach ($plans as $plan)
                <div @class(['rounded-xl border p-4', 'border-primary bg-primary/5' => ($overview['plan']?->id ?? null) === $plan->id, 'border-slate-700/50' => ($overview['plan']?->id ?? null) !== $plan->id])>
                    <h4 class="font-semibold text-text-primary">{{ $plan->name }}</h4>
                    <p class="mt-1 text-2xl font-bold text-primary">
                        {{ number_format((float) $plan->price_monthly, 0) }}
                        <span class="text-sm font-normal text-text-secondary">{{ $plan->currency }}/{{ __('billing.month') }}</span>
                    </p>
                    <ul class="mt-3 space-y-1 text-sm text-text-secondary">
                        <li>{{ __('billing.limit_users', ['count' => $plan->users_limit]) }}</li>
                        <li>{{ __('billing.limit_contacts', ['count' => number_format($plan->contacts_limit)]) }}</li>
                        <li>{{ __('billing.limit_messages', ['count' => number_format($plan->messages_limit)]) }}</li>
                        <li>{{ __('billing.limit_channels', ['count' => $plan->channels_limit]) }}</li>
                    </ul>
                </div>
            @endforeach
        </div>
        <p class="mt-4 text-xs text-text-muted">{{ __('billing.upgrade_note') }}</p>
    </div>
</div>

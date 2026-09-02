<?php

use App\Models\Plan;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts.platform')] class extends Component
{
    public function with(): array
    {
        return [
            'plans' => Plan::query()->orderBy('sort_order')->get(),
        ];
    }
};
?>

<div>
    <div class="mb-6">
        <h2 class="text-xl font-semibold text-text-primary">{{ __('billing.plans_title') }}</h2>
        <p class="text-sm text-text-secondary">{{ __('billing.plans_subtitle') }}</p>
    </div>

    <div class="crm-card overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead>
                <tr class="border-b border-slate-700/50 text-text-secondary">
                    <th class="px-4 py-3 text-start">{{ __('billing.plan') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('billing.price_monthly') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('billing.price_yearly') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('billing.limits') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('billing.status') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($plans as $plan)
                    <tr class="border-b border-slate-700/30" wire:key="plan-{{ $plan->id }}">
                        <td class="px-4 py-3 font-medium text-text-primary">{{ $plan->name }}</td>
                        <td class="px-4 py-3">{{ number_format((float) $plan->price_monthly, 2) }} {{ $plan->currency }}</td>
                        <td class="px-4 py-3">{{ number_format((float) $plan->price_yearly, 2) }} {{ $plan->currency }}</td>
                        <td class="px-4 py-3 text-xs text-text-secondary">
                            {{ $plan->users_limit }} {{ __('billing.metric_users') }},
                            {{ number_format($plan->contacts_limit) }} {{ __('billing.metric_contacts') }}
                        </td>
                        <td class="px-4 py-3">
                            <span @class(['text-primary' => $plan->is_active, 'text-text-muted' => ! $plan->is_active])>
                                {{ $plan->is_active ? __('billing.active') : __('billing.inactive') }}
                            </span>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

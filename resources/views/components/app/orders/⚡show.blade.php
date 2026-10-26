<?php

use App\Actions\Orders\CancelOrderAction;
use App\Actions\Orders\ChangeOrderStatusAction;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\Orders\OrderStatusTransitionService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts.app')] class extends Component
{
    use AuthorizesRequests;

    public Order $order;

    public function mount(Order $order): void
    {
        $this->authorize('view', $order);
        $this->order = $order->load(['contact', 'items', 'assignee', 'creator']);
    }

    public function changeStatus(string $status, ChangeOrderStatusAction $action): void
    {
        abort_unless(auth()->user()?->can('orders.change_status'), 403);
        $this->authorize('update', $this->order);

        try {
            $this->order = $action->execute($this->order, OrderStatus::from($status), auth()->user());
        } catch (ValidationException $exception) {
            $this->dispatch('notify', type: 'error', message: collect($exception->errors())->flatten()->first() ?: $exception->getMessage());

            return;
        }

        $this->dispatch('notify', type: 'success', message: __('orders.status_updated'));
    }

    public function cancelOrder(CancelOrderAction $action): void
    {
        $this->authorize('cancel', $this->order);

        try {
            $this->order = $action->execute($this->order, auth()->user());
        } catch (ValidationException $exception) {
            $this->dispatch('notify', type: 'error', message: collect($exception->errors())->flatten()->first() ?: $exception->getMessage());

            return;
        }

        $this->dispatch('notify', type: 'success', message: __('orders.cancelled'));
    }

    public function with(): array
    {
        $service = app(OrderStatusTransitionService::class);
        $flow = OrderStatus::fulfillmentFlow();
        $currentIndex = array_search($this->order->status, $flow, true);

        $next = collect(OrderStatus::cases())
            ->filter(fn (OrderStatus $status) => $service->canTransition($this->order->status, $status))
            ->values();

        return [
            'flow' => $flow,
            'currentIndex' => $currentIndex === false ? null : $currentIndex,
            'nextStatuses' => $next->reject(fn (OrderStatus $status) => $status === OrderStatus::Cancelled)->values(),
            'histories' => $this->order->statusHistories()->with('changedBy')->latest()->get(),
        ];
    }
};
?>

<div>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            <a href="{{ route('app.orders', ['locale' => app()->getLocale()]) }}" class="text-text-secondary hover:text-text-primary" title="{{ __('orders.back') }}">
                <svg class="h-5 w-5 rtl:rotate-180" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" /></svg>
            </a>
            <div>
                <h2 class="text-xl font-semibold text-text-primary">{{ $order->number }}</h2>
                <p class="text-sm text-text-secondary">{{ __('orders.details') }}</p>
            </div>
        </div>
        <span class="rounded-full bg-primary/10 px-3 py-1 text-sm text-primary">{{ __('orders.status_'.$order->status->value) }}</span>
    </div>

    <div class="crm-card mb-6 space-y-4">
        <div>
            <h3 class="text-base font-semibold text-text-primary">{{ __('orders.status') }}</h3>
            <p class="mt-1 text-sm text-text-secondary">{{ __('orders.flow_hint') }}</p>
        </div>

        <ol class="flex flex-wrap items-center gap-2">
            @foreach ($flow as $index => $step)
                @php
                    $isCurrent = $order->status === $step;
                    $isDone = $currentIndex !== null && $index < $currentIndex;
                @endphp
                <li class="flex items-center gap-2">
                    @if ($index > 0)
                        <svg class="h-3 w-3 text-text-secondary rtl:rotate-180" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
                    @endif
                    <span @class([
                        'rounded-full px-3 py-1 text-xs',
                        'bg-primary text-white' => $isCurrent,
                        'bg-emerald-500/15 text-emerald-300' => $isDone,
                        'bg-slate-800 text-text-secondary' => ! $isCurrent && ! $isDone,
                    ])>{{ __('orders.status_'.$step->value) }}</span>
                </li>
            @endforeach
        </ol>

        @if ($order->status === \App\Enums\OrderStatus::Cancelled || $order->status === \App\Enums\OrderStatus::Returned)
            <p class="text-sm text-text-secondary">{{ __('orders.status_'.$order->status->value) }}</p>
        @endif

        <div class="flex flex-wrap items-center gap-3">
            @can('orders.change_status')
                @foreach ($nextStatuses as $statusOption)
                    <button type="button" wire:click="changeStatus('{{ $statusOption->value }}')" class="crm-btn-primary !w-auto px-5 py-2.5">
                        {{ __('orders.move_to', ['status' => __('orders.status_'.$statusOption->value)]) }}
                    </button>
                @endforeach
            @endcan
            @can('cancel', $order)
                @if (! $order->status->isTerminal())
                    <button type="button" wire:click="cancelOrder" class="inline-flex rounded-md p-1.5 text-red-400 hover:text-red-300" title="{{ __('orders.cancel') }}" aria-label="{{ __('orders.cancel') }}">
                        <x-ui.action-icon name="cancel" />
                    </button>
                @endif
            @endcan
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="crm-card space-y-3 text-sm lg:col-span-1">
            <h3 class="text-base font-semibold text-text-primary">{{ __('orders.contact') }}</h3>
            <div class="flex justify-between gap-3">
                <span class="text-text-secondary">{{ __('orders.contact') }}</span>
                <span class="text-text-primary">{{ $order->contact?->name ?? '—' }}</span>
            </div>
            <div class="flex justify-between gap-3">
                <span class="text-text-secondary">{{ __('orders.created_by') }}</span>
                <span class="text-text-primary">{{ $order->creator?->name ?? '—' }}</span>
            </div>
            <div class="flex justify-between gap-3">
                <span class="text-text-secondary">{{ __('orders.assignee') }}</span>
                <span class="text-text-primary">{{ $order->assignee?->name ?? '—' }}</span>
            </div>
            @if ($order->notes)
                <div>
                    <p class="text-text-secondary">{{ __('orders.notes') }}</p>
                    <p class="mt-1 text-text-primary">{{ $order->notes }}</p>
                </div>
            @endif
            <div class="space-y-2 border-t border-slate-700/50 pt-3">
                <div class="flex justify-between gap-3">
                    <span class="text-text-secondary">{{ __('orders.subtotal') }}</span>
                    <span>{{ number_format((float) $order->subtotal, 2) }} {{ $order->currency }}</span>
                </div>
                <div class="flex justify-between gap-3">
                    <span class="text-text-secondary">{{ __('orders.discount') }}</span>
                    <span>{{ number_format((float) $order->discount_total, 2) }} {{ $order->currency }}</span>
                </div>
                <div class="flex justify-between gap-3">
                    <span class="text-text-secondary">{{ __('orders.shipping') }}</span>
                    <span>{{ number_format((float) $order->shipping_total, 2) }} {{ $order->currency }}</span>
                </div>
                <div class="flex justify-between gap-3">
                    <span class="text-text-secondary">{{ __('orders.tax') }}</span>
                    <span>{{ number_format((float) $order->tax_total, 2) }} {{ $order->currency }}</span>
                </div>
                <div class="flex justify-between gap-3 font-semibold text-text-primary">
                    <span>{{ __('orders.total') }}</span>
                    <span>{{ number_format((float) $order->grand_total, 2) }} {{ $order->currency }}</span>
                </div>
            </div>
        </div>

        <div class="space-y-6 lg:col-span-2">
            <div class="crm-card overflow-x-auto">
                <h3 class="mb-4 text-base font-semibold text-text-primary">{{ __('orders.items') }}</h3>
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-700/50 text-text-secondary">
                            <th class="px-3 py-2 text-start">{{ __('orders.product') }}</th>
                            <th class="px-3 py-2 text-start">{{ __('orders.quantity') }}</th>
                            <th class="px-3 py-2 text-start">{{ __('orders.unit_price') }}</th>
                            <th class="px-3 py-2 text-start">{{ __('orders.line_total') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($order->items as $item)
                            <tr class="border-b border-slate-700/30" wire:key="item-{{ $item->id }}">
                                <td class="px-3 py-2 text-text-primary">{{ $item->product_name }}</td>
                                <td class="px-3 py-2">{{ $item->quantity }}</td>
                                <td class="px-3 py-2">{{ number_format((float) $item->unit_price, 2) }}</td>
                                <td class="px-3 py-2">{{ number_format((float) $item->total, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-3 py-6 text-center text-text-secondary">{{ __('orders.items_required') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="crm-card">
                <h3 class="mb-4 text-base font-semibold text-text-primary">{{ __('orders.history') }}</h3>
                @if ($histories->isEmpty())
                    <p class="text-sm text-text-secondary">{{ __('orders.no_history') }}</p>
                @else
                    <ul class="space-y-3 text-sm">
                        @foreach ($histories as $history)
                            <li class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-700/30 pb-3" wire:key="history-{{ $history->id }}">
                                <span class="text-text-primary">
                                    {{ __('orders.status_'.$history->old_status) }}
                                    →
                                    {{ __('orders.status_'.$history->new_status) }}
                                </span>
                                <span class="text-text-secondary">{{ $history->changedBy?->name }} · {{ $history->created_at?->diffForHumans() }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>
</div>

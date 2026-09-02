<?php

use App\Actions\Orders\CancelOrderAction;
use App\Actions\Orders\ChangeOrderStatusAction;
use App\Actions\Orders\CreateOrderAction;
use App\Enums\OrderStatus;
use App\Livewire\Concerns\WithTableFilters;
use App\Models\Contact;
use App\Models\Order;
use App\Models\Product;
use App\Services\Orders\OrderStatusTransitionService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts.app')] class extends Component
{
    use AuthorizesRequests, WithTableFilters;

    public bool $showForm = false;

    public string $formContactId = '';

    public string $formProductId = '';

    public string $formQuantity = '1';

    public string $formNotes = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Order::class);
    }

    public function openCreateForm(): void
    {
        $this->authorize('create', Order::class);
        $this->formContactId = '';
        $this->formProductId = '';
        $this->formQuantity = '1';
        $this->formNotes = '';
        $this->showForm = true;
    }

    public function save(CreateOrderAction $action): void
    {
        $this->authorize('create', Order::class);

        $validated = $this->validate([
            'formContactId' => ['required', 'integer', Rule::exists('contacts', 'id')->where('tenant_id', tenant_id())],
            'formProductId' => ['required', 'integer', Rule::exists('products', 'id')->where('tenant_id', tenant_id())],
            'formQuantity' => ['required', 'integer', 'min:1'],
            'formNotes' => ['nullable', 'string'],
        ]);

        try {
            $action->execute([
                'contact_id' => (int) $validated['formContactId'],
                'notes' => $validated['formNotes'] ?: null,
                'status' => 'pending',
                'items' => [[
                    'product_id' => (int) $validated['formProductId'],
                    'quantity' => (int) $validated['formQuantity'],
                ]],
            ], auth()->user());
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $messages) {
                $this->addError('formProductId', $messages[0]);
            }

            return;
        }

        $this->showForm = false;
        $this->dispatch('notify', type: 'success', message: __('orders.created'));
    }

    public function changeStatus(int $orderId, string $status, ChangeOrderStatusAction $action): void
    {
        $order = Order::query()->findOrFail($orderId);
        $this->authorize('update', $order);

        try {
            $action->execute($order, OrderStatus::from($status), auth()->user());
        } catch (ValidationException $exception) {
            $this->dispatch('notify', type: 'error', message: $exception->getMessage());

            return;
        }

        $this->dispatch('notify', type: 'success', message: __('orders.status_updated'));
    }

    public function cancelOrder(int $orderId, CancelOrderAction $action): void
    {
        $order = Order::query()->findOrFail($orderId);
        $this->authorize('cancel', $order);

        try {
            $action->execute($order, auth()->user());
        } catch (ValidationException $exception) {
            $this->dispatch('notify', type: 'error', message: $exception->getMessage());

            return;
        }

        $this->dispatch('notify', type: 'success', message: __('orders.cancelled'));
    }

    public function nextStatuses(Order $order): array
    {
        $service = app(OrderStatusTransitionService::class);

        return collect(OrderStatus::cases())
            ->filter(fn (OrderStatus $status) => $service->canTransition($order->status, $status))
            ->values()
            ->all();
    }

    public function with(): array
    {
        $query = Order::query()->with(['contact', 'items']);

        if ($this->search !== '') {
            $term = $this->search;
            $query->where(fn ($q) => $q->where('number', 'like', "%{$term}%")
                ->orWhereHas('contact', fn ($c) => $c->where('name', 'like', "%{$term}%")));
        }

        if ($this->status !== '') {
            $query->where('status', $this->status);
        }

        return [
            'orders' => $query->latest('created_at')->paginate(10),
            'contacts' => Contact::query()->orderBy('name')->get(['id', 'name']),
            'products' => Product::query()->where('status', 'active')->orderBy('name')->get(['id', 'name', 'sale_price', 'stock_quantity']),
            'statuses' => ['draft', 'pending', 'confirmed', 'processing', 'ready', 'out_for_delivery', 'delivered', 'cancelled', 'returned'],
        ];
    }
};
?>

<div>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-semibold text-text-primary">{{ __('orders.title') }}</h2>
            <p class="text-sm text-text-secondary">{{ __('orders.subtitle') }}</p>
        </div>
        @can('create', App\Models\Order::class)
            <button type="button" wire:click="openCreateForm" class="crm-btn-primary !w-auto px-5 py-2.5">{{ __('orders.add') }}</button>
        @endcan
    </div>

    <div class="crm-card mb-6 grid gap-4 md:grid-cols-3">
        <input wire:model.live.debounce.300ms="search" type="search" class="crm-input md:col-span-2" placeholder="{{ __('orders.search_placeholder') }}">
        <select wire:model.live="status" class="crm-input">
            <option value="">{{ __('orders.all_statuses') }}</option>
            @foreach ($statuses as $statusOption)
                <option value="{{ $statusOption }}">{{ __('orders.status_'.$statusOption) }}</option>
            @endforeach
        </select>
    </div>

    <div class="crm-card overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead>
                <tr class="border-b border-slate-700/50 text-text-secondary">
                    <th class="px-4 py-3 text-start">{{ __('orders.number') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('orders.contact') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('orders.status') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('orders.total') }}</th>
                    <th class="px-4 py-3 text-end">{{ __('orders.change_status') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($orders as $order)
                    <tr class="border-b border-slate-700/30" wire:key="order-{{ $order->id }}">
                        <td class="px-4 py-3 font-medium text-text-primary">{{ $order->number }}</td>
                        <td class="px-4 py-3">{{ $order->contact?->name }}</td>
                        <td class="px-4 py-3">{{ __('orders.status_'.$order->status->value) }}</td>
                        <td class="px-4 py-3">{{ number_format((float) $order->grand_total, 2) }} {{ $order->currency }}</td>
                        <td class="px-4 py-3 text-end">
                            @can('update', $order)
                                @php $next = $this->nextStatuses($order); @endphp
                                @if ($next !== [])
                                    <select class="crm-input !w-auto !py-1.5 text-xs" wire:change="changeStatus({{ $order->id }}, $event.target.value)">
                                        <option value="">{{ __('orders.change_status') }}</option>
                                        @foreach ($next as $statusOption)
                                            <option value="{{ $statusOption->value }}">{{ __('orders.status_'.$statusOption->value) }}</option>
                                        @endforeach
                                    </select>
                                @endif
                            @endcan
                            @can('cancel', $order)
                                @if (! $order->status->isTerminal())
                                    <button type="button" wire:click="cancelOrder({{ $order->id }})" class="ms-2 text-xs text-red-400">{{ __('orders.cancel') }}</button>
                                @endif
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-text-secondary">{{ __('orders.no_results') }}</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="mt-4">{{ $orders->links() }}</div>
    </div>

    @if ($showForm)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4">
            <div class="crm-card w-full max-w-lg">
                <h3 class="mb-4 text-lg font-semibold">{{ __('orders.add') }}</h3>
                <form wire:submit="save" class="space-y-4">
                    <div>
                        <label class="mb-1 block text-sm text-text-secondary">{{ __('orders.contact') }}</label>
                        <select wire:model="formContactId" class="crm-input">
                            <option value="">{{ __('orders.select_contact') }}</option>
                            @foreach ($contacts as $contact)
                                <option value="{{ $contact->id }}">{{ $contact->name }}</option>
                            @endforeach
                        </select>
                        @error('formContactId') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-sm text-text-secondary">{{ __('orders.product') }}</label>
                            <select wire:model="formProductId" class="crm-input">
                                <option value="">{{ __('orders.select_product') }}</option>
                                @foreach ($products as $product)
                                    <option value="{{ $product->id }}">{{ $product->name }} ({{ number_format((float) $product->sale_price, 2) }})</option>
                                @endforeach
                            </select>
                            @error('formProductId') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="mb-1 block text-sm text-text-secondary">{{ __('orders.quantity') }}</label>
                            <input wire:model="formQuantity" type="number" min="1" class="crm-input">
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm text-text-secondary">{{ __('orders.notes') }}</label>
                        <textarea wire:model="formNotes" class="crm-input" rows="2"></textarea>
                    </div>
                    <div class="flex justify-end gap-3">
                        <button type="button" wire:click="$set('showForm', false)" class="px-4 py-2 text-text-secondary">{{ __('orders.close') }}</button>
                        <button type="submit" class="crm-btn-primary !w-auto px-5">{{ __('orders.save') }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>

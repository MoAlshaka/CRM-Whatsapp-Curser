<?php

use App\Actions\Orders\CancelOrderAction;
use App\Actions\Orders\ChangeOrderStatusAction;
use App\Actions\Orders\CreateOrderAction;
use App\Actions\Orders\ExportOrdersAction;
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
            'formContactId' => ['required', 'integer', Rule::exists('contacts', 'id')->where('tenant_id', current_tenant_id())],
            'formProductId' => ['required', 'integer', Rule::exists('products', 'id')->where('tenant_id', current_tenant_id())],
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
        abort_unless(auth()->user()?->can('orders.change_status'), 403);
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

    public function export(ExportOrdersAction $action)
    {
        $this->authorize('viewAny', Order::class);

        $filters = [
            'search' => $this->search,
            'status' => $this->status,
        ];

        return $action->execute(auth()->user()->tenant, $filters);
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
            <p class="mt-1 text-sm text-text-secondary">{{ __('orders.flow_hint') }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <button
                type="button"
                wire:click="export"
                wire:loading.attr="disabled"
                class="crm-btn-secondary !w-auto flex items-center gap-2 px-4 py-2.5"
            >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                </svg>
                <span wire:loading.remove wire:target="export">{{ __('orders.export') }}</span>
                <span wire:loading wire:target="export">{{ __('orders.exporting') }}</span>
            </button>

            @can('create', App\Models\Order::class)
                <button type="button" wire:click="openCreateForm" class="crm-btn-primary !w-auto px-5 py-2.5">{{ __('orders.add') }}</button>
            @endcan
        </div>
    </div>

    <div class="crm-card mb-6 grid gap-4 md:grid-cols-3">
        <input wire:model.live.debounce.300ms="search" type="search" class="crm-input md:col-span-2" placeholder="{{ __('orders.search_placeholder') }}">
        <x-ui.select-menu>
<select wire:model.live="status" class="crm-input">
            <option value="">{{ __('orders.all_statuses') }}</option>
            @foreach ($statuses as $statusOption)
                <option value="{{ $statusOption }}">{{ __('orders.status_'.$statusOption) }}</option>
            @endforeach
        </select>
</x-ui.select-menu>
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
                        <td class="px-4 py-3 font-medium">
                            <a href="{{ route('app.orders.show', ['locale' => app()->getLocale(), 'order' => $order]) }}" class="text-primary hover:underline">{{ $order->number }}</a>
                        </td>
                        <td class="px-4 py-3">{{ $order->contact?->name }}</td>
                        <td class="px-4 py-3">{{ __('orders.status_'.$order->status->value) }}</td>
                        <td class="px-4 py-3">{{ number_format((float) $order->grand_total, 2) }} {{ $order->currency }}</td>
                        <td class="px-4 py-3 text-end">
                            <div class="flex items-center justify-end gap-1">
                            <a href="{{ route('app.orders.show', ['locale' => app()->getLocale(), 'order' => $order]) }}" class="inline-flex rounded-md p-1.5 text-text-secondary hover:text-text-primary" title="{{ __('orders.view') }}" aria-label="{{ __('orders.view') }}">
                                <x-ui.action-icon name="view" />
                            </a>
                            @can('orders.change_status')
                                @php $next = $this->nextStatuses($order); @endphp
                                @if ($next !== [])
                                    <x-ui.select-menu>
<select class="crm-input !w-auto !py-1.5 text-xs" wire:change="changeStatus({{ $order->id }}, $event.target.value)">
                                        <option value="">{{ __('orders.change_status') }}</option>
                                        @foreach ($next as $statusOption)
                                            <option value="{{ $statusOption->value }}">{{ __('orders.status_'.$statusOption->value) }}</option>
                                        @endforeach
                                    </select>
</x-ui.select-menu>
                                @endif
                            @endcan
                            @can('cancel', $order)
                                @if (! $order->status->isTerminal())
                                    <button type="button" wire:click="cancelOrder({{ $order->id }})" class="inline-flex rounded-md p-1.5 text-red-400 hover:text-red-300" title="{{ __('orders.cancel') }}" aria-label="{{ __('orders.cancel') }}">
                                        <x-ui.action-icon name="cancel" />
                                    </button>
                                @endif
                            @endcan
                            </div>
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
        <x-ui.modal :title="__('orders.add')">
            <form wire:submit="save" class="space-y-4">
                    <div>
                        <label class="mb-1 block text-sm text-text-secondary">{{ __('orders.contact') }}</label>
                        <x-ui.select-menu>
<select wire:model="formContactId" class="crm-input">
                            <option value="">{{ __('orders.select_contact') }}</option>
                            @foreach ($contacts as $contact)
                                <option value="{{ $contact->id }}">{{ $contact->name }}</option>
                            @endforeach
                        </select>
</x-ui.select-menu>
                        @error('formContactId') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-sm text-text-secondary">{{ __('orders.product') }}</label>
                            <x-ui.select-menu>
<select wire:model="formProductId" class="crm-input">
                                <option value="">{{ __('orders.select_product') }}</option>
                                @foreach ($products as $product)
                                    <option value="{{ $product->id }}">{{ $product->name }} ({{ number_format((float) $product->sale_price, 2) }})</option>
                                @endforeach
                            </select>
</x-ui.select-menu>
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
                        <button type="button" wire:click="$set('showForm', false)" class="crm-btn-secondary">{{ __('orders.close') }}</button>
                        <button type="submit" class="crm-btn-primary !w-auto px-5">{{ __('orders.save') }}</button>
                    </div>
                </form>
        </x-ui.modal>
    @endif
</div>

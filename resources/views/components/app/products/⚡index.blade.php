<?php

use App\Actions\Products\CreateProductAction;
use App\Actions\Products\DeleteProductAction;
use App\Actions\Products\UpdateProductAction;
use App\Livewire\Concerns\WithTableFilters;
use App\Models\Product;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts.app')] class extends Component
{
    use AuthorizesRequests, WithTableFilters;

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $formName = '';

    public string $formSku = '';

    public string $formSalePrice = '0';

    public string $formCostPrice = '0';

    public string $formStock = '0';

    public bool $formStockEnabled = true;

    public string $formStatus = 'active';

    public function mount(): void
    {
        $this->authorize('viewAny', Product::class);
    }

    public function openCreateForm(): void
    {
        $this->authorize('create', Product::class);
        $this->resetForm();
        $this->showForm = true;
    }

    public function openEditForm(int $productId): void
    {
        $product = Product::query()->findOrFail($productId);
        $this->authorize('update', $product);

        $this->editingId = $product->id;
        $this->formName = $product->name;
        $this->formSku = $product->sku ?? '';
        $this->formSalePrice = (string) $product->sale_price;
        $this->formCostPrice = (string) $product->cost_price;
        $this->formStock = (string) $product->stock_quantity;
        $this->formStockEnabled = $product->stock_enabled;
        $this->formStatus = $product->status->value;
        $this->showForm = true;
    }

    public function save(CreateProductAction $createAction, UpdateProductAction $updateAction): void
    {
        $validated = $this->validate([
            'formName' => ['required', 'string', 'max:255'],
            'formSku' => ['nullable', 'string', 'max:64'],
            'formSalePrice' => ['required', 'numeric', 'min:0'],
            'formCostPrice' => ['nullable', 'numeric', 'min:0'],
            'formStock' => ['nullable', 'integer', 'min:0'],
            'formStockEnabled' => ['boolean'],
            'formStatus' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $payload = [
            'name' => $validated['formName'],
            'sku' => $validated['formSku'] ?: null,
            'sale_price' => $validated['formSalePrice'],
            'cost_price' => $validated['formCostPrice'],
            'stock_quantity' => (int) $validated['formStock'],
            'stock_enabled' => $validated['formStockEnabled'],
            'status' => $validated['formStatus'],
        ];

        try {
            if ($this->editingId) {
                $product = Product::query()->findOrFail($this->editingId);
                $this->authorize('update', $product);
                $updateAction->execute($product, $payload, auth()->user());
                $message = __('products.updated');
            } else {
                $this->authorize('create', Product::class);
                $createAction->execute($payload, auth()->user());
                $message = __('products.created');
            }
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                $this->addError('formSku', $messages[0]);
            }

            return;
        }

        $this->showForm = false;
        $this->resetForm();
        $this->dispatch('notify', type: 'success', message: $message);
    }

    public function deleteProduct(int $productId, DeleteProductAction $action): void
    {
        $product = Product::query()->findOrFail($productId);
        $this->authorize('delete', $product);
        $action->execute($product);
        $this->dispatch('notify', type: 'success', message: __('products.deleted'));
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->formName = '';
        $this->formSku = '';
        $this->formSalePrice = '0';
        $this->formCostPrice = '0';
        $this->formStock = '0';
        $this->formStockEnabled = true;
        $this->formStatus = 'active';
        $this->resetValidation();
    }

    public function with(): array
    {
        $query = Product::query();

        if ($this->search !== '') {
            $term = $this->search;
            $query->where(fn ($q) => $q->where('name', 'like', "%{$term}%")->orWhere('sku', 'like', "%{$term}%"));
        }

        if ($this->status !== '') {
            $query->where('status', $this->status);
        }

        return [
            'products' => $query->orderBy($this->sortField, $this->sortDirection)->paginate(10),
        ];
    }
};
?>

<div>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-semibold text-text-primary">{{ __('products.title') }}</h2>
            <p class="text-sm text-text-secondary">{{ __('products.subtitle') }}</p>
        </div>
        @can('create', App\Models\Product::class)
            <button type="button" wire:click="openCreateForm" class="crm-btn-primary !w-auto px-5 py-2.5">{{ __('products.add') }}</button>
        @endcan
    </div>

    <div class="crm-card mb-6 grid gap-4 md:grid-cols-3">
        <input wire:model.live.debounce.300ms="search" type="search" class="crm-input md:col-span-2" placeholder="{{ __('products.search_placeholder') }}">
        <select wire:model.live="status" class="crm-input">
            <option value="">{{ __('products.all_statuses') }}</option>
            <option value="active">{{ __('products.status_active') }}</option>
            <option value="inactive">{{ __('products.status_inactive') }}</option>
        </select>
    </div>

    <div class="crm-card overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead>
                <tr class="border-b border-slate-700/50 text-text-secondary">
                    <th class="px-4 py-3 text-start">{{ __('products.name') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('products.sku') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('products.sale_price') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('products.stock') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('products.status') }}</th>
                    <th class="px-4 py-3 text-end">{{ __('products.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($products as $product)
                    <tr class="border-b border-slate-700/30" wire:key="product-{{ $product->id }}">
                        <td class="px-4 py-3 font-medium text-text-primary">{{ $product->name }}</td>
                        <td class="px-4 py-3 text-text-secondary">{{ $product->sku ?? '—' }}</td>
                        <td class="px-4 py-3">{{ number_format((float) $product->sale_price, 2) }}</td>
                        <td class="px-4 py-3">{{ $product->stock_enabled ? $product->stock_quantity : '—' }}</td>
                        <td class="px-4 py-3">{{ __("products.status_{$product->status->value}") }}</td>
                        <td class="px-4 py-3 text-end">
                            @can('update', $product)
                                <button type="button" wire:click="openEditForm({{ $product->id }})" class="text-primary">{{ __('products.edit') }}</button>
                            @endcan
                            @can('delete', $product)
                                <button type="button" wire:click="deleteProduct({{ $product->id }})" wire:confirm="{{ __('products.confirm_delete') }}" class="ms-2 text-red-400">{{ __('products.delete') }}</button>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-text-secondary">{{ __('products.no_results') }}</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="mt-4">{{ $products->links() }}</div>
    </div>

    @if ($showForm)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4">
            <div class="crm-card w-full max-w-lg">
                <h3 class="mb-4 text-lg font-semibold">{{ $editingId ? __('products.edit') : __('products.add') }}</h3>
                <form wire:submit="save" class="space-y-4">
                    <div>
                        <label class="mb-1 block text-sm text-text-secondary">{{ __('products.name') }}</label>
                        <input wire:model="formName" type="text" class="crm-input">
                        @error('formName') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-sm text-text-secondary">{{ __('products.sku') }}</label>
                            <input wire:model="formSku" type="text" class="crm-input">
                            @error('formSku') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="mb-1 block text-sm text-text-secondary">{{ __('products.status') }}</label>
                            <select wire:model="formStatus" class="crm-input">
                                <option value="active">{{ __('products.status_active') }}</option>
                                <option value="inactive">{{ __('products.status_inactive') }}</option>
                            </select>
                        </div>
                    </div>
                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-sm text-text-secondary">{{ __('products.sale_price') }}</label>
                            <input wire:model="formSalePrice" type="number" step="0.01" min="0" class="crm-input">
                        </div>
                        <div>
                            <label class="mb-1 block text-sm text-text-secondary">{{ __('products.cost_price') }}</label>
                            <input wire:model="formCostPrice" type="number" step="0.01" min="0" class="crm-input">
                        </div>
                    </div>
                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-sm text-text-secondary">{{ __('products.stock') }}</label>
                            <input wire:model="formStock" type="number" min="0" class="crm-input">
                        </div>
                        <div class="flex items-end pb-2">
                            <label class="inline-flex items-center gap-2 text-sm">
                                <input type="checkbox" wire:model="formStockEnabled" class="rounded border-slate-600">
                                {{ __('products.stock_enabled') }}
                            </label>
                        </div>
                    </div>
                    <div class="flex justify-end gap-3">
                        <button type="button" wire:click="$set('showForm', false)" class="px-4 py-2 text-text-secondary">{{ __('products.cancel') }}</button>
                        <button type="submit" class="crm-btn-primary !w-auto px-5">{{ __('products.save') }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>

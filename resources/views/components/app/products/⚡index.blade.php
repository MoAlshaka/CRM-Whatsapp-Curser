<?php

use App\Actions\Products\CreateProductAction;
use App\Actions\Products\DeleteProductAction;
use App\Actions\Products\ExportProductsAction;
use App\Actions\Products\ImportProductsAction;
use App\Actions\Products\UpdateProductAction;
use App\Livewire\Concerns\WithTableFilters;
use App\Models\Product;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Layout('layouts.app')] class extends Component
{
    use AuthorizesRequests, WithFileUploads, WithTableFilters;

    public bool $showForm = false;

    public bool $showImportModal = false;

    public $importFile = null;

    public ?array $importSummary = null;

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

    public function export(ExportProductsAction $action)
    {
        $this->authorize('viewAny', Product::class);

        $filters = [
            'search' => $this->search,
            'status' => $this->status,
        ];

        return $action->execute(auth()->user()->tenant, $filters);
    }

    public function downloadSample(ExportProductsAction $action)
    {
        return $action->downloadSample();
    }

    public function openImportModal(): void
    {
        $this->authorize('create', Product::class);
        $this->importFile = null;
        $this->importSummary = null;
        $this->resetValidation('importFile');
        $this->showImportModal = true;
    }

    public function closeImportModal(): void
    {
        $this->showImportModal = false;
        $this->importFile = null;
        $this->importSummary = null;
    }

    public function importProducts(ImportProductsAction $action): void
    {
        $this->authorize('create', Product::class);

        $this->validate([
            'importFile' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:5120'],
        ]);

        $result = $action->execute(
            auth()->user()->tenant,
            auth()->user(),
            $this->importFile->getRealPath()
        );

        $this->importSummary = $result;
        $this->importFile = null;

        if ($result['imported'] > 0 || $result['updated'] > 0) {
            $count = $result['imported'] + $result['updated'];
            $this->dispatch('notify', type: 'success', message: __('products.imported_count', ['count' => $count]));
        }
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
                <span wire:loading.remove wire:target="export">{{ __('products.export') }}</span>
                <span wire:loading wire:target="export">{{ __('products.exporting') }}</span>
            </button>

            @can('create', App\Models\Product::class)
                <button
                    type="button"
                    wire:click="openImportModal"
                    class="crm-btn-secondary !w-auto flex items-center gap-2 px-4 py-2.5"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                    </svg>
                    <span>{{ __('products.import') }}</span>
                </button>

                <button type="button" wire:click="openCreateForm" class="crm-btn-primary !w-auto px-5 py-2.5">{{ __('products.add') }}</button>
            @endcan
        </div>
    </div>

    <div class="crm-card mb-6 grid gap-4 md:grid-cols-3">
        <input wire:model.live.debounce.300ms="search" type="search" class="crm-input md:col-span-2" placeholder="{{ __('products.search_placeholder') }}">
        <x-ui.select-menu>
<select wire:model.live="status" class="crm-input">
            <option value="">{{ __('products.all_statuses') }}</option>
            <option value="active">{{ __('products.status_active') }}</option>
            <option value="inactive">{{ __('products.status_inactive') }}</option>
        </select>
</x-ui.select-menu>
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
                            <div class="flex justify-end gap-1">
                                @can('update', $product)
                                    <button type="button" wire:click="openEditForm({{ $product->id }})" class="inline-flex rounded-md p-1.5 text-primary hover:text-primary-hover" title="{{ __('products.edit') }}" aria-label="{{ __('products.edit') }}">
                                        <x-ui.action-icon name="edit" />
                                    </button>
                                @endcan
                                @can('delete', $product)
                                    <button type="button" wire:click="deleteProduct({{ $product->id }})" wire:confirm="{{ __('products.confirm_delete') }}" class="inline-flex rounded-md p-1.5 text-red-400 hover:text-red-300" title="{{ __('products.delete') }}" aria-label="{{ __('products.delete') }}">
                                        <x-ui.action-icon name="delete" />
                                    </button>
                                @endcan
                            </div>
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
        <x-ui.modal :title="$editingId ? __('products.edit') : __('products.add')">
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
                            <x-ui.select-menu>
<select wire:model="formStatus" class="crm-input">
                                <option value="active">{{ __('products.status_active') }}</option>
                                <option value="inactive">{{ __('products.status_inactive') }}</option>
                            </select>
</x-ui.select-menu>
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
                        <button type="button" wire:click="$set('showForm', false)" class="crm-btn-secondary">{{ __('products.cancel') }}</button>
                        <button type="submit" class="crm-btn-primary !w-auto px-5">{{ __('products.save') }}</button>
                    </div>
                </form>
        </x-ui.modal>
    @endif

    @if ($showImportModal)
        <x-ui.modal :title="__('products.import_products')" onClose="closeImportModal">
            <div class="space-y-4">
                <div class="rounded-lg border border-slate-700/60 bg-surface-alt/60 p-4">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs text-text-secondary">{{ __('products.file_requirements') }}</span>
                        <button
                            type="button"
                            wire:click="downloadSample"
                            class="text-xs font-semibold text-primary hover:underline whitespace-nowrap"
                        >
                            {{ __('products.download_sample') }}
                        </button>
                    </div>
                </div>

                <div>
                    <label class="mb-1.5 block text-sm text-text-secondary">{{ __('products.select_file') }}</label>
                    <input
                        type="file"
                        wire:model="importFile"
                        accept=".xlsx,.csv"
                        class="crm-input file:mr-4 file:rounded-md file:border-0 file:bg-primary/20 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-primary hover:file:bg-primary/30"
                    />
                    @error('importFile') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                </div>

                @if ($importSummary)
                    <div class="space-y-2 rounded-lg border border-slate-700/80 bg-slate-900/50 p-3.5 text-sm">
                        <div class="flex items-center justify-between text-emerald-400">
                            <span>{{ __('products.imported_count', ['count' => $importSummary['imported'] + $importSummary['updated']]) }}</span>
                        </div>
                        @if ($importSummary['skipped'] > 0)
                            <div class="text-amber-400">
                                <span>{{ __('products.skipped_count', ['count' => $importSummary['skipped']]) }}</span>
                            </div>
                        @endif
                        @if (! empty($importSummary['errors']))
                            <div class="mt-2 text-xs text-red-300">
                                <ul class="list-disc space-y-1 ps-4">
                                    @foreach ($importSummary['errors'] as $err)
                                        <li>{{ $err }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </div>
                @endif

                <div class="flex justify-end gap-3 pt-2">
                    <button type="button" wire:click="closeImportModal" class="crm-btn-secondary">{{ __('products.cancel') }}</button>
                    <button
                        type="button"
                        wire:click="importProducts"
                        wire:loading.attr="disabled"
                        class="crm-btn-primary !w-auto px-5 py-2.5"
                    >
                        <span wire:loading.remove wire:target="importProducts">{{ __('products.import') }}</span>
                        <span wire:loading wire:target="importProducts">{{ __('products.importing') }}</span>
                    </button>
                </div>
            </div>
        </x-ui.modal>
    @endif
</div>

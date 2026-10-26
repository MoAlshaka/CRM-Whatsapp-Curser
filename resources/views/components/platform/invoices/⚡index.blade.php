<?php

use App\Services\Platform\PlatformInvoiceService;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.platform')] class extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function with(PlatformInvoiceService $service): array
    {
        return $service->paginate([
            'search' => $this->search,
            'status' => $this->statusFilter ?: null,
        ]);
    }
};
?>

<div>
    <div class="mb-6">
        <h2 class="text-xl font-semibold text-text-primary">{{ __('billing.invoices_title') }}</h2>
        <p class="text-sm text-text-secondary">{{ __('billing.invoices_subtitle') }}</p>
    </div>

    <div class="mb-4 flex flex-wrap gap-3">
        <input wire:model.live.debounce.300ms="search" type="search" class="crm-input max-w-xs" placeholder="{{ __('billing.search_invoice') }}">
        <x-ui.select-menu>
<select wire:model.live="statusFilter" class="crm-input max-w-[180px]">
            <option value="">{{ __('billing.all_statuses') }}</option>
            <option value="open">{{ __('billing.invoice_status_open') }}</option>
            <option value="paid">{{ __('billing.invoice_status_paid') }}</option>
            <option value="failed">{{ __('billing.invoice_status_failed') }}</option>
            <option value="void">{{ __('billing.invoice_status_void') }}</option>
        </select>
</x-ui.select-menu>
    </div>

    <div class="crm-card overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead>
                <tr class="border-b border-slate-700/50 text-text-secondary">
                    <th class="px-4 py-3 text-start">{{ __('billing.invoice_number') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('billing.tenant') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('billing.plan') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('billing.total') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('billing.status') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('billing.issued_at') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($invoices as $invoice)
                    <tr class="border-b border-slate-700/30" wire:key="inv-{{ $invoice->id }}">
                        <td class="px-4 py-3 font-medium text-text-primary">{{ $invoice->number }}</td>
                        <td class="px-4 py-3">{{ $invoice->tenant?->name }}</td>
                        <td class="px-4 py-3">{{ $invoice->plan?->name }}</td>
                        <td class="px-4 py-3">{{ number_format((float) $invoice->total, 2) }} {{ $invoice->currency }}</td>
                        <td class="px-4 py-3">{{ __('billing.invoice_status_'.$invoice->status) }}</td>
                        <td class="px-4 py-3 text-text-secondary">{{ $invoice->issued_at?->format('Y-m-d') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-6 text-center text-text-secondary">{{ __('billing.no_invoices') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $invoices->links() }}</div>
</div>

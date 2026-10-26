<?php

use App\Actions\Support\ResolveSupportTicketAction;
use App\Models\SupportTicket;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.platform')] class extends Component
{
    use WithPagination;

    public string $status = 'open';

    public function updatingStatus(): void
    {
        $this->resetPage();
    }

    public function resolve(int $ticketId, ResolveSupportTicketAction $action): void
    {
        $ticket = SupportTicket::query()->findOrFail($ticketId);
        $action->execute($ticket, auth('platform')->user());

        $this->dispatch('notify', type: 'success', message: __('support.resolved'));
    }

    public function with(): array
    {
        $query = SupportTicket::query()->with(['tenant', 'user'])->latest();

        if (in_array($this->status, ['open', 'resolved'], true)) {
            $query->where('status', $this->status);
        }

        return [
            'tickets' => $query->paginate(20),
        ];
    }
};
?>

<div class="space-y-4">
    <div class="flex items-center justify-between gap-3">
        <h2 class="text-lg font-semibold text-text-primary">{{ __('support.platform_title') }}</h2>
        <x-ui.select-menu>
<select wire:model.live="status" class="crm-input !w-auto">
            <option value="open">{{ __('support.status_open') }}</option>
            <option value="resolved">{{ __('support.status_resolved') }}</option>
            <option value="all">{{ __('support.status_all') }}</option>
        </select>
</x-ui.select-menu>
    </div>

    <div class="crm-card overflow-x-auto p-0">
        <table class="min-w-full text-sm">
            <thead>
                <tr class="border-b border-slate-700/50 text-text-secondary">
                    <th class="px-4 py-3 text-start">{{ __('support.subject') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('monitoring.tenant') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('support.status') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('support.when') }}</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($tickets as $ticket)
                    <tr class="border-b border-slate-700/30 align-top">
                        <td class="px-4 py-3">
                            <p class="font-medium text-text-primary">{{ $ticket->subject }}</p>
                            <p class="mt-1 max-w-md text-xs text-text-secondary">{{ $ticket->body }}</p>
                        </td>
                        <td class="px-4 py-3">{{ $ticket->tenant?->name ?? '—' }}</td>
                        <td class="px-4 py-3">{{ __('support.status_'.$ticket->status) }}</td>
                        <td class="px-4 py-3 text-text-secondary">{{ $ticket->created_at?->diffForHumans() }}</td>
                        <td class="px-4 py-3 text-end">
                            @if ($ticket->isOpen())
                                <button type="button" wire:click="resolve({{ $ticket->id }})" class="inline-flex rounded-md p-1.5 text-primary hover:text-primary-hover" title="{{ __('support.resolve') }}" aria-label="{{ __('support.resolve') }}">
                                    <x-ui.action-icon name="resolve" />
                                </button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-text-muted">{{ __('support.no_tickets') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $tickets->links() }}</div>
</div>

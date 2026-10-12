<?php

use App\Actions\Support\CreateSupportTicketAction;
use App\Models\SupportTicket;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts.app')] class extends Component
{
    public string $subject = '';

    public string $body = '';

    public function mount(): void
    {
        abort_unless(auth('web')->user()?->can('support.view'), 403);
    }

    public function save(CreateSupportTicketAction $action): void
    {
        abort_unless(auth('web')->user()?->can('support.create'), 403);
        $validated = $this->validate([
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $action->execute(auth('web')->user(), $validated);

        $this->reset(['subject', 'body']);
        $this->dispatch('notify', type: 'success', message: __('support.created'));
    }

    public function with(): array
    {
        return [
            'tickets' => SupportTicket::query()
                ->latest()
                ->limit(20)
                ->get(),
            'supportEmail' => config('platform.support_email'),
        ];
    }
};
?>

<div class="space-y-6">
    <div class="crm-card">
        <h3 class="mb-2 text-lg font-semibold text-text-primary">{{ __('support.help_title') }}</h3>
        <p class="mb-4 text-sm text-text-secondary">{{ __('support.help_body') }}</p>
        <p class="text-sm text-text-secondary">
            {{ __('support.email_label') }}:
            <a href="mailto:{{ $supportEmail }}" class="text-primary hover:text-primary-hover">{{ $supportEmail }}</a>
        </p>
    </div>

    @can('support.create')
    <div class="crm-card">
        <h3 class="mb-4 text-lg font-semibold text-text-primary">{{ __('support.new_ticket') }}</h3>
        <form wire:submit="save" class="space-y-4">
            <div>
                <label class="mb-1 block text-sm text-text-secondary">{{ __('support.subject') }}</label>
                <input wire:model="subject" type="text" class="crm-input">
                @error('subject') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="mb-1 block text-sm text-text-secondary">{{ __('support.body') }}</label>
                <textarea wire:model="body" rows="4" class="crm-input"></textarea>
                @error('body') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
            </div>
            <button type="submit" class="crm-btn-primary !w-auto px-5">{{ __('support.submit') }}</button>
        </form>
    </div>
    @endcan

    <div class="crm-card">
        <h3 class="mb-4 text-lg font-semibold text-text-primary">{{ __('support.my_tickets') }}</h3>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-slate-700/50 text-text-secondary">
                        <th class="px-4 py-2 text-start">{{ __('support.subject') }}</th>
                        <th class="px-4 py-2 text-start">{{ __('support.status') }}</th>
                        <th class="px-4 py-2 text-start">{{ __('support.when') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tickets as $ticket)
                        <tr class="border-b border-slate-700/30">
                            <td class="px-4 py-3 font-medium text-text-primary">{{ $ticket->subject }}</td>
                            <td class="px-4 py-3">{{ __('support.status_'.$ticket->status) }}</td>
                            <td class="px-4 py-3 text-text-secondary">{{ $ticket->created_at?->diffForHumans() }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="px-4 py-6 text-center text-text-muted">{{ __('support.no_tickets') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

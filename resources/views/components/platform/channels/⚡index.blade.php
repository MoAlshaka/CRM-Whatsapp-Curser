<?php

use App\Models\Channel;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.platform')] class extends Component
{
    use WithPagination;

    public string $search = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function with(): array
    {
        $channels = Channel::query()
            ->with('tenant')
            ->when($this->search !== '', function ($query): void {
                $query->where(function ($inner): void {
                    $inner->where('display_phone', 'like', '%'.$this->search.'%')
                        ->orWhere('phone_number_id', 'like', '%'.$this->search.'%')
                        ->orWhereHas('tenant', fn ($t) => $t->where('name', 'like', '%'.$this->search.'%'));
                });
            })
            ->latest()
            ->paginate(20);

        return compact('channels');
    }
};
?>

<div>
    <div class="mb-6">
        <h2 class="text-xl font-semibold text-text-primary">{{ __('platform.whatsapp_channels') }}</h2>
        <p class="text-sm text-text-secondary">{{ __('platform.whatsapp_channels_subtitle') }}</p>
    </div>

    <div class="mb-4">
        <input wire:model.live.debounce.300ms="search" type="search" class="crm-input max-w-xs" placeholder="{{ __('platform.search_channels') }}">
    </div>

    <div class="crm-card overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead>
                <tr class="border-b border-slate-700/50 text-text-secondary">
                    <th class="px-4 py-3 text-start">{{ __('platform.tenant') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('platform.display_phone') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('platform.provider') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('platform.status') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('platform.connected_at') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($channels as $channel)
                    <tr class="border-b border-slate-700/30" wire:key="channel-{{ $channel->id }}">
                        <td class="px-4 py-3 font-medium text-text-primary">{{ $channel->tenant?->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-text-secondary">{{ $channel->display_phone ?? '—' }}</td>
                        <td class="px-4 py-3 text-text-secondary">{{ $channel->provider }}</td>
                        <td class="px-4 py-3">
                            <span class="rounded-full bg-slate-800 px-2 py-0.5 text-xs text-text-secondary">
                                {{ $channel->status?->value ?? $channel->status }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-text-muted">{{ $channel->connected_at?->diffForHumans() ?? '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-text-secondary">{{ __('platform.no_channels') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $channels->links() }}</div>
</div>

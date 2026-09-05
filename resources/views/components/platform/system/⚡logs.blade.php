<?php

use App\Models\ActivityLog;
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
        $logs = ActivityLog::query()
            ->with(['tenant', 'actor'])
            ->when($this->search !== '', function ($query): void {
                $query->where(function ($inner): void {
                    $inner->where('action', 'like', '%'.$this->search.'%')
                        ->orWhere('ip_address', 'like', '%'.$this->search.'%');
                });
            })
            ->latest()
            ->paginate(20);

        return compact('logs');
    }
};
?>

<div>
    <div class="mb-6">
        <h2 class="text-xl font-semibold text-text-primary">{{ __('platform.system_logs') }}</h2>
        <p class="text-sm text-text-secondary">{{ __('platform.system_logs_subtitle') }}</p>
    </div>

    <div class="mb-4">
        <input wire:model.live.debounce.300ms="search" type="search" class="crm-input max-w-xs" placeholder="{{ __('platform.search_logs') }}">
    </div>

    <div class="crm-card overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead>
                <tr class="border-b border-slate-700/50 text-text-secondary">
                    <th class="px-4 py-3 text-start">{{ __('platform.action') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('platform.tenant') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('platform.actor') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('platform.ip') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('platform.when') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($logs as $log)
                    <tr class="border-b border-slate-700/30" wire:key="log-{{ $log->id }}">
                        <td class="px-4 py-3 font-medium text-text-primary">{{ $log->action }}</td>
                        <td class="px-4 py-3 text-text-secondary">{{ $log->tenant?->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-text-secondary">{{ $log->actor?->name ?? $log->actor?->email ?? '—' }}</td>
                        <td class="px-4 py-3 text-text-muted">{{ $log->ip_address ?? '—' }}</td>
                        <td class="px-4 py-3 text-text-muted">{{ $log->created_at?->diffForHumans() }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-text-secondary">{{ __('platform.no_logs') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $logs->links() }}</div>
</div>

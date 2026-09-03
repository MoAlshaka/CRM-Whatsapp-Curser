<?php

use Illuminate\Support\Facades\Auth;
use Livewire\Component;

new class extends Component
{
    public bool $open = false;
    public int $unreadCount = 0;

    public function mount(): void
    {
        $this->unreadCount = Auth::guard('web')->user()?->unreadNotifications()->count() ?? 0;
    }

    public function toggleDropdown(): void
    {
        $this->open = !$this->open;
    }

    public function markAsRead(string $id): void
    {
        $notification = Auth::guard('web')->user()->notifications()->find($id);
        $notification?->markAsRead();
        $this->unreadCount = Auth::guard('web')->user()->unreadNotifications()->count();

        $data = $notification?->data;
        if (!empty($data['action_url'])) {
            $this->redirect($data['action_url'], navigate: true);
        }
    }

    public function markAllAsRead(): void
    {
        Auth::guard('web')->user()->unreadNotifications->markAsRead();
        $this->unreadCount = 0;
    }

    public function getNotificationsProperty()
    {
        return Auth::guard('web')->user()?->notifications()->latest()->limit(20)->get() ?? collect();
    }
};
?>

<div class="relative" x-data="{ open: $wire.entangle('open') }">
    <button @click="open = !open" type="button" class="relative rounded-lg p-2 text-text-secondary hover:bg-slate-800/50 hover:text-text-primary">
        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
        </svg>
        @if ($unreadCount > 0)
            <span class="absolute -end-0.5 -top-0.5 flex h-4 min-w-[1rem] items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-bold text-white">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
        @endif
    </button>

    <div x-show="open" @click.outside="open = false" x-transition
         class="absolute end-0 top-full mt-2 w-80 rounded-xl border border-slate-700/50 bg-surface shadow-xl z-50">
        <div class="flex items-center justify-between border-b border-slate-700/50 px-4 py-3">
            <h3 class="text-sm font-semibold text-text-primary">{{ __('notifications.title') }}</h3>
            @if ($unreadCount > 0)
                <button wire:click="markAllAsRead" class="text-xs text-primary hover:text-primary-hover">{{ __('notifications.mark_all_read') }}</button>
            @endif
        </div>

        <div class="max-h-80 overflow-y-auto divide-y divide-slate-700/30">
            @forelse ($this->notifications as $notification)
                @php $data = $notification->data; @endphp
                <button wire:click="markAsRead('{{ $notification->id }}')"
                        class="flex w-full items-start gap-3 px-4 py-3 text-start hover:bg-slate-800/30 transition {{ is_null($notification->read_at) ? 'bg-primary/5' : '' }}">
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-medium text-text-primary truncate">{{ $data['title'] ?? '' }}</p>
                        <p class="text-xs text-text-secondary mt-0.5 line-clamp-2">{{ $data['body'] ?? '' }}</p>
                        <p class="text-xs text-text-secondary/60 mt-1">{{ $notification->created_at->diffForHumans() }}</p>
                    </div>
                    @if (is_null($notification->read_at))
                        <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-primary"></span>
                    @endif
                </button>
            @empty
                <div class="px-4 py-8 text-center text-sm text-text-secondary">{{ __('notifications.empty') }}</div>
            @endforelse
        </div>
    </div>
</div>

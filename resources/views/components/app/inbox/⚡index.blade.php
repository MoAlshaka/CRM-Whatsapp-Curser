<?php

use App\Actions\Conversations\AssignConversationAction;
use App\Actions\Conversations\CloseConversationAction;
use App\Actions\Conversations\MarkConversationReadAction;
use App\Actions\WhatsApp\SendWhatsAppMessageAction;
use App\Livewire\Concerns\WithTableFilters;
use App\Models\Conversation;
use App\Models\Lead;
use App\Models\User;
use App\Services\WhatsApp\MessagingWindowService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;

new #[Layout('layouts.app')] class extends Component
{
    use AuthorizesRequests, WithTableFilters;

    public ?int $selectedConversationId = null;

    public string $replyBody = '';

    public string $statusFilter = '';

    public string $assigneeFilter = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Conversation::class);

        if ($conversationId = request()->integer('conversation')) {
            $this->selectedConversationId = $conversationId;
        }
    }

    public function selectConversation(int $conversationId): void
    {
        $conversation = Conversation::query()->findOrFail($conversationId);
        $this->authorize('view', $conversation);

        $this->selectedConversationId = $conversationId;
        app(MarkConversationReadAction::class)->execute($conversation);
    }

    public function sendReply(SendWhatsAppMessageAction $action): void
    {
        if (! $this->selectedConversationId) {
            return;
        }

        $conversation = Conversation::query()->findOrFail($this->selectedConversationId);
        $this->authorize('reply', $conversation);

        try {
            $action->execute($conversation, auth()->user(), $this->replyBody);
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                $this->addError('replyBody', $messages[0]);
            }

            return;
        }

        $this->replyBody = '';
        $this->dispatch('notify', type: 'success', message: __('inbox.message_sent'));
    }

    public function assignConversation(int $userId, AssignConversationAction $action): void
    {
        if (! $this->selectedConversationId) {
            return;
        }

        $conversation = Conversation::query()->findOrFail($this->selectedConversationId);
        $this->authorize('assign', $conversation);

        $assignee = $userId > 0 ? User::query()->forCurrentTenant()->findOrFail($userId) : null;
        $action->execute($conversation, $assignee);

        $this->dispatch('notify', type: 'success', message: __('inbox.assigned'));
    }

    public function closeConversation(CloseConversationAction $action): void
    {
        if (! $this->selectedConversationId) {
            return;
        }

        $conversation = Conversation::query()->findOrFail($this->selectedConversationId);
        $this->authorize('close', $conversation);

        $action->execute($conversation);
        $this->dispatch('notify', type: 'success', message: __('inbox.closed'));
    }

    #[On('conversation-updated')]
    public function refreshInbox(): void
    {
        //
    }

    public function with(): array
    {
        $query = Conversation::query()
            ->with(['contact', 'assignee', 'latestMessage'])
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->when($this->assigneeFilter !== '', fn ($q) => $q->where('assigned_to', (int) $this->assigneeFilter));

        if ($this->search !== '') {
            $term = $this->search;
            $query->whereHas('contact', fn ($q) => $q->where('name', 'like', "%{$term}%")
                ->orWhere('phone', 'like', "%{$term}%"));
        }

        $conversations = $query->orderByDesc('last_message_at')->limit(50)->get();

        $selected = $this->selectedConversationId
            ? Conversation::query()
                ->with(['contact.tags', 'contact.leads.stage', 'assignee', 'channel'])
                ->find($this->selectedConversationId)
            : null;

        $messages = $selected
            ? $selected->messages()->with('sender')->orderBy('created_at')->get()
            : collect();

        $canReply = $selected
            && auth()->user()?->can('reply', $selected)
            && app(MessagingWindowService::class)->canSendFreeformReply($selected);

        $windowExpiresAt = $selected
            ? app(MessagingWindowService::class)->windowExpiresAt($selected)
            : null;

        return [
            'conversations' => $conversations,
            'selected' => $selected,
            'messages' => $messages,
            'agents' => User::query()->forCurrentTenant()->orderBy('name')->get(['id', 'name']),
            'canReply' => $canReply,
            'windowExpiresAt' => $windowExpiresAt,
            'contactLeads' => $selected?->contact?->leads ?? collect(),
        ];
    }
};
?>

<div
    x-data
    @if(config('broadcasting.default') === 'reverb' && tenant_id())
        x-init="
            if (window.Echo) {
                window.Echo.private('tenant.{{ tenant_id() }}.inbox')
                    .listen('.ConversationMessageReceived', () => {
                        $wire.dispatch('conversation-updated');
                    });
            }
        "
    @endif
>
    <div class="mb-6">
        <h2 class="text-xl font-semibold text-text-primary">{{ __('inbox.title') }}</h2>
        <p class="text-sm text-text-secondary">{{ __('inbox.subtitle') }}</p>
    </div>

    <div class="crm-card mb-4 grid gap-3 md:grid-cols-4">
        <input wire:model.live.debounce.300ms="search" type="search" class="crm-input md:col-span-2" placeholder="{{ __('inbox.search_placeholder') }}">
        <x-ui.select-menu>
<select wire:model.live="statusFilter" class="crm-input">
            <option value="">{{ __('inbox.all_statuses') }}</option>
            <option value="open">{{ __('inbox.status_open') }}</option>
            <option value="pending">{{ __('inbox.status_pending') }}</option>
            <option value="closed">{{ __('inbox.status_closed') }}</option>
        </select>
</x-ui.select-menu>
        <x-ui.select-menu>
<select wire:model.live="assigneeFilter" class="crm-input">
            <option value="">{{ __('inbox.all_assignees') }}</option>
            @foreach ($agents as $agent)
                <option value="{{ $agent->id }}">{{ $agent->name }}</option>
            @endforeach
        </select>
</x-ui.select-menu>
    </div>

    <div class="grid min-h-[600px] grid-cols-1 gap-4 xl:grid-cols-12">
        <div class="xl:col-span-3 overflow-hidden rounded-xl border border-slate-700/50 bg-card/40">
            <div class="border-b border-slate-700/50 px-4 py-3 text-sm font-medium text-text-secondary">
                {{ __('inbox.conversations') }}
            </div>
            <div class="max-h-[560px] overflow-y-auto divide-y divide-slate-700/30">
                @forelse ($conversations as $conversation)
                    <button
                        type="button"
                        wire:click="selectConversation({{ $conversation->id }})"
                        wire:key="conv-{{ $conversation->id }}"
                        @class([
                            'w-full px-4 py-3 text-start transition hover:bg-slate-800/40',
                            'bg-slate-800/60' => $selected?->id === $conversation->id,
                        ])
                    >
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="truncate font-medium text-text-primary">{{ $conversation->contact?->name }}</div>
                                <div class="mt-1 truncate text-xs text-text-secondary">
                                    {{ $conversation->latestMessage?->body ?? '—' }}
                                </div>
                            </div>
                            @if ($conversation->unread_count > 0)
                                <span class="rounded-full bg-primary px-2 py-0.5 text-xs text-white">{{ $conversation->unread_count }}</span>
                            @endif
                        </div>
                        <div class="mt-2 flex items-center justify-between text-xs text-text-muted">
                            <span>{{ $conversation->assignee?->name ?? __('inbox.unassigned') }}</span>
                            <span>{{ $conversation->last_message_at?->diffForHumans() }}</span>
                        </div>
                    </button>
                @empty
                    <p class="p-6 text-center text-sm text-text-muted">{{ __('inbox.no_conversations') }}</p>
                @endforelse
            </div>
        </div>

        <div class="xl:col-span-6 flex flex-col overflow-hidden rounded-xl border border-slate-700/50 bg-card/40">
            @if ($selected)
                <div class="flex items-center justify-between border-b border-slate-700/50 px-4 py-3">
                    <div>
                        <div class="font-medium text-text-primary">{{ $selected->contact?->name }}</div>
                        <div class="text-xs text-text-secondary">{{ $selected->contact?->phone }}</div>
                    </div>
                    <div class="flex items-center gap-2">
                        @can('assign', $selected)
                            <x-ui.select-menu>
<select
                                class="crm-input !w-auto !py-1.5 text-xs"
                                wire:change="assignConversation($event.target.value)"
                            >
                                <option value="0">{{ __('inbox.unassigned') }}</option>
                                @foreach ($agents as $agent)
                                    <option value="{{ $agent->id }}" @selected($selected->assigned_to === $agent->id)>{{ $agent->name }}</option>
                                @endforeach
                            </select>
</x-ui.select-menu>
                        @endcan
                        @can('close', $selected)
                            <button type="button" wire:click="closeConversation" class="rounded-lg px-3 py-1.5 text-xs text-text-secondary hover:bg-slate-800">
                                {{ __('inbox.close') }}
                            </button>
                        @endcan
                    </div>
                </div>

                <div class="flex-1 space-y-3 overflow-y-auto p-4" wire:poll.10s>
                    @foreach ($messages as $message)
                        <div wire:key="msg-{{ $message->id }}" @class([
                            'flex',
                            $message->direction->value === 'outbound' ? 'justify-end' : 'justify-start',
                        ])>
                            <div @class([
                                'max-w-[80%] rounded-2xl px-4 py-2 text-sm',
                                $message->direction->value === 'outbound'
                                    ? 'bg-primary text-white'
                                    : 'bg-slate-800 text-text-primary',
                            ])>
                                <p>{{ $message->body }}</p>
                                <div class="mt-1 text-[10px] opacity-70">
                                    {{ $message->created_at?->format('H:i') }}
                                    @if ($message->direction->value === 'outbound')
                                        · {{ __('inbox.message_status_'.$message->status->value) }}
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                @can('reply', $selected)
                    <div class="border-t border-slate-700/50 p-4">
                        @if ($canReply)
                            <form wire:submit="sendReply" class="flex gap-2">
                                <input wire:model="replyBody" type="text" class="crm-input flex-1" placeholder="{{ __('inbox.reply_placeholder') }}">
                                <button type="submit" class="crm-btn-primary !w-auto px-5">{{ __('inbox.send') }}</button>
                            </form>
                            @error('replyBody') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                        @else
                            <div class="rounded-lg border border-amber-500/30 bg-amber-500/10 px-4 py-3 text-sm text-amber-200">
                                {{ __('inbox.messaging_window_closed') }}
                                @if ($windowExpiresAt)
                                    <span class="block text-xs opacity-80">{{ __('inbox.window_expired_at', ['time' => $windowExpiresAt->format('Y-m-d H:i')]) }}</span>
                                @endif
                            </div>
                        @endif
                    </div>
                @endcan
            @else
                <div class="flex flex-1 items-center justify-center p-8 text-text-muted">
                    {{ __('inbox.select_conversation') }}
                </div>
            @endif
        </div>

        <div class="xl:col-span-3 overflow-hidden rounded-xl border border-slate-700/50 bg-card/40">
            @if ($selected?->contact)
                <div class="border-b border-slate-700/50 px-4 py-3 text-sm font-medium text-text-secondary">
                    {{ __('inbox.crm_sidebar') }}
                </div>
                <div class="space-y-4 p-4 text-sm">
                    <div>
                        <div class="text-text-secondary">{{ __('inbox.contact') }}</div>
                        <div class="font-medium text-text-primary">{{ $selected->contact->name }}</div>
                        <div class="text-text-muted">{{ $selected->contact->phone }}</div>
                        @if ($selected->contact->email)
                            <div class="text-text-muted">{{ $selected->contact->email }}</div>
                        @endif
                    </div>

                    @if ($selected->contact->tags->isNotEmpty())
                        <div>
                            <div class="mb-2 text-text-secondary">{{ __('inbox.tags') }}</div>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($selected->contact->tags as $tag)
                                    <span class="rounded-full px-2 py-0.5 text-xs" style="background-color: {{ $tag->color }}33; color: {{ $tag->color }}">{{ $tag->name }}</span>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div>
                        <div class="mb-2 text-text-secondary">{{ __('inbox.leads') }}</div>
                        @forelse ($contactLeads as $lead)
                            <div class="rounded-lg border border-slate-700/40 p-2 text-xs">
                                <div class="font-medium text-text-primary">{{ $lead->stage?->name }}</div>
                                <div class="text-text-muted">{{ number_format((float) $lead->value, 2) }}</div>
                            </div>
                        @empty
                            <p class="text-text-muted">{{ __('inbox.no_leads') }}</p>
                        @endforelse
                    </div>
                </div>
            @else
                <div class="flex h-full items-center justify-center p-6 text-sm text-text-muted">
                    {{ __('inbox.crm_empty') }}
                </div>
            @endif
        </div>
    </div>
</div>

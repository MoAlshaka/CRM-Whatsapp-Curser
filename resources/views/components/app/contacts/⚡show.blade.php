<?php

use App\Models\Contact;
use App\Models\LeadStageHistory;
use App\Models\Message;
use App\Models\Note;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Task;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts.app')] class extends Component
{
    use AuthorizesRequests;

    public Contact $contact;

    public int $eventsLimit = 50;

    public bool $hasMore = false;

    public function mount(Contact $contact): void
    {
        $this->authorize('view', $contact);
        $this->contact = $contact->load(['owner', 'tags']);
    }

    public function loadMore(): void
    {
        $this->eventsLimit += 50;
    }

    public function with(): array
    {
        $contact = $this->contact;

        $events = collect();

        // Contact created
        $events->push([
            'type' => 'contact_created',
            'date' => $contact->created_at,
            'title' => __('app.contact_created'),
            'description' => $contact->name,
            'icon' => 'user-plus',
            'color' => 'text-emerald-400',
            'bg' => 'bg-emerald-400/10',
        ]);

        // Messages from conversations
        $messages = Message::query()
            ->whereIn('conversation_id', $contact->conversations()->pluck('id'))
            ->orderByDesc('created_at')
            ->limit($this->eventsLimit)
            ->get();

        foreach ($messages as $message) {
            $isInbound = $message->direction->value === 'inbound';
            $events->push([
                'type' => $isInbound ? 'message_received' : 'message_sent',
                'date' => $message->created_at,
                'title' => $isInbound ? __('app.message_received') : __('app.message_sent'),
                'description' => \Illuminate\Support\Str::limit($message->body ?? '', 100),
                'icon' => $isInbound ? 'chat-bubble-left' : 'chat-bubble-right',
                'color' => $isInbound ? 'text-blue-400' : 'text-sky-400',
                'bg' => $isInbound ? 'bg-blue-400/10' : 'bg-sky-400/10',
            ]);
        }

        // Leads created
        $leads = $contact->leads()->with('stage')->get();
        foreach ($leads as $lead) {
            $events->push([
                'type' => 'lead_created',
                'date' => $lead->created_at,
                'title' => __('app.lead_created'),
                'description' => $lead->stage?->name ?? '',
                'icon' => 'fire',
                'color' => 'text-orange-400',
                'bg' => 'bg-orange-400/10',
            ]);
        }

        // Lead stage changes
        $stageHistories = LeadStageHistory::query()
            ->whereIn('lead_id', $contact->leads()->pluck('id'))
            ->with(['fromStage', 'toStage', 'changedBy'])
            ->get();

        foreach ($stageHistories as $history) {
            $from = $history->fromStage?->name ?? '—';
            $to = $history->toStage?->name ?? '—';
            $events->push([
                'type' => 'stage_changed',
                'date' => $history->created_at,
                'title' => __('app.stage_changed'),
                'description' => "{$from} → {$to}",
                'icon' => 'arrows-right-left',
                'color' => 'text-purple-400',
                'bg' => 'bg-purple-400/10',
            ]);
        }

        // Notes
        $notes = $contact->notes()->with('user')->get();
        foreach ($notes as $note) {
            $events->push([
                'type' => 'note_added',
                'date' => $note->created_at,
                'title' => __('app.note_added'),
                'description' => \Illuminate\Support\Str::limit($note->body, 100),
                'icon' => 'document-text',
                'color' => 'text-yellow-400',
                'bg' => 'bg-yellow-400/10',
            ]);
        }

        // Tasks
        $tasks = $contact->tasks()->get();
        foreach ($tasks as $task) {
            $events->push([
                'type' => 'task_created',
                'date' => $task->created_at,
                'title' => __('app.task_created'),
                'description' => $task->title,
                'icon' => 'clipboard-document-check',
                'color' => 'text-teal-400',
                'bg' => 'bg-teal-400/10',
            ]);
        }

        // Orders
        $orders = $contact->orders()->get();
        foreach ($orders as $order) {
            $events->push([
                'type' => 'order_created',
                'date' => $order->created_at,
                'title' => __('app.order_created'),
                'description' => "#{$order->number} — {$order->grand_total} {$order->currency}",
                'icon' => 'shopping-cart',
                'color' => 'text-indigo-400',
                'bg' => 'bg-indigo-400/10',
            ]);
        }

        // Order status changes
        $orderStatusHistories = OrderStatusHistory::query()
            ->whereIn('order_id', $contact->orders()->pluck('id'))
            ->with(['order', 'changedBy'])
            ->get();

        foreach ($orderStatusHistories as $history) {
            $events->push([
                'type' => 'order_status_changed',
                'date' => $history->created_at,
                'title' => __('app.order_status_changed'),
                'description' => "#{$history->order?->number}: {$history->old_status} → {$history->new_status}",
                'icon' => 'truck',
                'color' => 'text-pink-400',
                'bg' => 'bg-pink-400/10',
            ]);
        }

        // Sort descending and paginate
        $sorted = $events->sortByDesc('date')->values();
        $this->hasMore = $sorted->count() > $this->eventsLimit;
        $timeline = $sorted->take($this->eventsLimit);

        return [
            'timeline' => $timeline,
        ];
    }
};
?>

<div>
    {{-- Header --}}
    <div class="mb-6 flex items-center gap-4">
        <a href="{{ route('contacts') }}" class="text-text-secondary hover:text-text-primary transition" title="{{ __('app.contacts') }}">
            <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" /></svg>
        </a>
        <div>
            <h2 class="text-xl font-semibold text-text-primary">{{ $contact->name }}</h2>
            <p class="text-sm text-text-secondary">{{ __('app.contact_details') }}</p>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Contact Info Card --}}
        <div class="lg:col-span-1">
            <div class="crm-card space-y-4 p-5">
                <h3 class="text-base font-semibold text-text-primary">{{ __('app.contact_details') }}</h3>

                <div class="space-y-3 text-sm">
                    {{-- Name --}}
                    <div class="flex items-center gap-3">
                        <svg class="h-4 w-4 text-text-secondary shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0" /></svg>
                        <span class="text-text-primary">{{ $contact->name }}</span>
                    </div>

                    {{-- Phone --}}
                    <div class="flex items-center gap-3">
                        <svg class="h-4 w-4 text-text-secondary shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z" /></svg>
                        <span class="text-text-primary" dir="ltr">{{ $contact->phone }}</span>
                    </div>

                    {{-- Email --}}
                    @if ($contact->email)
                        <div class="flex items-center gap-3">
                            <svg class="h-4 w-4 text-text-secondary shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" /></svg>
                            <span class="text-text-primary">{{ $contact->email }}</span>
                        </div>
                    @endif

                    {{-- Company --}}
                    @if ($contact->company_name)
                        <div class="flex items-center gap-3">
                            <svg class="h-4 w-4 text-text-secondary shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" /></svg>
                            <span class="text-text-primary">{{ $contact->company_name }}</span>
                        </div>
                    @endif

                    {{-- Source --}}
                    @if ($contact->source)
                        <div class="flex items-center gap-3">
                            <svg class="h-4 w-4 text-text-secondary shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9.004 9.004 0 0 0 8.716-6.747M12 21a9.004 9.004 0 0 1-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 0 1 7.843 4.582M12 3a8.997 8.997 0 0 0-7.843 4.582" /></svg>
                            <span class="text-text-primary">{{ $contact->source }}</span>
                        </div>
                    @endif

                    {{-- Owner --}}
                    <div class="flex items-center gap-3">
                        <svg class="h-4 w-4 text-text-secondary shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M17.982 18.725A7.488 7.488 0 0 0 12 15.75a7.488 7.488 0 0 0-5.982 2.975m11.963 0a9 9 0 1 0-11.963 0m11.963 0A8.966 8.966 0 0 1 12 21a8.966 8.966 0 0 1-5.982-2.275M15 9.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /></svg>
                        <span class="text-text-primary">{{ $contact->owner?->name ?? '—' }}</span>
                    </div>

                    {{-- Status --}}
                    <div class="flex items-center gap-3">
                        <svg class="h-4 w-4 text-text-secondary shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
                        <span class="rounded-full bg-primary/10 px-2 py-0.5 text-xs text-primary">{{ __("contacts.status_{$contact->status}") }}</span>
                    </div>
                </div>

                {{-- Tags --}}
                @if ($contact->tags->isNotEmpty())
                    <div class="border-t border-slate-700/50 pt-3">
                        <div class="flex flex-wrap gap-1.5">
                            @foreach ($contact->tags as $tag)
                                <span class="rounded-full px-2 py-0.5 text-xs" style="background-color: {{ $tag->color }}22; color: {{ $tag->color }}">{{ $tag->name }}</span>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>

        {{-- Timeline --}}
        <div class="lg:col-span-2">
            <div class="crm-card p-5">
                <h3 class="mb-5 text-base font-semibold text-text-primary">{{ __('app.timeline') }}</h3>

                @if ($timeline->isEmpty())
                    <p class="text-sm text-text-secondary py-8 text-center">{{ __('app.timeline') }} — {{ __('contacts.no_results') }}</p>
                @else
                    <div class="relative">
                        {{-- Vertical line --}}
                        <div class="absolute start-4 top-0 bottom-0 w-px bg-slate-700/50"></div>

                        <div class="space-y-6">
                            @foreach ($timeline as $event)
                                <div class="relative flex gap-4 ps-10" wire:key="event-{{ $loop->index }}">
                                    {{-- Dot --}}
                                    <div class="absolute start-2 top-1 flex h-5 w-5 items-center justify-center rounded-full {{ $event['bg'] }} ring-4 ring-surface">
                                        <div class="h-2 w-2 rounded-full {{ str_replace('text-', 'bg-', $event['color']) }}"></div>
                                    </div>

                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="text-sm font-medium {{ $event['color'] }}">{{ $event['title'] }}</span>
                                            <span class="text-xs text-text-secondary">{{ $event['date']->diffForHumans() }}</span>
                                        </div>
                                        @if ($event['description'])
                                            <p class="mt-1 text-sm text-text-secondary" @if(in_array($event['type'], ['message_received', 'message_sent'])) dir="auto" @endif>{{ $event['description'] }}</p>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    @if ($hasMore)
                        <div class="mt-6 text-center">
                            <button type="button" wire:click="loadMore" class="text-sm text-primary hover:text-primary-hover transition">
                                {{ __('app.load_more') }}
                            </button>
                        </div>
                    @endif
                @endif
            </div>
        </div>
    </div>
</div>

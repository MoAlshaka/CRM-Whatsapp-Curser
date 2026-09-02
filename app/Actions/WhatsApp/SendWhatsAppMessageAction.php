<?php

namespace App\Actions\WhatsApp;

use App\Enums\MessageStatus;
use App\Jobs\SendWhatsAppMessageJob;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Services\WhatsApp\MessagingWindowService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SendWhatsAppMessageAction
{
    public function __construct(
        private readonly MessagingWindowService $messagingWindow,
    ) {}

    public function execute(Conversation $conversation, User $actor, string $body): Message
    {
        $body = trim($body);

        if ($body === '') {
            throw ValidationException::withMessages([
                'body' => [__('inbox.empty_message')],
            ]);
        }

        if (! $this->messagingWindow->canSendFreeformReply($conversation)) {
            throw ValidationException::withMessages([
                'body' => [__('inbox.messaging_window_closed')],
            ]);
        }

        return DB::transaction(function () use ($conversation, $actor, $body) {
            $message = Message::query()->create([
                'tenant_id' => $conversation->tenant_id,
                'conversation_id' => $conversation->id,
                'direction' => \App\Enums\MessageDirection::Outbound,
                'type' => \App\Enums\MessageType::Text,
                'body' => $body,
                'status' => MessageStatus::Pending,
                'sender_id' => $actor->id,
            ]);

            SendWhatsAppMessageJob::dispatch($message->id);

            $conversation->forceFill([
                'last_message_at' => now(),
            ])->save();

            return $message->load(['sender', 'conversation.contact']);
        });
    }
}

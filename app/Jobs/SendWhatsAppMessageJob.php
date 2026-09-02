<?php

namespace App\Jobs;

use App\Contracts\WhatsApp\WhatsAppProviderContract;
use App\Enums\MessageStatus;
use App\Events\ConversationMessageReceived;
use App\Models\Message;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendWhatsAppMessageJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [30, 120, 300];

    public function __construct(
        public int $messageId,
    ) {}

    public function handle(WhatsAppProviderContract $provider): void
    {
        $message = Message::query()->withoutGlobalScope('tenant')->find($this->messageId);

        if (! $message || $message->status !== MessageStatus::Pending) {
            return;
        }

        $conversation = $message->conversation()->withoutGlobalScope('tenant')->with(['contact', 'channel.credentials'])->first();

        if (! $conversation) {
            $message->forceFill([
                'status' => MessageStatus::Failed,
                'failed_at' => now(),
                'error_code' => 'conversation_missing',
            ])->save();

            return;
        }

        set_tenant($conversation->tenant);

        $channel = $conversation->channel;
        $token = $channel?->credentials?->getAccessToken();
        $phoneNumberId = $channel?->phone_number_id;
        $toPhone = $conversation->contact?->normalized_phone;

        if (! $token || ! $phoneNumberId || ! $toPhone) {
            $message->forceFill([
                'status' => MessageStatus::Failed,
                'failed_at' => now(),
                'error_code' => 'channel_not_configured',
            ])->save();

            return;
        }

        $result = $provider->sendTextMessage(
            $phoneNumberId,
            $token,
            $toPhone,
            (string) $message->body,
        );

        if ($result['status'] === 'failed') {
            $message->forceFill([
                'status' => MessageStatus::Failed,
                'failed_at' => now(),
                'error_code' => 'provider_failed',
            ])->save();

            return;
        }

        $message->forceFill([
            'provider_message_id' => $result['provider_message_id'],
            'status' => MessageStatus::Sent,
            'sent_at' => now(),
        ])->save();

        ConversationMessageReceived::dispatch($message->load(['conversation.contact', 'sender']));
    }
}

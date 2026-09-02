<?php

namespace App\Actions\WhatsApp;

use App\Enums\ConversationStatus;
use App\Enums\MessageDirection;
use App\Enums\MessageStatus;
use App\Enums\MessageType;
use App\Events\ConversationMessageReceived;
use App\Models\Channel;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Message;
use App\Services\PhoneNormalizationService;
use Illuminate\Support\Facades\DB;

final class ProcessIncomingWhatsAppMessageAction
{
    public function __construct(
        private readonly PhoneNormalizationService $phoneNormalizer,
    ) {}

    /**
     * @param  array<string, mixed>  $messagePayload
     */
    public function execute(Channel $channel, array $messagePayload, ?string $contactName = null): Message
    {
        return DB::transaction(function () use ($channel, $messagePayload, $contactName) {
            $providerMessageId = (string) ($messagePayload['id'] ?? '');
            $fromPhone = (string) ($messagePayload['from'] ?? '');
            $normalizedPhone = $this->phoneNormalizer->normalize('+'.$fromPhone, 'EG');

            if ($normalizedPhone === '') {
                $normalizedPhone = '+'.$fromPhone;
            }

            if ($providerMessageId !== '' && Message::query()
                ->where('tenant_id', $channel->tenant_id)
                ->where('provider_message_id', $providerMessageId)
                ->exists()) {
                return Message::query()
                    ->where('tenant_id', $channel->tenant_id)
                    ->where('provider_message_id', $providerMessageId)
                    ->firstOrFail();
            }

            $contact = $this->findOrCreateContact($channel, $normalizedPhone, $fromPhone, $contactName);
            $conversation = $this->findOrCreateConversation($channel, $contact);

            $body = $this->extractBody($messagePayload);
            $type = $this->extractType($messagePayload);
            $sentAt = isset($messagePayload['timestamp'])
                ? now()->createFromTimestamp((int) $messagePayload['timestamp'])
                : now();

            $message = Message::query()->create([
                'tenant_id' => $channel->tenant_id,
                'conversation_id' => $conversation->id,
                'provider_message_id' => $providerMessageId ?: null,
                'direction' => MessageDirection::Inbound,
                'type' => $type,
                'body' => $body,
                'status' => MessageStatus::Delivered,
                'sent_at' => $sentAt,
                'delivered_at' => $sentAt,
            ]);

            $conversation->forceFill([
                'last_message_at' => $sentAt,
                'last_inbound_at' => $sentAt,
                'unread_count' => $conversation->unread_count + 1,
                'status' => $conversation->status === ConversationStatus::Closed
                    ? ConversationStatus::Open
                    : $conversation->status,
            ])->save();

            $contact->forceFill(['last_contact_at' => $sentAt])->save();

            ConversationMessageReceived::dispatch($message->load(['conversation.contact', 'sender']));

            return $message;
        });
    }

    private function findOrCreateContact(
        Channel $channel,
        string $normalizedPhone,
        string $rawPhone,
        ?string $contactName,
    ): Contact {
        $contact = Contact::query()
            ->where('tenant_id', $channel->tenant_id)
            ->where('normalized_phone', $normalizedPhone)
            ->first();

        if ($contact) {
            return $contact;
        }

        return Contact::query()->create([
            'tenant_id' => $channel->tenant_id,
            'name' => $contactName ?: $normalizedPhone,
            'phone' => $rawPhone,
            'normalized_phone' => $normalizedPhone,
            'source' => 'whatsapp',
            'status' => 'active',
        ]);
    }

    private function findOrCreateConversation(Channel $channel, Contact $contact): Conversation
    {
        return Conversation::query()->firstOrCreate(
            [
                'channel_id' => $channel->id,
                'contact_id' => $contact->id,
            ],
            [
                'tenant_id' => $channel->tenant_id,
                'status' => ConversationStatus::Open,
                'unread_count' => 0,
            ]
        );
    }

    /**
     * @param  array<string, mixed>  $messagePayload
     */
    private function extractBody(array $messagePayload): string
    {
        $type = (string) ($messagePayload['type'] ?? 'text');

        return match ($type) {
            'text' => (string) ($messagePayload['text']['body'] ?? ''),
            'image' => (string) ($messagePayload['image']['caption'] ?? '[image]'),
            'video' => (string) ($messagePayload['video']['caption'] ?? '[video]'),
            'audio' => '[audio]',
            'document' => (string) ($messagePayload['document']['filename'] ?? '[document]'),
            'location' => '[location]',
            default => '['.$type.']',
        };
    }

    /**
     * @param  array<string, mixed>  $messagePayload
     */
    private function extractType(array $messagePayload): MessageType
    {
        $type = (string) ($messagePayload['type'] ?? 'text');

        return MessageType::tryFrom($type) ?? MessageType::Text;
    }
}

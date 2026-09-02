<?php

namespace App\Actions\WhatsApp;

use App\Enums\MessageStatus;
use App\Enums\WebhookEventStatus;
use App\Models\Channel;
use App\Models\Message;
use App\Models\WebhookEvent;
use Illuminate\Support\Facades\DB;

final class ProcessMessageStatusUpdateAction
{
    /**
     * @param  array<string, mixed>  $statusPayload
     */
    public function execute(Channel $channel, array $statusPayload): ?Message
    {
        $providerMessageId = (string) ($statusPayload['id'] ?? '');
        $status = (string) ($statusPayload['status'] ?? '');

        if ($providerMessageId === '' || $status === '') {
            return null;
        }

        $message = Message::query()
            ->where('tenant_id', $channel->tenant_id)
            ->where('provider_message_id', $providerMessageId)
            ->first();

        if (! $message) {
            return null;
        }

        $timestamp = isset($statusPayload['timestamp'])
            ? now()->createFromTimestamp((int) $statusPayload['timestamp'])
            : now();

        $updates = match ($status) {
            'sent' => ['status' => MessageStatus::Sent, 'sent_at' => $timestamp],
            'delivered' => ['status' => MessageStatus::Delivered, 'delivered_at' => $timestamp],
            'read' => ['status' => MessageStatus::Read, 'read_at' => $timestamp],
            'failed' => ['status' => MessageStatus::Failed, 'failed_at' => $timestamp],
            default => [],
        };

        if ($updates === []) {
            return $message;
        }

        $message->forceFill($updates)->save();

        return $message;
    }
}

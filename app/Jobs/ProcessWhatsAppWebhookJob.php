<?php

namespace App\Jobs;

use App\Actions\WhatsApp\ProcessIncomingWhatsAppMessageAction;
use App\Actions\WhatsApp\ProcessMessageStatusUpdateAction;
use App\Enums\WebhookEventStatus;
use App\Models\Channel;
use App\Models\WebhookEvent;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class ProcessWhatsAppWebhookJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $webhookEventId,
    ) {}

    public function handle(
        ProcessIncomingWhatsAppMessageAction $incomingAction,
        ProcessMessageStatusUpdateAction $statusAction,
    ): void {
        $event = WebhookEvent::query()->withoutGlobalScope('tenant')->find($this->webhookEventId);

        if (! $event) {
            return;
        }

        $channel = Channel::query()->withoutGlobalScope('tenant')->find($event->channel_id);

        if (! $channel) {
            $event->forceFill([
                'status' => WebhookEventStatus::Failed,
                'error_message' => 'Channel not found',
                'processed_at' => now(),
            ])->save();

            return;
        }

        set_tenant($channel->tenant);

        try {
            $payload = $event->payload;

            foreach ($payload['entry'] ?? [] as $entry) {
                foreach ($entry['changes'] ?? [] as $change) {
                    $value = $change['value'] ?? [];
                    $contactName = $value['contacts'][0]['profile']['name'] ?? null;

                    foreach ($value['messages'] ?? [] as $message) {
                        $incomingAction->execute($channel, $message, is_string($contactName) ? $contactName : null);
                    }

                    foreach ($value['statuses'] ?? [] as $status) {
                        $statusAction->execute($channel, $status);
                    }
                }
            }

            $event->forceFill([
                'status' => WebhookEventStatus::Processed,
                'processed_at' => now(),
            ])->save();
        } catch (\Throwable $exception) {
            Log::error('WhatsApp webhook processing failed', [
                'webhook_event_id' => $event->id,
                'message' => $exception->getMessage(),
            ]);

            $event->forceFill([
                'status' => WebhookEventStatus::Failed,
                'error_message' => $exception->getMessage(),
                'processed_at' => now(),
            ])->save();

            throw $exception;
        }
    }
}

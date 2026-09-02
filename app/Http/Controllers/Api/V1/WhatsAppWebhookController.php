<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\WebhookEventStatus;
use App\Jobs\ProcessWhatsAppWebhookJob;
use App\Models\Channel;
use App\Models\WebhookEvent;
use App\Services\WhatsApp\WhatsAppSignatureValidator;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class WhatsAppWebhookController
{
    public function verify(Request $request, int $channel): Response
    {
        $channelModel = Channel::query()->withoutGlobalScope('tenant')->findOrFail($channel);

        $mode = (string) $request->query('hub_mode', $request->query('hub.mode'));
        $token = (string) $request->query('hub_verify_token', $request->query('hub.verify_token'));
        $challenge = (string) $request->query('hub_challenge', $request->query('hub.challenge'));

        if ($mode === 'subscribe' && hash_equals($channelModel->verify_token, $token)) {
            return response($challenge, 200)->header('Content-Type', 'text/plain');
        }

        abort(403);
    }

    public function handle(Request $request, int $channel, WhatsAppSignatureValidator $signatureValidator): Response
    {
        $channelModel = Channel::query()->withoutGlobalScope('tenant')->findOrFail($channel);
        $payload = $request->getContent();

        if (! $signatureValidator->isValid($request->header('X-Hub-Signature-256'), $payload)) {
            Log::warning('Invalid WhatsApp webhook signature', ['channel_id' => $channel]);

            abort(403);
        }

        /** @var array<string, mixed> $decoded */
        $decoded = json_decode($payload, true) ?? [];

        $providerEventId = $this->extractProviderEventId($decoded);

        if ($providerEventId !== null) {
            $exists = WebhookEvent::query()
                ->withoutGlobalScope('tenant')
                ->where('channel_id', $channelModel->id)
                ->where('provider_event_id', $providerEventId)
                ->exists();

            if ($exists) {
                return response('OK', 200);
            }
        }

        $event = WebhookEvent::query()->create([
            'channel_id' => $channelModel->id,
            'tenant_id' => $channelModel->tenant_id,
            'provider_event_id' => $providerEventId,
            'event_type' => $this->extractEventType($decoded),
            'payload' => $decoded,
            'status' => WebhookEventStatus::Received,
        ]);

        ProcessWhatsAppWebhookJob::dispatch($event->id);

        return response('OK', 200);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function extractProviderEventId(array $payload): ?string
    {
        foreach ($payload['entry'] ?? [] as $entry) {
            foreach ($entry['changes'] ?? [] as $change) {
                $value = $change['value'] ?? [];

                if (isset($value['messages'][0]['id'])) {
                    return (string) $value['messages'][0]['id'];
                }

                if (isset($value['statuses'][0]['id'])) {
                    return (string) $value['statuses'][0]['id'].'-'.($value['statuses'][0]['status'] ?? 'status');
                }
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function extractEventType(array $payload): string
    {
        foreach ($payload['entry'] ?? [] as $entry) {
            foreach ($entry['changes'] ?? [] as $change) {
                if (isset($change['value']['messages'])) {
                    return 'messages';
                }

                if (isset($change['value']['statuses'])) {
                    return 'statuses';
                }

                return (string) ($change['field'] ?? 'unknown');
            }
        }

        return 'unknown';
    }
}

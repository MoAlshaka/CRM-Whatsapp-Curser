<?php

namespace App\Services\WhatsApp;

use App\Contracts\WhatsApp\WhatsAppProviderContract;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

final class MetaCloudWhatsAppProvider implements WhatsAppProviderContract
{
    public function sendTextMessage(
        string $phoneNumberId,
        string $accessToken,
        string $toNormalizedPhone,
        string $body,
    ): array {
        $to = ltrim($toNormalizedPhone, '+');
        $version = config('whatsapp.meta.graph_version', 'v21.0');
        $url = "https://graph.facebook.com/{$version}/{$phoneNumberId}/messages";

        try {
            $response = Http::withToken($accessToken)
                ->timeout(15)
                ->post($url, [
                    'messaging_product' => 'whatsapp',
                    'to' => $to,
                    'type' => 'text',
                    'text' => ['body' => $body],
                ])
                ->throw();

            $messageId = $response->json('messages.0.id');

            return [
                'provider_message_id' => is_string($messageId) ? $messageId : null,
                'status' => 'sent',
            ];
        } catch (RequestException $exception) {
            Log::warning('WhatsApp send failed', [
                'phone_number_id' => $phoneNumberId,
                'status' => $exception->response?->status(),
                'body' => $exception->response?->json(),
            ]);

            return [
                'provider_message_id' => null,
                'status' => 'failed',
            ];
        }
    }
}

<?php

namespace App\Contracts\WhatsApp;

interface WhatsAppProviderContract
{
    /**
     * @return array{provider_message_id: string|null, status: string}
     */
    public function sendTextMessage(
        string $phoneNumberId,
        string $accessToken,
        string $toNormalizedPhone,
        string $body,
    ): array;
}

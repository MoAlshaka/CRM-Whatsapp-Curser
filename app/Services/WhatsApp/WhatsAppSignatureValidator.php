<?php

namespace App\Services\WhatsApp;

final class WhatsAppSignatureValidator
{
    public function isValid(?string $signatureHeader, string $payload): bool
    {
        $secret = config('whatsapp.meta.app_secret');

        if (! is_string($secret) || $secret === '') {
            return app()->environment('testing');
        }

        if (! is_string($signatureHeader) || ! str_starts_with($signatureHeader, 'sha256=')) {
            return false;
        }

        $expected = 'sha256='.hash_hmac('sha256', $payload, $secret);
        $provided = $signatureHeader;

        return hash_equals($expected, $provided);
    }
}

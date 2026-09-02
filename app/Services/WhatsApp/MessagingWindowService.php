<?php

namespace App\Services\WhatsApp;

use App\Models\Conversation;

final class MessagingWindowService
{
    public function canSendFreeformReply(Conversation $conversation): bool
    {
        if ($conversation->last_inbound_at === null) {
            return false;
        }

        return $conversation->last_inbound_at->greaterThan(now()->subHours(24));
    }

    public function windowExpiresAt(Conversation $conversation): ?\Illuminate\Support\Carbon
    {
        if ($conversation->last_inbound_at === null) {
            return null;
        }

        return $conversation->last_inbound_at->copy()->addHours(24);
    }
}

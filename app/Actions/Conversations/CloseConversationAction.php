<?php

namespace App\Actions\Conversations;

use App\Enums\ConversationStatus;
use App\Models\Conversation;
use Illuminate\Support\Facades\DB;

final class CloseConversationAction
{
    public function execute(Conversation $conversation): Conversation
    {
        return DB::transaction(function () use ($conversation) {
            $conversation->forceFill([
                'status' => ConversationStatus::Closed,
            ])->save();

            return $conversation->load(['assignee', 'contact', 'channel']);
        });
    }
}

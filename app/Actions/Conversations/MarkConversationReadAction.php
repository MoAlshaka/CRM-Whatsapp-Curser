<?php

namespace App\Actions\Conversations;

use App\Models\Conversation;
use Illuminate\Support\Facades\DB;

final class MarkConversationReadAction
{
    public function execute(Conversation $conversation): Conversation
    {
        return DB::transaction(function () use ($conversation) {
            $conversation->forceFill([
                'unread_count' => 0,
            ])->save();

            return $conversation;
        });
    }
}

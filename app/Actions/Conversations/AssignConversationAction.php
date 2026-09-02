<?php

namespace App\Actions\Conversations;

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class AssignConversationAction
{
    public function execute(Conversation $conversation, ?User $assignee): Conversation
    {
        return DB::transaction(function () use ($conversation, $assignee) {
            $conversation->forceFill([
                'assigned_to' => $assignee?->id,
            ])->save();

            return $conversation->load(['assignee', 'contact', 'channel']);
        });
    }
}

<?php

namespace App\Policies;

use App\Models\Conversation;
use App\Models\User;

class ConversationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('conversations.view');
    }

    public function view(User $user, Conversation $conversation): bool
    {
        return $user->can('conversations.view') && $conversation->tenant_id === $user->tenant_id;
    }

    public function reply(User $user, Conversation $conversation): bool
    {
        return $user->can('conversations.reply') && $conversation->tenant_id === $user->tenant_id;
    }

    public function assign(User $user, Conversation $conversation): bool
    {
        return $user->can('conversations.assign') && $conversation->tenant_id === $user->tenant_id;
    }

    public function close(User $user, Conversation $conversation): bool
    {
        return $user->can('conversations.close') && $conversation->tenant_id === $user->tenant_id;
    }
}

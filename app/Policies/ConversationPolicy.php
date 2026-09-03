<?php

namespace App\Policies;

use App\Models\Conversation;
use App\Models\User;
use App\Policies\Concerns\AuthorizesTenantPermissions;

class ConversationPolicy
{
    use AuthorizesTenantPermissions;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'conversations.view');
    }

    public function view(User $user, Conversation $conversation): bool
    {
        return $this->allows($user, 'conversations.view', $conversation->tenant_id);
    }

    public function reply(User $user, Conversation $conversation): bool
    {
        return $this->allows($user, 'conversations.reply', $conversation->tenant_id);
    }

    public function assign(User $user, Conversation $conversation): bool
    {
        return $this->allows($user, 'conversations.assign', $conversation->tenant_id);
    }

    public function close(User $user, Conversation $conversation): bool
    {
        return $this->allows($user, 'conversations.close', $conversation->tenant_id);
    }
}

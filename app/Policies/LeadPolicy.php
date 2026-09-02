<?php

namespace App\Policies;

use App\Models\Lead;
use App\Models\User;

class LeadPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('leads.view');
    }

    public function view(User $user, Lead $lead): bool
    {
        return $user->can('leads.view') && $lead->tenant_id === $user->tenant_id;
    }

    public function create(User $user): bool
    {
        return $user->can('leads.create');
    }

    public function update(User $user, Lead $lead): bool
    {
        return $user->can('leads.update') && $lead->tenant_id === $user->tenant_id;
    }

    public function delete(User $user, Lead $lead): bool
    {
        return $user->can('leads.delete') && $lead->tenant_id === $user->tenant_id;
    }

    public function assign(User $user, Lead $lead): bool
    {
        return $user->can('leads.assign') && $lead->tenant_id === $user->tenant_id;
    }
}

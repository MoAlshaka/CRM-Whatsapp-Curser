<?php

namespace App\Policies;

use App\Models\Lead;
use App\Models\User;
use App\Policies\Concerns\AuthorizesTenantPermissions;

class LeadPolicy
{
    use AuthorizesTenantPermissions;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'leads.view');
    }

    public function view(User $user, Lead $lead): bool
    {
        return $this->allows($user, 'leads.view', $lead->tenant_id);
    }

    public function create(User $user): bool
    {
        return $this->allows($user, 'leads.create');
    }

    public function update(User $user, Lead $lead): bool
    {
        return $this->allows($user, 'leads.update', $lead->tenant_id);
    }

    public function delete(User $user, Lead $lead): bool
    {
        return $this->allows($user, 'leads.delete', $lead->tenant_id);
    }

    public function assign(User $user, Lead $lead): bool
    {
        return $this->allows($user, 'leads.assign', $lead->tenant_id);
    }
}

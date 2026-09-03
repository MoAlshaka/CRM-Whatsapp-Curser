<?php

namespace App\Policies;

use App\Models\Contact;
use App\Models\User;
use App\Policies\Concerns\AuthorizesTenantPermissions;

class ContactPolicy
{
    use AuthorizesTenantPermissions;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'contacts.view');
    }

    public function view(User $user, Contact $contact): bool
    {
        return $this->allows($user, 'contacts.view', $contact->tenant_id);
    }

    public function create(User $user): bool
    {
        return $this->allows($user, 'contacts.create');
    }

    public function update(User $user, Contact $contact): bool
    {
        return $this->allows($user, 'contacts.update', $contact->tenant_id);
    }

    public function delete(User $user, Contact $contact): bool
    {
        return $this->allows($user, 'contacts.delete', $contact->tenant_id);
    }
}

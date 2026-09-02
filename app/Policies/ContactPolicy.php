<?php

namespace App\Policies;

use App\Models\Contact;
use App\Models\User;

class ContactPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('contacts.view');
    }

    public function view(User $user, Contact $contact): bool
    {
        return $user->can('contacts.view') && $contact->tenant_id === $user->tenant_id;
    }

    public function create(User $user): bool
    {
        return $user->can('contacts.create');
    }

    public function update(User $user, Contact $contact): bool
    {
        return $user->can('contacts.update') && $contact->tenant_id === $user->tenant_id;
    }

    public function delete(User $user, Contact $contact): bool
    {
        return $user->can('contacts.delete') && $contact->tenant_id === $user->tenant_id;
    }
}

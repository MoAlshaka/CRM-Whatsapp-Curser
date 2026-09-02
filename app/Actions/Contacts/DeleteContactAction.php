<?php

namespace App\Actions\Contacts;

use App\Models\Contact;

final class DeleteContactAction
{
    public function execute(Contact $contact): void
    {
        $contact->delete();
    }
}

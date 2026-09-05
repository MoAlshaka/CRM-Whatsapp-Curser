<?php

namespace App\Listeners;

use App\Events\LeadCreated;
use App\Models\User;
use App\Notifications\NewLeadAssigned;

class NotifyOwnerOnLeadCreated
{
    public function handle(LeadCreated $event): void
    {
        $lead = $event->lead->loadMissing('contact');

        if (! $lead->owner_id || $lead->owner_id === $event->actor->id) {
            return;
        }

        $owner = User::query()->find($lead->owner_id);

        $owner?->notify(new NewLeadAssigned($lead));
    }
}

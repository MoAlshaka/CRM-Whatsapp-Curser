<?php

namespace App\Listeners;

use App\Events\LeadAssigned;
use App\Models\User;
use App\Notifications\NewLeadAssigned;

class NotifyAssigneeOnLeadAssigned
{
    public function handle(LeadAssigned $event): void
    {
        $lead = $event->lead->loadMissing('contact');

        if (! $lead->owner_id || $lead->owner_id === $event->actor->id) {
            return;
        }

        if ($event->previousOwnerId !== null && $event->previousOwnerId === $lead->owner_id) {
            return;
        }

        $assignee = User::query()->find($lead->owner_id);

        $assignee?->notify(new NewLeadAssigned($lead));
    }
}

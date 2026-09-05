<?php

namespace App\Listeners;

use App\Events\LeadCreated;
use App\Models\Task;

class CreateFollowUpOnLeadCreated
{
    public function handle(LeadCreated $event): void
    {
        $lead = $event->lead;

        Task::query()->create([
            'tenant_id' => $lead->tenant_id,
            'taskable_type' => $lead->getMorphClass(),
            'taskable_id' => $lead->id,
            'assigned_to' => $lead->owner_id,
            'created_by' => $event->actor->id,
            'title' => __('tasks.follow_up_lead'),
            'description' => __('tasks.follow_up_lead_description'),
            'due_at' => now()->addDay(),
            'priority' => 'normal',
            'status' => 'pending',
        ]);
    }
}

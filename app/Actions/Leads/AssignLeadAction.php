<?php

namespace App\Actions\Leads;

use App\Events\LeadAssigned;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class AssignLeadAction
{
    public function execute(Lead $lead, int $ownerId, User $actor): Lead
    {
        return DB::transaction(function () use ($lead, $ownerId, $actor) {
            $previousOwnerId = $lead->owner_id;

            $lead->update(['owner_id' => $ownerId]);

            $lead = $lead->fresh(['contact', 'stage', 'owner']);

            LeadAssigned::dispatch($lead, $actor, $previousOwnerId);

            return $lead;
        });
    }
}

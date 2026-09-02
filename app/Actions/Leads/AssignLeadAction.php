<?php

namespace App\Actions\Leads;

use App\Models\Lead;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class AssignLeadAction
{
    public function execute(Lead $lead, int $ownerId, User $actor): Lead
    {
        return DB::transaction(function () use ($lead, $ownerId) {
            $lead->update(['owner_id' => $ownerId]);

            return $lead->fresh(['contact', 'stage', 'owner']);
        });
    }
}

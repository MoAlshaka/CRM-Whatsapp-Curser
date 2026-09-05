<?php

namespace App\Actions\Leads;

use App\Events\LeadStageChanged;
use App\Models\Lead;
use App\Models\LeadStageHistory;
use App\Models\PipelineStage;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class ChangeLeadStageAction
{
    public function execute(Lead $lead, PipelineStage $stage, User $actor): Lead
    {
        return DB::transaction(function () use ($lead, $stage, $actor) {
            if ($stage->pipeline_id !== $lead->pipeline_id) {
                abort(422, __('leads.invalid_stage'));
            }

            $fromStageId = $lead->stage_id;

            if ($fromStageId === $stage->id) {
                return $lead;
            }

            $lead->update([
                'stage_id' => $stage->id,
                'probability' => $stage->probability,
                'status' => $stage->is_won ? 'won' : ($stage->is_lost ? 'lost' : 'open'),
            ]);

            LeadStageHistory::query()->create([
                'tenant_id' => $lead->tenant_id,
                'lead_id' => $lead->id,
                'from_stage_id' => $fromStageId,
                'to_stage_id' => $stage->id,
                'changed_by' => $actor->id,
            ]);

            $lead = $lead->fresh(['contact', 'stage', 'owner']);

            LeadStageChanged::dispatch($lead, $actor, $fromStageId, $stage->id);

            return $lead;
        });
    }
}

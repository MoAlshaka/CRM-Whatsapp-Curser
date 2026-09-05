<?php

namespace App\Actions\Leads;

use App\Events\LeadCreated;
use App\Models\Lead;
use App\Models\LeadStageHistory;
use App\Models\Pipeline;
use App\Models\PipelineStage;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CreateLeadAction
{
    public function execute(array $data, User $actor): Lead
    {
        return DB::transaction(function () use ($data, $actor) {
            $pipeline = Pipeline::query()->findOrFail($data['pipeline_id']);
            $stage = PipelineStage::query()->findOrFail($data['stage_id']);

            if ($stage->pipeline_id !== $pipeline->id) {
                throw ValidationException::withMessages([
                    'stage_id' => [__('leads.invalid_stage')],
                ]);
            }

            $lead = Lead::query()->create([
                'tenant_id' => $actor->tenant_id,
                'contact_id' => $data['contact_id'],
                'pipeline_id' => $pipeline->id,
                'stage_id' => $stage->id,
                'owner_id' => $data['owner_id'] ?? $actor->id,
                'source' => $data['source'] ?? 'manual',
                'value' => $data['value'] ?? 0,
                'probability' => $stage->probability,
                'expected_close_date' => $data['expected_close_date'] ?? null,
                'status' => $this->statusForStage($stage),
            ]);

            LeadStageHistory::query()->create([
                'tenant_id' => $lead->tenant_id,
                'lead_id' => $lead->id,
                'from_stage_id' => null,
                'to_stage_id' => $stage->id,
                'changed_by' => $actor->id,
            ]);

            if (! empty($data['tag_ids'])) {
                $syncData = collect($data['tag_ids'])->mapWithKeys(
                    fn (int $tagId) => [$tagId => ['tenant_id' => $lead->tenant_id]]
                )->all();
                $lead->tags()->sync($syncData);
            }

            $lead = $lead->load(['contact', 'stage', 'owner', 'tags']);

            LeadCreated::dispatch($lead, $actor);

            return $lead;
        });
    }

    private function statusForStage(PipelineStage $stage): string
    {
        if ($stage->is_won) {
            return 'won';
        }

        if ($stage->is_lost) {
            return 'lost';
        }

        return 'open';
    }
}

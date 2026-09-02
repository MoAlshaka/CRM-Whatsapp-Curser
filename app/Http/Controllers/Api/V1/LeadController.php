<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Leads\AssignLeadAction;
use App\Actions\Leads\ChangeLeadStageAction;
use App\Actions\Leads\CreateLeadAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreLeadRequest;
use App\Http\Resources\LeadResource;
use App\Models\Lead;
use App\Models\PipelineStage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class LeadController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Lead::class);

        $query = Lead::query()->with(['contact', 'stage', 'owner']);

        if ($search = $request->string('search')->toString()) {
            $query->where(function ($builder) use ($search): void {
                $builder->where('source', 'like', "%{$search}%")
                    ->orWhereHas('contact', fn ($q) => $q->where('name', 'like', "%{$search}%"));
            });
        }

        if ($pipelineId = $request->integer('pipeline_id')) {
            $query->where('pipeline_id', $pipelineId);
        }

        if ($stageId = $request->integer('stage_id')) {
            $query->where('stage_id', $stageId);
        }

        if ($status = $request->string('status')->toString()) {
            $query->where('status', $status);
        }

        if ($ownerId = $request->integer('owner_id')) {
            $query->where('owner_id', $ownerId);
        }

        if ($source = $request->string('source')->toString()) {
            $query->where('source', $source);
        }

        return LeadResource::collection(
            $query->latest('updated_at')->paginate($request->integer('per_page', 15))
        );
    }

    public function store(StoreLeadRequest $request, CreateLeadAction $action): JsonResponse
    {
        $lead = $action->execute($request->validated(), $request->user());

        return (new LeadResource($lead))->response()->setStatusCode(201);
    }

    public function show(Lead $lead): LeadResource
    {
        $this->authorize('view', $lead);

        return new LeadResource($lead->load(['contact', 'stage', 'owner', 'tags']));
    }

    public function assign(Lead $lead, Request $request, AssignLeadAction $action): LeadResource
    {
        $this->authorize('assign', $lead);

        $validated = $request->validate([
            'owner_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $lead = $action->execute($lead, (int) $validated['owner_id'], $request->user());

        return new LeadResource($lead);
    }

    public function changeStage(Lead $lead, Request $request, ChangeLeadStageAction $action): LeadResource
    {
        $this->authorize('update', $lead);

        $validated = $request->validate([
            'stage_id' => ['required', 'integer', 'exists:pipeline_stages,id'],
        ]);

        $stage = PipelineStage::query()->findOrFail($validated['stage_id']);
        $lead = $action->execute($lead, $stage, $request->user());

        return new LeadResource($lead);
    }
}

<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Lead */
class LeadResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'contact_id' => $this->contact_id,
            'pipeline_id' => $this->pipeline_id,
            'stage_id' => $this->stage_id,
            'owner_id' => $this->owner_id,
            'source' => $this->source,
            'value' => $this->value,
            'probability' => $this->probability,
            'expected_close_date' => $this->expected_close_date?->toDateString(),
            'status' => $this->status,
            'lost_reason' => $this->lost_reason,
            'contact' => $this->whenLoaded('contact', fn () => [
                'id' => $this->contact?->id,
                'name' => $this->contact?->name,
                'phone' => $this->contact?->phone,
            ]),
            'stage' => $this->whenLoaded('stage', fn () => [
                'id' => $this->stage?->id,
                'name' => $this->stage?->name,
                'color' => $this->stage?->color,
            ]),
            'owner' => $this->whenLoaded('owner', fn () => [
                'id' => $this->owner?->id,
                'name' => $this->owner?->name,
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}

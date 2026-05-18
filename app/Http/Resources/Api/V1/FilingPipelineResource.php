<?php

namespace App\Http\Resources\Api\V1;

use App\Models\FilingPipeline;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FilingPipelineResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                   => $this->id,
            'client_id'            => $this->client_id,
            'client'               => $this->whenLoaded('client', fn () => [
                'id'           => $this->client->id,
                'legal_name'   => $this->client->legal_name,
                'business_number' => $this->client->business_number,
            ]),
            'filing_type'          => $this->filing_type,
            'filing_year'          => $this->filing_year,
            'current_stage'        => $this->current_stage,
            'allowed_transitions'  => $this->allowedTransitions(),
            'stage_history'        => $this->stage_history ?? [],

            'manager_approved'     => $this->manager_approved,
            'manager_approved_at'  => $this->manager_approved_at?->toISOString(),
            'manager_approved_by'  => $this->manager_approved_by,
            'approver'             => $this->whenLoaded('approver', fn () => [
                'id'   => $this->approver->id,
                'name' => $this->approver->name,
            ]),

            'due_date'             => $this->due_date?->toDateString(),
            'filed_date'           => $this->filed_date?->toDateString(),
            'rejection_reason'     => $this->rejection_reason,
            'notes'                => $this->notes,

            // Pre-computed compliance flag — consumed by frontend and next Compliance module
            'is_due_soon'          => $this->isDueSoon(),

            'created_at'           => $this->created_at?->toISOString(),
            'updated_at'           => $this->updated_at?->toISOString(),
        ];
    }
}

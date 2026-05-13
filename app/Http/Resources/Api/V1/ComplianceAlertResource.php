<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ComplianceAlertResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                   => $this->id,
            'client_id'            => $this->client_id,
            'client'               => $this->whenLoaded('client', fn () => [
                'id'          => $this->client->id,
                'legal_name'  => $this->client->legal_name,
            ]),
            'filing_pipeline_id'   => $this->filing_pipeline_id,
            'filing_pipeline'      => $this->whenLoaded('filingPipeline', fn () => [
                'id'           => $this->filingPipeline->id,
                'filing_type'  => $this->filingPipeline->filing_type,
                'current_stage'=> $this->filingPipeline->current_stage,
            ]),
            'type'                 => $this->type,
            'severity'             => $this->severity,
            'title'                => $this->title,
            'description'          => $this->description,
            'due_date'             => $this->due_date?->toDateString(),
            'status'               => $this->status,
            'acknowledged_by'      => $this->acknowledged_by,
            'acknowledged_at'      => $this->acknowledged_at?->toISOString(),
            'acknowledger'         => $this->whenLoaded('acknowledgedBy', fn () => [
                'id'   => $this->acknowledgedBy->id,
                'name' => $this->acknowledgedBy->name,
            ]),
            'resolved_by'          => $this->resolved_by,
            'resolved_at'          => $this->resolved_at?->toISOString(),
            'resolver'             => $this->whenLoaded('resolvedBy', fn () => [
                'id'   => $this->resolvedBy->id,
                'name' => $this->resolvedBy->name,
            ]),
            'resolution_notes'     => $this->resolution_notes,
            'triggered_by'         => $this->triggered_by,
            'created_at'           => $this->created_at?->toISOString(),
            'updated_at'           => $this->updated_at?->toISOString(),
        ];
    }
}

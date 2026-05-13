<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LeadResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                     => $this->id,
            'name'                   => $this->name,
            'email'                  => $this->email,
            'phone'                  => $this->phone,
            'company_name'           => $this->company_name,
            'stage'                  => $this->stage,
            'probability'            => $this->probability,
            'pipeline_type'          => $this->pipeline_type,
            'source'                 => $this->source,
            'notes'                  => $this->notes,
            'lost_reason'            => $this->lost_reason,
            'assigned_to'            => $this->assigned_to,
            'assigned_user'          => $this->whenLoaded('assignedUser', fn () => [
                'id'   => $this->assignedUser->id,
                'name' => $this->assignedUser->name,
            ]),
            'converted_to_client_id' => $this->converted_to_client_id,
            'converted_client'       => $this->whenLoaded('convertedClient', fn () => [
                'id'   => $this->convertedClient->id,
                'name' => $this->convertedClient->name,
            ]),
            'created_at'             => $this->created_at?->toISOString(),
            'updated_at'             => $this->updated_at?->toISOString(),
            'deleted_at'             => $this->whenNotNull($this->deleted_at?->toISOString()),
        ];
    }
}

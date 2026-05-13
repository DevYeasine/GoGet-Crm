<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ActivityResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'lead_id'     => $this->lead_id,
            'client_id'   => $this->client_id,
            'type'        => $this->type,
            'description' => $this->description,
            'from_stage'  => $this->from_stage,
            'to_stage'    => $this->to_stage,
            'metadata'    => $this->metadata,
            'created_by'  => $this->created_by,
            'creator'     => $this->whenLoaded('creator', fn () => [
                'id'   => $this->creator->id,
                'name' => $this->creator->name,
            ]),
            'created_at'  => $this->created_at?->toISOString(),
            'updated_at'  => $this->updated_at?->toISOString(),
        ];
    }
}

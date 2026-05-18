<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LeadResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $displayName = $this->contact_name ?: $this->name;

        return [
            'id'                     => $this->id,

            // Name — both canonical and frontend-facing alias
            'name'                   => $displayName,
            'contact_name'           => $displayName,

            // Contact
            'email'                  => $this->email,
            'phone'                  => $this->phone,
            'company_name'           => $this->company_name,
            'lead_type'              => $this->lead_type,

            // Pipeline
            'stage'                  => $this->stage ?? 'New Lead',
            'probability'            => $this->probability,
            'pipeline_type'          => $this->pipeline_type ?? 'Hot Lead',

            // Source
            'source'                 => $this->lead_source ?? $this->source,
            'lead_source'            => $this->lead_source ?? $this->source,
            'referral_source'        => $this->referral_source,

            // Services & value
            'services_interested'    => $this->services_interested ?? [],
            'estimated_value'        => $this->estimated_value,
            'urgency'                => $this->urgency,
            'next_follow_up'         => $this->next_follow_up?->toDateString(),

            // Notes
            'notes'                  => $this->notes,
            'lost_reason'            => $this->lost_reason,

            // Assignment
            'assigned_to'            => $this->assigned_to,
            'assigned_user'          => $this->whenLoaded('assignedUser', fn () => [
                'id'   => $this->assignedUser->id,
                'name' => $this->assignedUser->name,
            ]),

            // Conversion
            'converted_to_client_id' => $this->converted_to_client_id,
            'converted_client'       => $this->whenLoaded('convertedClient', fn () => [
                'id'   => $this->convertedClient->id,
                'name' => $this->convertedClient->legal_name,
            ]),

            'created_at'             => $this->created_at?->toISOString(),
            'updated_at'             => $this->updated_at?->toISOString(),
            'created_date'           => $this->created_at?->toISOString(),
        ];
    }
}

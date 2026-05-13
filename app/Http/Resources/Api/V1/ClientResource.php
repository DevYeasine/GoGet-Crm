<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Safe for all authenticated users — encrypted fields are never included.
 */
class ClientResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                     => $this->id,
            'legal_name'             => $this->legal_name,
            'operating_name'         => $this->operating_name,
            'business_number'        => $this->business_number,
            'email'                  => $this->email,
            'phone'                  => $this->phone,
            'address'                => $this->address,
            'city'                   => $this->city,
            'province'               => $this->province,
            'postal_code'            => $this->postal_code,
            'country'                => $this->country,
            'status'                 => $this->status,
            'assigned_to'            => $this->assigned_to,
            'assigned_user'          => $this->whenLoaded('assignedUser', fn () => [
                'id'   => $this->assignedUser->id,
                'name' => $this->assignedUser->name,
            ]),
            'converted_from_lead_id' => $this->converted_from_lead_id,
            'converted_from_lead'    => $this->whenLoaded('convertedFromLead', fn () => [
                'id'   => $this->convertedFromLead->id,
                'name' => $this->convertedFromLead->name,
            ]),
            'notes'                  => $this->notes,
            'created_at'             => $this->created_at?->toISOString(),
            'updated_at'             => $this->updated_at?->toISOString(),
        ];
    }
}

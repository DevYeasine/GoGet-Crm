<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AppointmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'client_id'     => $this->client_id,
            'client'        => $this->whenLoaded('client', fn () => [
                'id'           => $this->client->id,
                'legal_name'   => $this->client->legal_name,
            ]),
            'title'            => $this->title,
            'description'      => $this->description,
            'appointment_type' => $this->appointment_type,
            'start_time'       => $this->start_time?->toISOString(),
            'end_time'      => $this->end_time?->toISOString(),
            'duration_mins' => $this->start_time && $this->end_time
                ? $this->start_time->diffInMinutes($this->end_time)
                : null,
            'assigned_to'   => $this->assigned_to ?? [],
            'status'        => $this->status,
            'reminder_sent' => $this->reminder_sent,
            'location'      => $this->location,
            'meeting_link'  => $this->meeting_link,
            'notes'         => $this->notes,
            'created_by'    => $this->created_by,
            'creator'       => $this->whenLoaded('creator', fn () => [
                'id'   => $this->creator->id,
                'name' => $this->creator->name,
            ]),
            'created_at'    => $this->created_at?->toISOString(),
            'updated_at'    => $this->updated_at?->toISOString(),
        ];
    }
}

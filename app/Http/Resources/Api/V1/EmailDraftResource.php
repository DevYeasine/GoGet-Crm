<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EmailDraftResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                  => $this->id,
            'client_id'           => $this->client_id,
            'filing_pipeline_id'  => $this->filing_pipeline_id,
            'task_id'             => $this->task_id,
            'subject'             => $this->subject,
            'body'                => $this->body,
            'status'              => $this->status,
            'recipient_email'     => $this->recipient_email,
            'cc_emails'           => $this->cc_emails ?? [],
            'sent_at'             => $this->sent_at?->toIso8601String(),
            'sent_by'             => $this->sent_by,
            'sender'              => $this->whenLoaded('sender', fn() => [
                'id'   => $this->sender->id,
                'name' => $this->sender->name,
            ]),
            'created_at'          => $this->created_at?->toIso8601String(),
            'updated_at'          => $this->updated_at?->toIso8601String(),
        ];
    }
}

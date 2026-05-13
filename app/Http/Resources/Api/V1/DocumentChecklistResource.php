<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DocumentChecklistResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                   => $this->id,
            'filing_pipeline_id'   => $this->filing_pipeline_id,
            'item_name'            => $this->item_name,
            'required'             => $this->required,
            'is_received'          => $this->is_received,
            'received_document_id' => $this->received_document_id,
            'received_document'    => $this->whenLoaded('receivedDocument', fn() =>
                $this->receivedDocument
                    ? [
                        'id'            => $this->receivedDocument->id,
                        'original_name' => $this->receivedDocument->original_name,
                        'status'        => $this->receivedDocument->status,
                    ]
                    : null
            ),
            'notes'                => $this->notes,
            'sort_order'           => $this->sort_order,
            'created_at'           => $this->created_at?->toIso8601String(),
            'updated_at'           => $this->updated_at?->toIso8601String(),
        ];
    }
}

<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class DocumentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                  => $this->id,
            'client_id'           => $this->client_id,
            'filing_pipeline_id'  => $this->filing_pipeline_id,
            'document_type'       => $this->document_type,
            'original_name'       => $this->original_name,
            'file_size'           => $this->file_size,
            'mime_type'           => $this->mime_type,
            'status'              => $this->status,
            'metadata'            => $this->metadata,
            'tags'                => $this->tags ?? [],
            'uploaded_by'         => $this->uploaded_by,
            'uploader'            => $this->whenLoaded('uploader', fn() => [
                'id'   => $this->uploader->id,
                'name' => $this->uploader->name,
            ]),
            'checklist_item'      => $this->whenLoaded('checklistItem', fn() =>
                $this->checklistItem
                    ? ['id' => $this->checklistItem->id, 'item_name' => $this->checklistItem->item_name]
                    : null
            ),
            'file_url'            => $this->file_url,
            'download_url'        => $this->file_url
                ? (config('filesystems.default') === 's3'
                    ? Storage::disk('s3')->temporaryUrl($this->file_url, now()->addMinutes(15))
                    : $this->file_url)
                : null,
            'created_at'          => $this->created_at?->toIso8601String(),
            'updated_at'          => $this->updated_at?->toIso8601String(),
        ];
    }
}

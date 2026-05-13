<?php

namespace App\Listeners;

use App\Events\DocumentUploaded;
use App\Models\DocumentChecklist;

class UpdateChecklistOnDocumentUpload
{
    public function handle(DocumentUploaded $event): void
    {
        $document = $event->document;

        if (! $document->filing_pipeline_id || ! $document->document_type) {
            return;
        }

        $item = DocumentChecklist::where('filing_pipeline_id', $document->filing_pipeline_id)
            ->where('item_name', $document->document_type)
            ->where('is_received', false)
            ->first();

        if ($item) {
            $item->update([
                'is_received'          => true,
                'received_document_id' => $document->id,
            ]);
        }
    }
}

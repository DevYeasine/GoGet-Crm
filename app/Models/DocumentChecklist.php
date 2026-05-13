<?php

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentChecklist extends Model
{
    use HasUuid;
    // No OrderByLatest — ordered by sort_order, not created_at

    protected $fillable = [
        'filing_pipeline_id',
        'item_name',
        'required',
        'is_received',
        'received_document_id',
        'notes',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'required'    => 'boolean',
            'is_received' => 'boolean',
        ];
    }

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

    public function filingPipeline(): BelongsTo
    {
        return $this->belongsTo(FilingPipeline::class);
    }

    public function receivedDocument(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'received_document_id');
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /** Completion summary for a given filing pipeline. */
    public static function completionFor(string $filingPipelineId): array
    {
        $items    = static::where('filing_pipeline_id', $filingPipelineId)->get();
        $required = $items->where('required', true);
        $received = $required->where('is_received', true);

        $total    = $required->count();
        $done     = $received->count();
        $pct      = $total > 0 ? round(($done / $total) * 100, 1) : 0.0;

        return [
            'filing_pipeline_id' => $filingPipelineId,
            'total_items'        => $items->count(),
            'required_items'     => $total,
            'received_required'  => $done,
            'pending_required'   => $total - $done,
            'percentage'         => $pct,
            'is_complete'        => $total > 0 && $done === $total,
        ];
    }
}

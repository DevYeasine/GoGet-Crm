<?php

namespace App\Models;

use App\Traits\HasUuid;
use App\Traits\OrderByLatest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Document extends Model
{
    use HasUuid, OrderByLatest;

    const STATUS_PENDING        = 'Pending Review';
    const STATUS_VERIFIED       = 'Verified';
    const STATUS_REJECTED       = 'Rejected';
    const STATUS_PENDING_LEGACY = 'pending';
    const STATUS_VERIFIED_LEGACY = 'verified';

    const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_VERIFIED,
        self::STATUS_REJECTED,
        'pending',
        'verified',
        'rejected',
        'Uploaded',
        'Missing',
    ];

    /** MIME types allowed for upload */
    const ALLOWED_MIMES = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'image/jpeg',
        'image/png',
        'text/csv',
        'text/plain',
    ];

    protected $fillable = [
        'client_id',
        'filing_pipeline_id',
        'document_type',
        'original_name',
        'file_url',
        'file_size',
        'mime_type',
        'status',
        'uploaded_by',
        'metadata',
        'tags',
    ];

    protected function casts(): array
    {
        return [
            'metadata'  => 'array',
            'tags'      => 'array',
            'file_size' => 'integer',
        ];
    }

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function filingPipeline(): BelongsTo
    {
        return $this->belongsTo(FilingPipeline::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function checklistItem(): HasOne
    {
        return $this->hasOne(DocumentChecklist::class, 'received_document_id');
    }

    // -------------------------------------------------------------------------
    // Query scopes
    // -------------------------------------------------------------------------

    public function scopeFilterByClient(Builder $query, ?string $clientId): Builder
    {
        return $clientId ? $query->where('client_id', $clientId) : $query;
    }

    public function scopeFilterByPipeline(Builder $query, ?string $pipelineId): Builder
    {
        return $pipelineId ? $query->where('filing_pipeline_id', $pipelineId) : $query;
    }

    public function scopeFilterByType(Builder $query, ?string $type): Builder
    {
        return $type ? $query->where('document_type', $type) : $query;
    }

    public function scopeFilterByStatus(Builder $query, ?string $status): Builder
    {
        return $status ? $query->where('status', $status) : $query;
    }
}

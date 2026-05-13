<?php

namespace App\Models;

use App\Traits\HasUuid;
use App\Traits\OrderByLatest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailDraft extends Model
{
    use HasUuid, OrderByLatest;

    const STATUS_DRAFT     = 'draft';
    const STATUS_SENT      = 'sent';
    const STATUS_CANCELLED = 'cancelled';

    const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_SENT,
        self::STATUS_CANCELLED,
    ];

    protected $fillable = [
        'client_id',
        'filing_pipeline_id',
        'task_id',
        'subject',
        'body',
        'status',
        'sent_at',
        'sent_by',
        'recipient_email',
        'cc_emails',
    ];

    protected function casts(): array
    {
        return [
            'cc_emails' => 'array',
            'sent_at'   => 'datetime',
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

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }

    // -------------------------------------------------------------------------
    // Query scopes
    // -------------------------------------------------------------------------

    public function scopeFilterByStatus(Builder $query, ?string $status): Builder
    {
        return $status ? $query->where('status', $status) : $query;
    }

    public function scopeFilterByClient(Builder $query, ?string $clientId): Builder
    {
        return $clientId ? $query->where('client_id', $clientId) : $query;
    }
}

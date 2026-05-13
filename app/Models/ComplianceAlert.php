<?php

namespace App\Models;

use App\Traits\HasUuid;
use App\Traits\OrderByLatest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ComplianceAlert extends Model
{
    use HasUuid, OrderByLatest;

    // -------------------------------------------------------------------------
    // Type constants
    // -------------------------------------------------------------------------

    const TYPE_MISSING_INFO         = 'missing_info';
    const TYPE_APPROACHING_DEADLINE = 'approaching_deadline';
    const TYPE_OVERDUE              = 'overdue';
    const TYPE_RISK                 = 'risk';
    const TYPE_MANUAL               = 'manual';

    const TYPES = [
        self::TYPE_MISSING_INFO,
        self::TYPE_APPROACHING_DEADLINE,
        self::TYPE_OVERDUE,
        self::TYPE_RISK,
        self::TYPE_MANUAL,
    ];

    // -------------------------------------------------------------------------
    // Severity constants
    // -------------------------------------------------------------------------

    const SEVERITY_LOW      = 'low';
    const SEVERITY_MEDIUM   = 'medium';
    const SEVERITY_HIGH     = 'high';
    const SEVERITY_CRITICAL = 'critical';

    const SEVERITIES = [
        self::SEVERITY_LOW,
        self::SEVERITY_MEDIUM,
        self::SEVERITY_HIGH,
        self::SEVERITY_CRITICAL,
    ];

    // -------------------------------------------------------------------------
    // Status constants
    // -------------------------------------------------------------------------

    const STATUS_ACTIVE       = 'active';
    const STATUS_ACKNOWLEDGED = 'acknowledged';
    const STATUS_RESOLVED     = 'resolved';
    const STATUS_DISMISSED    = 'dismissed';

    const STATUSES = [
        self::STATUS_ACTIVE,
        self::STATUS_ACKNOWLEDGED,
        self::STATUS_RESOLVED,
        self::STATUS_DISMISSED,
    ];

    /** Statuses that mean the alert is still open (used for deduplication). */
    const OPEN_STATUSES = [
        self::STATUS_ACTIVE,
        self::STATUS_ACKNOWLEDGED,
    ];

    protected $fillable = [
        'client_id',
        'filing_pipeline_id',
        'type',
        'severity',
        'title',
        'description',
        'due_date',
        'status',
        'acknowledged_by',
        'acknowledged_at',
        'resolved_by',
        'resolved_at',
        'resolution_notes',
        'triggered_by',
    ];

    protected function casts(): array
    {
        return [
            'due_date'        => 'date',
            'acknowledged_at' => 'datetime',
            'resolved_at'     => 'datetime',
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

    public function acknowledgedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acknowledged_by');
    }

    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    // -------------------------------------------------------------------------
    // Query scopes
    // -------------------------------------------------------------------------

    public function scopeFilterByClient(Builder $query, ?string $clientId): Builder
    {
        return $clientId ? $query->where('client_id', $clientId) : $query;
    }

    public function scopeFilterBySeverity(Builder $query, ?string $severity): Builder
    {
        return $severity ? $query->where('severity', $severity) : $query;
    }

    public function scopeFilterByStatus(Builder $query, ?string $status): Builder
    {
        return $status ? $query->where('status', $status) : $query;
    }

    public function scopeFilterByType(Builder $query, ?string $type): Builder
    {
        return $type ? $query->where('type', $type) : $query;
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', self::OPEN_STATUSES);
    }
}

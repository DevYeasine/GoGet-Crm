<?php

namespace App\Models;

use App\Traits\HasUuid;
use App\Traits\OrderByLatest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class FilingPipeline extends Model
{
    use HasUuid, OrderByLatest, SoftDeletes;

    // -------------------------------------------------------------------------
    // Filing type constants
    // -------------------------------------------------------------------------

    const TYPE_T2     = 'T2';
    const TYPE_T4     = 'T4';
    const TYPE_GSTHST = 'GST/HST';
    const TYPE_PST    = 'PST';
    const TYPE_WSIB   = 'WSIB';

    const FILING_TYPES = [
        self::TYPE_T2,
        self::TYPE_T4,
        self::TYPE_GSTHST,
        self::TYPE_PST,
        self::TYPE_WSIB,
    ];

    // -------------------------------------------------------------------------
    // Stage constants
    // -------------------------------------------------------------------------

    const STAGE_NOT_STARTED         = 'Not Started';
    const STAGE_DOCUMENT_COLLECTION = 'Document Collection';
    const STAGE_IN_REVIEW           = 'In Review';
    const STAGE_MANAGER_APPROVAL    = 'Manager Approval';
    const STAGE_FILED               = 'Filed';
    const STAGE_COMPLETED           = 'Completed';
    const STAGE_REJECTED            = 'Rejected';

    // Frontend stage names (FilingPipeline.jsx)
    const STAGE_CLIENT_DATA_COLLECTION    = 'Client Data Collection';
    const STAGE_INTERNAL_REVIEW           = 'Internal Review';
    const STAGE_CRA_SUBMISSION            = 'CRA Submission';
    const STAGE_FINAL_FILING_CONFIRMATION = 'Final Filing Confirmation';

    const STAGES = [
        self::STAGE_NOT_STARTED,
        self::STAGE_CLIENT_DATA_COLLECTION,
        self::STAGE_DOCUMENT_COLLECTION,
        self::STAGE_INTERNAL_REVIEW,
        self::STAGE_IN_REVIEW,
        self::STAGE_MANAGER_APPROVAL,
        self::STAGE_CRA_SUBMISSION,
        self::STAGE_FILED,
        self::STAGE_FINAL_FILING_CONFIRMATION,
        self::STAGE_COMPLETED,
        self::STAGE_REJECTED,
    ];

    const TERMINAL_STAGES = [
        self::STAGE_COMPLETED,
        self::STAGE_REJECTED,
        self::STAGE_FILED,
        self::STAGE_FINAL_FILING_CONFIRMATION,
    ];

    // Stage transitions — open-ended: if current stage not listed, any target is allowed
    const STAGE_TRANSITIONS = [
        self::STAGE_NOT_STARTED          => [self::STAGE_CLIENT_DATA_COLLECTION, self::STAGE_DOCUMENT_COLLECTION],
        self::STAGE_CLIENT_DATA_COLLECTION => [self::STAGE_INTERNAL_REVIEW, self::STAGE_MANAGER_APPROVAL],
        self::STAGE_DOCUMENT_COLLECTION  => [self::STAGE_IN_REVIEW, self::STAGE_INTERNAL_REVIEW, self::STAGE_NOT_STARTED],
        self::STAGE_INTERNAL_REVIEW      => [self::STAGE_MANAGER_APPROVAL, self::STAGE_CLIENT_DATA_COLLECTION],
        self::STAGE_IN_REVIEW            => [self::STAGE_MANAGER_APPROVAL, self::STAGE_DOCUMENT_COLLECTION],
        self::STAGE_MANAGER_APPROVAL     => [self::STAGE_CRA_SUBMISSION, self::STAGE_FILED, self::STAGE_IN_REVIEW, self::STAGE_INTERNAL_REVIEW, self::STAGE_REJECTED],
        self::STAGE_CRA_SUBMISSION       => [self::STAGE_FINAL_FILING_CONFIRMATION, self::STAGE_COMPLETED, self::STAGE_REJECTED],
        self::STAGE_FILED                => [self::STAGE_COMPLETED, self::STAGE_REJECTED],
        self::STAGE_FINAL_FILING_CONFIRMATION => [self::STAGE_COMPLETED],
        self::STAGE_COMPLETED            => [],
        self::STAGE_REJECTED             => [self::STAGE_NOT_STARTED, self::STAGE_CLIENT_DATA_COLLECTION],
    ];

    // -------------------------------------------------------------------------
    // Model config
    // -------------------------------------------------------------------------

    protected $fillable = [
        'client_id',
        'filing_type',
        'filing_year',
        'current_stage',
        'stage_history',
        'manager_approved',
        'manager_approved_at',
        'manager_approved_by',
        'due_date',
        'filed_date',
        'rejection_reason',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'stage_history'       => 'array',
            'manager_approved'    => 'boolean',
            'manager_approved_at' => 'datetime',
            'due_date'            => 'date',
            'filed_date'          => 'date',
        ];
    }

    // Captures old stage before an update so the model event can log it.
    private static array $pendingStageChanges = [];

    // -------------------------------------------------------------------------
    // Boot — auto-log Activity on stage change
    // -------------------------------------------------------------------------

    protected static function boot(): void
    {
        parent::boot();

        static::updating(function (FilingPipeline $filing) {
            if ($filing->isDirty('current_stage')) {
                self::$pendingStageChanges[$filing->id] = $filing->getOriginal('current_stage');
            }
        });

        static::updated(function (FilingPipeline $filing) {
            if (isset(self::$pendingStageChanges[$filing->id])) {
                $fromStage = self::$pendingStageChanges[$filing->id];
                unset(self::$pendingStageChanges[$filing->id]);

                Activity::create([
                    'client_id'   => $filing->client_id,
                    'type'        => Activity::TYPE_FILING_STAGE_CHANGE,
                    'description' => "Filing ({$filing->filing_type}) stage changed from '{$fromStage}' to '{$filing->current_stage}'.",
                    'from_stage'  => $fromStage,
                    'to_stage'    => $filing->current_stage,
                    'metadata'    => ['filing_pipeline_id' => $filing->id],
                    'created_by'  => auth()->id(),
                ]);
            }
        });
    }

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_approved_by');
    }

    public function complianceAlerts(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ComplianceAlert::class);
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /** True when due within $days days and not yet in a terminal stage. */
    public function isDueSoon(int $days = 7): bool
    {
        return $this->due_date !== null
            && ! in_array($this->current_stage, self::TERMINAL_STAGES, true)
            && $this->due_date->isFuture()
            && $this->due_date->lte(now()->addDays($days));
    }

    /** Returns the allowed next stages for the current stage. */
    public function allowedTransitions(): array
    {
        return self::STAGE_TRANSITIONS[$this->current_stage] ?? [];
    }

    /** Append one entry to the stage_history JSON array. */
    public function appendStageHistory(string $stage, ?string $notes): void
    {
        $history   = $this->stage_history ?? [];
        $history[] = [
            'stage'      => $stage,
            'changed_at' => now()->toISOString(),
            'changed_by' => auth()->id(),
            'notes'      => $notes,
        ];
        $this->stage_history = $history;
    }

    // -------------------------------------------------------------------------
    // Query scopes
    // -------------------------------------------------------------------------

    public function scopeFilterByClient(Builder $query, ?string $clientId): Builder
    {
        return $clientId ? $query->where('client_id', $clientId) : $query;
    }

    public function scopeFilterByFilingType(Builder $query, ?string $type): Builder
    {
        return $type ? $query->where('filing_type', $type) : $query;
    }

    public function scopeFilterByStage(Builder $query, ?string $stage): Builder
    {
        return $stage ? $query->where('current_stage', $stage) : $query;
    }

    /** Scope for compliance alerts: active filings due within $days days. */
    public function scopeDueSoon(Builder $query, int $days = 7): Builder
    {
        return $query->whereNotNull('due_date')
            ->whereNotIn('current_stage', self::TERMINAL_STAGES)
            ->where('due_date', '>', now())
            ->where('due_date', '<=', now()->addDays($days));
    }
}

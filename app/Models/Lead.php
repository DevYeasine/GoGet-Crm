<?php

namespace App\Models;

use App\Events\LeadCreated;
use App\Events\LeadStageChanged;
use App\Traits\HasUuid;
use App\Traits\OrderByLatest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lead extends Model
{
    use HasUuid, OrderByLatest, SoftDeletes;

    const STAGE_NEW         = 'New';
    const STAGE_CONTACTED   = 'Contacted';
    const STAGE_QUALIFIED   = 'Qualified';
    const STAGE_PROPOSAL    = 'Proposal';
    const STAGE_NEGOTIATION = 'Negotiation';
    const STAGE_CLOSED_WON  = 'Closed Won';
    const STAGE_CLOSED_LOST = 'Closed Lost';

    const STAGES = [
        self::STAGE_NEW,
        self::STAGE_CONTACTED,
        self::STAGE_QUALIFIED,
        self::STAGE_PROPOSAL,
        self::STAGE_NEGOTIATION,
        self::STAGE_CLOSED_WON,
        self::STAGE_CLOSED_LOST,
    ];

    protected $fillable = [
        'name',
        'email',
        'phone',
        'company_name',
        'stage',
        'probability',
        'pipeline_type',
        'assigned_to',
        'converted_to_client_id',
        'source',
        'notes',
        'lost_reason',
    ];

    // Holds pre-save stage value during an update cycle; keyed by model id.
    private static array $pendingStageChanges = [];

    protected static function boot(): void
    {
        parent::boot();

        static::created(function (Lead $lead) {
            Activity::create([
                'lead_id'     => $lead->id,
                'type'        => Activity::TYPE_LEAD_CREATED,
                'description' => "Lead '{$lead->name}' was created.",
                'created_by'  => auth()->id() ?? $lead->assigned_to,
            ]);

            LeadCreated::dispatch($lead);
        });

        static::updating(function (Lead $lead) {
            if ($lead->isDirty('stage')) {
                self::$pendingStageChanges[$lead->id] = $lead->getOriginal('stage');
            }
        });

        static::updated(function (Lead $lead) {
            if (isset(self::$pendingStageChanges[$lead->id])) {
                $fromStage = self::$pendingStageChanges[$lead->id];
                unset(self::$pendingStageChanges[$lead->id]);

                Activity::create([
                    'lead_id'     => $lead->id,
                    'type'        => Activity::TYPE_STAGE_CHANGE,
                    'description' => "Stage changed from '{$fromStage}' to '{$lead->stage}'.",
                    'from_stage'  => $fromStage,
                    'to_stage'    => $lead->stage,
                    'created_by'  => auth()->id() ?? $lead->assigned_to,
                ]);

                LeadStageChanged::dispatch($lead, $fromStage, $lead->stage);
            }
        });
    }

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function convertedClient(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'converted_to_client_id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class);
    }

    // -------------------------------------------------------------------------
    // Query scopes
    // -------------------------------------------------------------------------

    public function scopeFilterByStage(Builder $query, ?string $stage): Builder
    {
        return $stage ? $query->where('stage', $stage) : $query;
    }

    public function scopeFilterByAssignedTo(Builder $query, ?string $userId): Builder
    {
        return $userId ? $query->where('assigned_to', $userId) : $query;
    }

    public function scopeFilterByPipelineType(Builder $query, ?string $type): Builder
    {
        return $type ? $query->where('pipeline_type', $type) : $query;
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            $q->where('name', 'like', "%{$term}%")
              ->orWhere('email', 'like', "%{$term}%");
        });
    }
}

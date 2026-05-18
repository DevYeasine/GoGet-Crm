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

    // All stage values used across Hot + Cold pipelines in the frontend
    const STAGES = [
        'New Lead',
        'Mail Sent',
        '1st Follow-Up',
        '2nd Follow-Up',
        'Replied',
        'Contacted',
        'Estimate Sent',
        'Closed Leads',
        'Lost Leads',
        'False Leads',
        // Legacy values kept for backward-compat
        'New', 'Qualified', 'Proposal', 'Negotiation', 'Closed Won', 'Closed Lost',
    ];

    protected $fillable = [
        'name',
        'contact_name',
        'email',
        'phone',
        'company_name',
        'lead_type',
        'stage',
        'probability',
        'pipeline_type',
        'assigned_to',
        'converted_to_client_id',
        'source',
        'lead_source',
        'referral_source',
        'services_interested',
        'estimated_value',
        'urgency',
        'next_follow_up',
        'notes',
        'lost_reason',
    ];

    protected $casts = [
        'services_interested' => 'array',
        'next_follow_up'      => 'date',
        'estimated_value'     => 'decimal:2',
    ];

    private static array $pendingStageChanges = [];

    protected static function boot(): void
    {
        parent::boot();

        static::created(function (Lead $lead) {
            try {
                Activity::create([
                    'lead_id'     => $lead->id,
                    'type'        => Activity::TYPE_LEAD_CREATED,
                    'description' => "Lead '" . ($lead->contact_name ?: $lead->name) . "' was created.",
                    'created_by'  => auth()->id() ?? $lead->assigned_to,
                ]);

                LeadCreated::dispatch($lead);
            } catch (\Throwable $e) {
                // Don't fail the create if activity logging fails
            }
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

                try {
                    Activity::create([
                        'lead_id'     => $lead->id,
                        'type'        => Activity::TYPE_STAGE_CHANGE,
                        'description' => "Stage changed from '{$fromStage}' to '{$lead->stage}'.",
                        'from_stage'  => $fromStage,
                        'to_stage'    => $lead->stage,
                        'created_by'  => auth()->id() ?? $lead->assigned_to,
                    ]);

                    LeadStageChanged::dispatch($lead, $fromStage, $lead->stage);
                } catch (\Throwable $e) {
                    // Don't fail the update if activity logging fails
                }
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
              ->orWhere('contact_name', 'like', "%{$term}%")
              ->orWhere('email', 'like', "%{$term}%")
              ->orWhere('company_name', 'like', "%{$term}%");
        });
    }
}

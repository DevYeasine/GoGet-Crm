<?php

namespace App\Models;

use App\Traits\HasUuid;
use App\Traits\OrderByLatest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Client extends Model
{
    use HasUuid, OrderByLatest, SoftDeletes;

    const STATUS_ACTIVE   = 'Active';
    const STATUS_INACTIVE = 'Inactive';
    const STATUS_PENDING  = 'Pending';

    const STATUSES = [
        self::STATUS_ACTIVE,
        self::STATUS_INACTIVE,
        self::STATUS_PENDING,
    ];

    protected $fillable = [
        'legal_name',
        'operating_name',
        'business_number',
        'email',
        'phone',
        'address',
        'city',
        'province',
        'postal_code',
        'country',
        'status',
        'assigned_to',
        'converted_from_lead_id',
        'safe_tax_number',
        'safe_incorporation_number',
        'safe_credentials',
        'notes',
    ];

    /**
     * Encrypted at-rest via Laravel Crypt. Values are transparently
     * decrypted on access and encrypted on set.
     */
    protected $casts = [
        'safe_tax_number'           => 'encrypted',
        'safe_incorporation_number' => 'encrypted',
        'safe_credentials'          => 'encrypted',
    ];

    /**
     * Never expose encrypted fields in array/JSON serialization
     * unless explicitly accessed via the secure resource.
     */
    protected $hidden = [
        'safe_tax_number',
        'safe_incorporation_number',
        'safe_credentials',
    ];

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function convertedFromLead(): BelongsTo
    {
        return $this->belongsTo(Lead::class, 'converted_from_lead_id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class);
    }

    public function complianceAlerts(): HasMany
    {
        return $this->hasMany(ComplianceAlert::class);
    }

    // -------------------------------------------------------------------------
    // Query scopes
    // -------------------------------------------------------------------------

    public function scopeFilterByStatus(Builder $query, ?string $status): Builder
    {
        return $status ? $query->where('status', $status) : $query;
    }

    public function scopeFilterByAssignedTo(Builder $query, ?string $userId): Builder
    {
        return $userId ? $query->where('assigned_to', $userId) : $query;
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            $q->where('legal_name', 'like', "%{$term}%")
              ->orWhere('operating_name', 'like', "%{$term}%")
              ->orWhere('business_number', 'like', "%{$term}%");
        });
    }
}

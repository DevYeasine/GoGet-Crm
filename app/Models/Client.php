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

    const STATUS_ACTIVE      = 'Active';
    const STATUS_INACTIVE    = 'Inactive';
    const STATUS_PENDING     = 'Pending';
    const STATUS_ONBOARDING  = 'Onboarding';
    const STATUS_ARCHIVED    = 'Archived';

    const STATUSES = [
        self::STATUS_ACTIVE,
        self::STATUS_INACTIVE,
        self::STATUS_PENDING,
        self::STATUS_ONBOARDING,
        self::STATUS_ARCHIVED,
    ];

    protected $fillable = [
        // Identity
        'client_type',
        'individual_type',
        'business_type',
        'legal_name',
        'operating_name',
        'industry',

        // Contact
        'primary_contact_name',
        'contact_person_position',
        'contact_person_email',
        'contact_person_phone',
        'primary_email',
        'primary_phone',
        'website',
        'address',
        'city',
        'province',
        'postal_code',
        'country',
        'preferred_contact_method',
        'preferred_office',

        // Tax / business numbers
        'business_number',
        'gst_hst_number',
        'pst_number',
        'payroll_number',
        'corp_number_federal',
        'corp_number_provincial',
        'fiscal_year_end',
        'incorporation_date',
        'number_of_shareholders',
        'number_of_employees',

        // Financial
        'annual_revenue',
        'last_year_revenue',
        'payroll_frequency',
        'current_accounting_software',
        'previous_accountant',
        'outstanding_issues',

        // Services & CRM
        'services_needed',
        'special_requirements',
        'lead_source',
        'referral_source',
        'urgency_level',
        'desired_start_date',
        'client_value_tier',
        'onboarding_checklist',

        // Status & assignment
        'status',
        'assigned_to',
        'converted_from_lead_id',

        // Encrypted
        'safe_tax_number',
        'safe_incorporation_number',
        'safe_credentials',

        'notes',
    ];

    protected $casts = [
        'services_needed'           => 'array',
        'onboarding_checklist'      => 'array',
        'incorporation_date'        => 'date',
        'desired_start_date'        => 'date',
        'number_of_employees'       => 'integer',
        'number_of_shareholders'    => 'integer',
        'safe_tax_number'           => 'encrypted',
        'safe_incorporation_number' => 'encrypted',
        'safe_credentials'          => 'encrypted',
    ];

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

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function filingPipelines(): HasMany
    {
        return $this->hasMany(FilingPipeline::class);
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

    public function scopeFilterByClientType(Builder $query, ?string $type): Builder
    {
        return $type ? $query->where('client_type', $type) : $query;
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            $q->where('legal_name', 'like', "%{$term}%")
              ->orWhere('operating_name', 'like', "%{$term}%")
              ->orWhere('primary_email', 'like', "%{$term}%")
              ->orWhere('primary_contact_name', 'like', "%{$term}%")
              ->orWhere('business_number', 'like', "%{$term}%");
        });
    }
}

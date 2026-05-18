<?php

namespace App\Models;

use App\Traits\HasUuid;
use App\Traits\OrderByLatest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

class Appointment extends Model
{
    use HasUuid, OrderByLatest, SoftDeletes;

    const STATUS_SCHEDULED = 'Scheduled';
    const STATUS_CONFIRMED = 'Confirmed';
    const STATUS_COMPLETED = 'Completed';
    const STATUS_CANCELLED = 'Cancelled';
    const STATUS_NO_SHOW   = 'No Show';

    const STATUSES = [
        self::STATUS_SCHEDULED,
        self::STATUS_CONFIRMED,
        self::STATUS_COMPLETED,
        self::STATUS_CANCELLED,
        self::STATUS_NO_SHOW,
    ];

    /** Statuses that count as "active" for conflict detection */
    const ACTIVE_STATUSES = [
        self::STATUS_SCHEDULED,
        self::STATUS_CONFIRMED,
    ];

    protected $fillable = [
        'client_id',
        'title',
        'description',
        'appointment_type',
        'start_time',
        'end_time',
        'assigned_to',
        'status',
        'reminder_sent',
        'location',
        'meeting_link',
        'created_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'assigned_to'   => 'array',
            'start_time'    => 'datetime',
            'end_time'      => 'datetime',
            'reminder_sent' => 'boolean',
        ];
    }

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // -------------------------------------------------------------------------
    // Conflict detection
    // -------------------------------------------------------------------------

    /**
     * Find any non-cancelled appointments that overlap the given window AND
     * share at least one email with the provided list.
     *
     * Returns an array of conflict descriptors (empty = no conflicts).
     */
    public static function findConflicts(
        array $emails,
        Carbon $startTime,
        Carbon $endTime,
        ?string $excludeId = null
    ): array {
        // Overlap condition: existing.start < new.end AND existing.end > new.start
        $overlapping = static::where('status', '!=', self::STATUS_CANCELLED)
            ->where('start_time', '<', $endTime)
            ->where('end_time',   '>', $startTime)
            ->when($excludeId, fn (Builder $q) => $q->where('id', '!=', $excludeId))
            ->get();

        $conflicts = [];

        foreach ($overlapping as $appointment) {
            $shared = array_values(
                array_intersect($emails, $appointment->assigned_to ?? [])
            );

            if (! empty($shared)) {
                $conflicts[] = [
                    'appointment_id'    => $appointment->id,
                    'title'             => $appointment->title,
                    'start_time'        => $appointment->start_time->toISOString(),
                    'end_time'          => $appointment->end_time->toISOString(),
                    'status'            => $appointment->status,
                    'conflicting_emails'=> $shared,
                ];
            }
        }

        return $conflicts;
    }

    // -------------------------------------------------------------------------
    // Query scopes
    // -------------------------------------------------------------------------

    public function scopeFilterByClient(Builder $query, ?string $clientId): Builder
    {
        return $clientId ? $query->where('client_id', $clientId) : $query;
    }

    public function scopeFilterByAssignedEmail(Builder $query, ?string $email): Builder
    {
        return $email ? $query->whereJsonContains('assigned_to', $email) : $query;
    }

    public function scopeFilterByStatus(Builder $query, ?string $status): Builder
    {
        return $status ? $query->where('status', $status) : $query;
    }

    public function scopeStartAfter(Builder $query, ?string $date): Builder
    {
        return $date ? $query->where('start_time', '>=', $date) : $query;
    }

    public function scopeStartBefore(Builder $query, ?string $date): Builder
    {
        return $date ? $query->where('start_time', '<=', $date) : $query;
    }
}

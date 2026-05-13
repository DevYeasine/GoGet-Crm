<?php

namespace App\Models;

use App\Traits\HasUuid;
use App\Traits\OrderByLatest;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Activity extends Model
{
    use HasUuid, OrderByLatest;

    // Enum type constants
    const TYPE_LEAD_CREATED                 = 'lead_created';
    const TYPE_STAGE_CHANGE                 = 'stage_change';
    const TYPE_NOTE                         = 'note';
    const TYPE_APPOINTMENT_CREATED          = 'appointment_created';
    const TYPE_APPOINTMENT_STATUS_CHANGE    = 'appointment_status_change';
    const TYPE_TASK_COMPLETED               = 'task_completed';
    const TYPE_FILING_STAGE_CHANGE          = 'filing_stage_change';

    const TYPES = [
        self::TYPE_LEAD_CREATED,
        self::TYPE_STAGE_CHANGE,
        self::TYPE_NOTE,
        self::TYPE_APPOINTMENT_CREATED,
        self::TYPE_APPOINTMENT_STATUS_CHANGE,
        self::TYPE_TASK_COMPLETED,
        self::TYPE_FILING_STAGE_CHANGE,
    ];

    protected $fillable = [
        'lead_id',
        'client_id',
        'type',
        'description',
        'from_stage',
        'to_stage',
        'metadata',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
        ];
    }

    // Relationships

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

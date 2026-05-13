<?php

namespace App\Models;

use App\Traits\HasUuid;
use App\Traits\OrderByLatest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class AutomationRule extends Model
{
    use HasUuid, OrderByLatest;

    const TRIGGER_LEAD_CREATED           = 'lead_created';
    const TRIGGER_STAGE_CHANGE           = 'stage_change';
    const TRIGGER_APPOINTMENT_CONFIRMED  = 'appointment_confirmed';

    const TRIGGERS = [
        self::TRIGGER_LEAD_CREATED,
        self::TRIGGER_STAGE_CHANGE,
        self::TRIGGER_APPOINTMENT_CONFIRMED,
    ];

    const ACTION_SEND_EMAIL    = 'send_email';
    const ACTION_CREATE_TASK   = 'create_task';
    const ACTION_UPDATE_FIELD  = 'update_field';

    const ACTIONS = [
        self::ACTION_SEND_EMAIL,
        self::ACTION_CREATE_TASK,
        self::ACTION_UPDATE_FIELD,
    ];

    protected $fillable = [
        'name',
        'trigger_event',
        'conditions',
        'action_type',
        'action_config',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'conditions'    => 'array',
            'action_config' => 'array',
            'is_active'     => 'boolean',
        ];
    }

    // -------------------------------------------------------------------------
    // Query scopes
    // -------------------------------------------------------------------------

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeForTrigger(Builder $query, string $trigger): Builder
    {
        return $query->where('trigger_event', $trigger);
    }
}

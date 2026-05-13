<?php

namespace App\Listeners;

use App\Events\LeadStageChanged;
use App\Models\AutomationRule;
use App\Services\RuleEngine;

class ProcessLeadStageChangedRules
{
    public function __construct(private readonly RuleEngine $engine) {}

    public function handle(LeadStageChanged $event): void
    {
        // Merge stage info into a context object the engine can inspect
        $lead = $event->lead;
        $lead->setRelation('_stageContext', null); // no-op; we pass extra via dynamic props

        $this->engine->processWithContext(
            AutomationRule::TRIGGER_STAGE_CHANGE,
            $lead,
            ['from_stage' => $event->fromStage, 'to_stage' => $event->toStage]
        );
    }
}

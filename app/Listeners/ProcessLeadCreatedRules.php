<?php

namespace App\Listeners;

use App\Events\LeadCreated;
use App\Models\AutomationRule;
use App\Services\RuleEngine;

class ProcessLeadCreatedRules
{
    public function __construct(private readonly RuleEngine $engine) {}

    public function handle(LeadCreated $event): void
    {
        $this->engine->process(AutomationRule::TRIGGER_LEAD_CREATED, $event->lead);
    }
}

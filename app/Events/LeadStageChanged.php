<?php

namespace App\Events;

use App\Models\Lead;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class LeadStageChanged
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly Lead   $lead,
        public readonly string $fromStage,
        public readonly string $toStage,
    ) {}
}

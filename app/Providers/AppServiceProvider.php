<?php

namespace App\Providers;

use App\Events\DocumentUploaded;
use App\Events\LeadCreated;
use App\Events\LeadStageChanged;
use App\Listeners\ProcessLeadCreatedRules;
use App\Listeners\ProcessLeadStageChangedRules;
use App\Listeners\UpdateChecklistOnDocumentUpload;
use App\Services\RuleEngine;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(RuleEngine::class);
    }

    public function boot(): void
    {
        Event::listen(DocumentUploaded::class,  UpdateChecklistOnDocumentUpload::class);
        Event::listen(LeadCreated::class,        ProcessLeadCreatedRules::class);
        Event::listen(LeadStageChanged::class,   ProcessLeadStageChangedRules::class);
    }
}

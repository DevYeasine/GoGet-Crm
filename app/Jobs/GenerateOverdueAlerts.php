<?php

namespace App\Jobs;

use App\Models\ComplianceAlert;
use App\Models\FilingPipeline;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class GenerateOverdueAlerts implements ShouldQueue
{
    use Queueable;

    public int $tries   = 3;
    public int $timeout = 120;

    public function handle(): void
    {
        FilingPipeline::with('client')
            ->whereNotNull('due_date')
            ->whereNotIn('current_stage', FilingPipeline::TERMINAL_STAGES)
            ->where('due_date', '<', now()->toDateString())
            ->whereNull('deleted_at')
            ->whereDoesntHave('complianceAlerts', function ($q) {
                $q->where('type', ComplianceAlert::TYPE_OVERDUE)
                  ->whereIn('status', ComplianceAlert::OPEN_STATUSES);
            })
            ->each(function (FilingPipeline $filing) {
                $this->processOverdue($filing);
            });
    }

    private function processOverdue(FilingPipeline $filing): void
    {
        $daysOverdue = (int) $filing->due_date->diffInDays(now());

        $severity = match (true) {
            $daysOverdue >= 30 => ComplianceAlert::SEVERITY_CRITICAL,
            $daysOverdue >= 7  => ComplianceAlert::SEVERITY_HIGH,
            default            => ComplianceAlert::SEVERITY_MEDIUM,
        };

        try {
            ComplianceAlert::create([
                'client_id'          => $filing->client_id,
                'filing_pipeline_id' => $filing->id,
                'type'               => ComplianceAlert::TYPE_OVERDUE,
                'severity'           => $severity,
                'title'              => "Overdue {$daysOverdue} day(s): {$filing->filing_type} filing",
                'description'        => "{$filing->filing_type} filing was due on "
                    . $filing->due_date->toDateString()
                    . " ({$daysOverdue} day(s) ago) and is currently in stage: '{$filing->current_stage}'.",
                'due_date'           => $filing->due_date,
                'status'             => ComplianceAlert::STATUS_ACTIVE,
                'triggered_by'       => self::class,
            ]);
        } catch (\Throwable $e) {
            Log::error('GenerateOverdueAlerts failed for filing ' . $filing->id, [
                'error' => $e->getMessage(),
            ]);
        }
    }
}

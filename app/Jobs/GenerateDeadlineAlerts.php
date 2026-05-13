<?php

namespace App\Jobs;

use App\Models\ComplianceAlert;
use App\Models\FilingPipeline;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class GenerateDeadlineAlerts implements ShouldQueue
{
    use Queueable;

    public int $tries   = 3;
    public int $timeout = 120;

    public function handle(): void
    {
        // Filings due within 7 days that have no open approaching_deadline alert yet
        FilingPipeline::with('client')
            ->dueSoon(7)
            ->whereDoesntHave('complianceAlerts', function ($q) {
                $q->where('type', ComplianceAlert::TYPE_APPROACHING_DEADLINE)
                  ->whereIn('status', ComplianceAlert::OPEN_STATUSES);
            })
            ->each(function (FilingPipeline $filing) {
                $this->processDeadline($filing);
            });
    }

    private function processDeadline(FilingPipeline $filing): void
    {
        $daysLeft = (int) now()->diffInDays($filing->due_date, false);

        $severity = match (true) {
            $daysLeft <= 1 => ComplianceAlert::SEVERITY_CRITICAL,
            $daysLeft <= 3 => ComplianceAlert::SEVERITY_HIGH,
            default        => ComplianceAlert::SEVERITY_MEDIUM,
        };

        try {
            ComplianceAlert::create([
                'client_id'          => $filing->client_id,
                'filing_pipeline_id' => $filing->id,
                'type'               => ComplianceAlert::TYPE_APPROACHING_DEADLINE,
                'severity'           => $severity,
                'title'              => "Deadline in {$daysLeft} day(s): {$filing->filing_type} filing",
                'description'        => "{$filing->filing_type} filing (stage: {$filing->current_stage}) is due on "
                    . $filing->due_date->toDateString() . " — {$daysLeft} day(s) remaining.",
                'due_date'           => $filing->due_date,
                'status'             => ComplianceAlert::STATUS_ACTIVE,
                'triggered_by'       => self::class,
            ]);
        } catch (\Throwable $e) {
            Log::error('GenerateDeadlineAlerts failed for filing ' . $filing->id, [
                'error' => $e->getMessage(),
            ]);
        }
    }
}

<?php

namespace App\Jobs;

use App\Models\Client;
use App\Models\ComplianceAlert;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class GenerateMissingInfoAlerts implements ShouldQueue
{
    use Queueable;

    public int $tries   = 3;
    public int $timeout = 120;

    /**
     * Nullable compliance-relevant fields whose absence warrants an alert.
     * Excludes encrypted fields (safe_*) and optional fields like operating_name.
     */
    private const REQUIRED_FIELDS = [
        'address',
        'city',
        'province',
        'postal_code',
    ];

    public function handle(): void
    {
        // Fetch active clients that are missing at least one required field
        Client::whereNull('deleted_at')
            ->where(function ($q) {
                foreach (self::REQUIRED_FIELDS as $field) {
                    $q->orWhereNull($field);
                }
            })
            ->each(function (Client $client) {
                $this->processClient($client);
            });
    }

    private function processClient(Client $client): void
    {
        $missing = array_filter(
            self::REQUIRED_FIELDS,
            fn ($f) => blank($client->$f)
        );

        if (empty($missing)) {
            return;
        }

        // Skip if an open alert of this type already exists — avoid duplicates
        $alreadyOpen = ComplianceAlert::where('client_id', $client->id)
            ->where('type', ComplianceAlert::TYPE_MISSING_INFO)
            ->whereIn('status', ComplianceAlert::OPEN_STATUSES)
            ->exists();

        if ($alreadyOpen) {
            return;
        }

        try {
            ComplianceAlert::create([
                'client_id'   => $client->id,
                'type'        => ComplianceAlert::TYPE_MISSING_INFO,
                'severity'    => ComplianceAlert::SEVERITY_MEDIUM,
                'title'       => "Incomplete profile: {$client->legal_name}",
                'description' => 'The following required fields are missing: ' . implode(', ', $missing) . '.',
                'status'      => ComplianceAlert::STATUS_ACTIVE,
                'triggered_by'=> self::class,
            ]);
        } catch (\Throwable $e) {
            Log::error('GenerateMissingInfoAlerts failed for client ' . $client->id, [
                'error' => $e->getMessage(),
            ]);
        }
    }
}

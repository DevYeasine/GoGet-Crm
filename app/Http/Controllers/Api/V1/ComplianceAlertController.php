<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ComplianceAlert\AcknowledgeAlertRequest;
use App\Http\Requests\Api\V1\ComplianceAlert\ListComplianceAlertRequest;
use App\Http\Requests\Api\V1\ComplianceAlert\ResolveAlertRequest;
use App\Http\Requests\Api\V1\ComplianceAlert\StoreComplianceAlertRequest;
use App\Http\Resources\Api\V1\ComplianceAlertResource;
use App\Models\ComplianceAlert;
use Illuminate\Http\JsonResponse;

/**
 * @group Compliance Alerts
 *
 * System-generated and manual compliance alerts for clients and filings.
 * Alerts are auto-created by three daily background jobs: missing_info, approaching_deadline, overdue.
 * Admin role required to create or delete alerts manually.
 */
class ComplianceAlertController extends Controller
{
    /**
     * List Compliance Alerts
     *
     * Filter by client, severity (low/medium/high/critical), status (active/acknowledged/resolved/dismissed), or type.
     *
     * @response 200 {"success":true,"message":"Compliance alerts retrieved successfully","data":[{"id":"01hx...","client_id":"01hx...","type":"approaching_deadline","severity":"high","status":"active","description":"Filing due in 3 days.","filing_pipeline_id":"01hx...","created_at":"2026-05-13T07:05:00+00:00"}],"meta":{"current_page":1,"last_page":1,"per_page":20,"total":5,"from":1,"to":5},"links":{}}
     */
    public function index(ListComplianceAlertRequest $request): JsonResponse
    {
        $alerts = ComplianceAlert::with('client', 'filingPipeline')
            ->filterByClient($request->client_id)
            ->filterBySeverity($request->severity)
            ->filterByStatus($request->status)
            ->filterByType($request->type)
            ->when($request->filled('filing_pipeline_id'),
                fn ($q) => $q->where('filing_pipeline_id', $request->filing_pipeline_id)
            )
            ->paginate($request->integer('per_page', 20));

        return ApiResponse::paginated(
            $alerts->through(fn ($a) => new ComplianceAlertResource($a)),
            'Compliance alerts retrieved successfully'
        );
    }

    /**
     * Create Alert (Admin)
     *
     * Manually create a compliance alert. Requires `admin` role.
     * System-generated alerts (missing_info, approaching_deadline, overdue) are created by background jobs.
     *
     * @response 201 {"success":true,"message":"Compliance alert created successfully","data":{"id":"01hx...","type":"manual","severity":"medium","status":"active","description":"Client missing province field.","client_id":"01hx..."}}
     * @response 403 {"success":false,"message":"You do not have permission to access this resource."}
     */
    public function store(StoreComplianceAlertRequest $request): JsonResponse
    {
        $alert = ComplianceAlert::create([
            ...$request->validated(),
            'type'         => ComplianceAlert::TYPE_MANUAL,
            'status'       => ComplianceAlert::STATUS_ACTIVE,
            'triggered_by' => 'manual:user:' . auth()->id(),
        ]);

        $alert->load('client', 'filingPipeline');

        return ApiResponse::created(new ComplianceAlertResource($alert), 'Compliance alert created successfully');
    }

    /**
     * Acknowledge Alert
     *
     * Moves an `active` alert to `acknowledged`. Records the acknowledging user and timestamp.
     *
     * @urlParam alert string required The alert's UUID. Example: 01hx8f3k2m...
     * @response 200 {"success":true,"message":"Alert acknowledged successfully","data":{"id":"01hx...","status":"acknowledged","acknowledged_by":"01hx...","acknowledged_at":"2026-05-13T10:00:00+00:00"}}
     * @response 422 {"success":false,"message":"Alert cannot be acknowledged — current status is 'resolved'."}
     */
    public function acknowledge(AcknowledgeAlertRequest $request, string $id): JsonResponse
    {
        $alert = ComplianceAlert::findOrFail($id);

        if ($alert->status !== ComplianceAlert::STATUS_ACTIVE) {
            return ApiResponse::error(
                "Alert cannot be acknowledged — current status is '{$alert->status}'.",
                [],
                422
            );
        }

        $alert->update([
            'status'          => ComplianceAlert::STATUS_ACKNOWLEDGED,
            'acknowledged_by' => auth()->id(),
            'acknowledged_at' => now(),
        ]);

        if ($request->filled('notes')) {
            $alert->update(['description' => $alert->description . "\n\nAcknowledgement note: " . $request->notes]);
        }

        $alert->load('acknowledgedBy');

        return ApiResponse::success(new ComplianceAlertResource($alert), 'Alert acknowledged successfully');
    }

    /**
     * Resolve Alert
     *
     * Marks an alert as `resolved`. Requires a `resolution_notes` field explaining how the issue was addressed.
     *
     * @urlParam alert string required The alert's UUID. Example: 01hx8f3k2m...
     * @response 200 {"success":true,"message":"Alert resolved successfully","data":{"id":"01hx...","status":"resolved","resolved_by":"01hx...","resolved_at":"2026-05-13T10:00:00+00:00","resolution_notes":"Filed via CRA portal."}}
     * @response 422 {"success":false,"message":"Alert is already 'resolved' and cannot be resolved again."}
     */
    public function resolve(ResolveAlertRequest $request, string $id): JsonResponse
    {
        $alert = ComplianceAlert::findOrFail($id);

        if (in_array($alert->status, [ComplianceAlert::STATUS_RESOLVED, ComplianceAlert::STATUS_DISMISSED], true)) {
            return ApiResponse::error(
                "Alert is already '{$alert->status}' and cannot be resolved again.",
                [],
                422
            );
        }

        $alert->update([
            'status'           => ComplianceAlert::STATUS_RESOLVED,
            'resolved_by'      => auth()->id(),
            'resolved_at'      => now(),
            'resolution_notes' => $request->resolution_notes,
        ]);

        $alert->load('resolvedBy');

        return ApiResponse::success(new ComplianceAlertResource($alert), 'Alert resolved successfully');
    }

    /**
     * Client Compliance Summary
     *
     * Returns an aggregated summary of all compliance alerts for a client grouped by severity and status.
     *
     * @urlParam client string required The client's UUID. Example: 01hx8f3k2m...
     * @response 200 {"success":true,"message":"Compliance summary retrieved successfully","data":{"client_id":"01hx...","total":7,"by_severity":{"low":1,"medium":3,"high":2,"critical":1},"by_status":{"active":4,"acknowledged":2,"resolved":1,"dismissed":0},"active_critical":1,"latest_alerts":[{"id":"01hx...","type":"overdue","severity":"critical","status":"active"}]}}
     */
    public function clientSummary(string $clientId): JsonResponse
    {
        $alerts = ComplianceAlert::where('client_id', $clientId)->get();

        $bySeverity = collect(ComplianceAlert::SEVERITIES)
            ->mapWithKeys(fn ($s) => [$s => $alerts->where('severity', $s)->count()])
            ->all();

        $byStatus = collect(ComplianceAlert::STATUSES)
            ->mapWithKeys(fn ($s) => [$s => $alerts->where('status', $s)->count()])
            ->all();

        $activeCritical = $alerts
            ->where('severity', ComplianceAlert::SEVERITY_CRITICAL)
            ->where('status', ComplianceAlert::STATUS_ACTIVE)
            ->count();

        $latestActive = $alerts
            ->whereIn('status', ComplianceAlert::OPEN_STATUSES)
            ->sortByDesc('created_at')
            ->take(5)
            ->values();

        return ApiResponse::success([
            'client_id'       => $clientId,
            'total'           => $alerts->count(),
            'by_severity'     => $bySeverity,
            'by_status'       => $byStatus,
            'active_critical' => $activeCritical,
            'latest_alerts'   => ComplianceAlertResource::collection($latestActive),
        ], 'Compliance summary retrieved successfully');
    }

    /**
     * Delete Alert (Admin)
     *
     * Hard-deletes a compliance alert. Requires `admin` role.
     *
     * @urlParam alert string required The alert's UUID. Example: 01hx8f3k2m...
     * @response 200 {"success":true,"message":"Compliance alert deleted successfully","data":null}
     * @response 403 {"success":false,"message":"You do not have permission to access this resource."}
     */
    public function destroy(string $id): JsonResponse
    {
        $alert = ComplianceAlert::findOrFail($id);
        $alert->delete();

        return ApiResponse::success(null, 'Compliance alert deleted successfully');
    }
}

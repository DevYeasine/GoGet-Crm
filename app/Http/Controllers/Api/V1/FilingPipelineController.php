<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\FilingPipeline\ListFilingPipelineRequest;
use App\Http\Requests\Api\V1\FilingPipeline\ManagerApprovalRequest;
use App\Http\Requests\Api\V1\FilingPipeline\MoveStageRequest;
use App\Http\Requests\Api\V1\FilingPipeline\StoreFilingPipelineRequest;
use App\Http\Resources\Api\V1\FilingPipelineResource;
use App\Models\FilingPipeline;
use Illuminate\Http\JsonResponse;

/**
 * @group Filing Pipelines
 *
 * Track tax/compliance filing workflows through a defined stage transition map.
 * Each stage change is validated against allowed transitions, appended to `stage_history`,
 * and auto-logged as a `filing_stage_change` activity.
 *
 * Stage order: Not Started → In Progress → Document Collection → Under Review →
 *              Manager Approval → Filed → Completed (terminal) / Rejected (terminal).
 */
class FilingPipelineController extends Controller
{
    /**
     * List Filing Pipelines
     *
     * @queryParam due_soon boolean optional When true, returns only filings due within 7 days. Example: true
     * @response 200 {"success":true,"message":"Filing pipelines retrieved successfully","data":[{"id":"01hx...","client_id":"01hx...","filing_type":"T2","current_stage":"In Progress","due_date":"2026-06-15","is_due_soon":false,"allowed_transitions":["Document Collection","Rejected"],"manager_approved":false,"filed_date":null}],"meta":{"current_page":1,"last_page":1,"per_page":20,"total":4,"from":1,"to":4},"links":{}}
     */
    public function index(ListFilingPipelineRequest $request): JsonResponse
    {
        $filings = FilingPipeline::with('client', 'approver')
            ->filterByClient($request->client_id)
            ->filterByFilingType($request->filing_type)
            ->filterByStage($request->current_stage)
            ->when($request->boolean('due_soon'), fn ($q) => $q->dueSoon())
            ->paginate($request->integer('per_page', 20));

        return ApiResponse::paginated(
            $filings->through(fn ($f) => new FilingPipelineResource($f)),
            'Filing pipelines retrieved successfully'
        );
    }

    /**
     * Create Filing Pipeline
     *
     * Creates a new filing pipeline at stage `Not Started`. Initialises `stage_history` with the creation entry.
     *
     * @response 201 {"success":true,"message":"Filing pipeline created successfully","data":{"id":"01hx...","client_id":"01hx...","filing_type":"T2","current_stage":"Not Started","due_date":"2026-06-15","stage_history":[{"stage":"Not Started","changed_at":"2026-05-13T10:00:00.000Z","changed_by":"01hx...","notes":"Filing pipeline created."}],"allowed_transitions":["In Progress","Rejected"]}}
     */
    public function store(StoreFilingPipelineRequest $request): JsonResponse
    {
        $filing = FilingPipeline::create([
            ...$request->validated(),
            'current_stage' => FilingPipeline::STAGE_NOT_STARTED,
            'stage_history' => [[
                'stage'      => FilingPipeline::STAGE_NOT_STARTED,
                'changed_at' => now()->toISOString(),
                'changed_by' => auth()->id(),
                'notes'      => 'Filing pipeline created.',
            ]],
        ]);

        $filing->load('client', 'approver');

        return ApiResponse::created(new FilingPipelineResource($filing), 'Filing pipeline created successfully');
    }

    /**
     * Get Filing Pipeline
     *
     * @urlParam filing string required The filing pipeline's UUID. Example: 01hx8f3k2m...
     * @response 200 {"success":true,"message":"Operation successful","data":{"id":"01hx...","filing_type":"T2","current_stage":"Document Collection","allowed_transitions":["Under Review","Rejected"],"is_due_soon":true,"stage_history":[{"stage":"Not Started","changed_at":"2026-05-01T00:00:00.000Z"},{"stage":"In Progress","changed_at":"2026-05-05T00:00:00.000Z"},{"stage":"Document Collection","changed_at":"2026-05-10T00:00:00.000Z"}]}}
     */
    public function show(string $id): JsonResponse
    {
        $filing = FilingPipeline::with('client', 'approver')->findOrFail($id);

        return ApiResponse::success(new FilingPipelineResource($filing));
    }

    /**
     * Move Stage
     *
     * Transitions the filing to a new stage. The transition must be valid per the allowed map.
     * Returns 422 with `allowed_transitions` if the target stage is invalid.
     * Optionally includes a `compliance_alert` object if the filing is due within 7 days.
     *
     * @urlParam filing string required The filing pipeline's UUID. Example: 01hx8f3k2m...
     * @bodyParam target_stage string required Target stage name. Example: Under Review
     * @bodyParam notes string optional Note appended to stage_history. Example: All documents received.
     * @bodyParam rejection_reason string required_if:target_stage,Rejected Reason for rejection. Example: Missing T4 slips.
     * @response 200 {"success":true,"message":"Stage moved to 'Under Review' successfully","data":{"filing":{"id":"01hx...","current_stage":"Under Review","allowed_transitions":["Manager Approval","Rejected"]}}}
     * @response 422 {"success":false,"message":"Cannot transition from 'Not Started' to 'Completed'.","errors":{"allowed_transitions":["In Progress","Rejected"]}}
     */
    public function moveStage(MoveStageRequest $request, string $id): JsonResponse
    {
        $filing      = FilingPipeline::findOrFail($id);
        $targetStage = $request->target_stage;
        $allowed     = FilingPipeline::STAGE_TRANSITIONS[$filing->current_stage] ?? [];

        if (! in_array($targetStage, $allowed, true)) {
            return ApiResponse::error(
                "Cannot transition from '{$filing->current_stage}' to '{$targetStage}'.",
                ['allowed_transitions' => $allowed],
                422
            );
        }

        // Append history entry BEFORE update so model event fires correctly
        $filing->appendStageHistory($targetStage, $request->notes);

        $updatePayload = [
            'current_stage' => $targetStage,
            'stage_history' => $filing->stage_history,
        ];

        // Auto-set filed_date when reaching Filed
        if ($targetStage === FilingPipeline::STAGE_FILED && ! $filing->filed_date) {
            $updatePayload['filed_date'] = now()->toDateString();
        }

        // Capture rejection reason; clear it when restarting from Rejected
        if ($targetStage === FilingPipeline::STAGE_REJECTED) {
            $updatePayload['rejection_reason']  = $request->rejection_reason;
            $updatePayload['manager_approved']  = false;
            $updatePayload['manager_approved_at'] = null;
            $updatePayload['manager_approved_by'] = null;
        }

        if ($filing->current_stage === FilingPipeline::STAGE_REJECTED
            && $targetStage === FilingPipeline::STAGE_NOT_STARTED
        ) {
            $updatePayload['rejection_reason'] = null;
        }

        $filing->update($updatePayload);
        // boot() updated event fires here → Activity::TYPE_FILING_STAGE_CHANGE logged

        $filing->load('client', 'approver');

        $responseData = ['filing' => new FilingPipelineResource($filing)];

        // Compliance alert hook — ready for the Compliance module to consume
        if ($filing->isDueSoon()) {
            $responseData['compliance_alert'] = [
                'type'     => 'due_soon',
                'message'  => "Filing due on {$filing->due_date->toDateString()} — within 7 days.",
                'due_date' => $filing->due_date->toDateString(),
            ];
        }

        return ApiResponse::success($responseData, "Stage moved to '{$targetStage}' successfully");
    }

    /**
     * Manager Approval
     *
     * Sets or revokes manager approval on a filing in the `Manager Approval` stage.
     * Only callable when `current_stage = Manager Approval`.
     *
     * @urlParam filing string required The filing pipeline's UUID. Example: 01hx8f3k2m...
     * @bodyParam approved boolean required Whether to approve. Example: true
     * @bodyParam notes string optional Note appended to stage_history.
     * @response 200 {"success":true,"message":"Filing approved by manager.","data":{"id":"01hx...","manager_approved":true,"manager_approved_at":"2026-05-13T10:00:00+00:00","manager_approved_by":"01hx..."}}
     * @response 422 {"success":false,"message":"Manager approval can only be set when the filing is in the Manager Approval stage."}
     */
    public function managerApproval(ManagerApprovalRequest $request, string $id): JsonResponse
    {
        $filing = FilingPipeline::findOrFail($id);

        if ($filing->current_stage !== FilingPipeline::STAGE_MANAGER_APPROVAL) {
            return ApiResponse::error(
                'Manager approval can only be set when the filing is in the Manager Approval stage.',
                ['current_stage' => $filing->current_stage],
                422
            );
        }

        $approved = $request->boolean('approved');

        $filing->update([
            'manager_approved'    => $approved,
            'manager_approved_at' => $approved ? now() : null,
            'manager_approved_by' => $approved ? auth()->id() : null,
        ]);

        if ($request->notes) {
            $filing->appendStageHistory($filing->current_stage, "Manager approval: " . ($approved ? 'Approved' : 'Revoked') . ". {$request->notes}");
            $filing->save();
        }

        $filing->load('client', 'approver');

        return ApiResponse::success(
            new FilingPipelineResource($filing),
            $approved ? 'Filing approved by manager.' : 'Manager approval revoked.'
        );
    }

    /**
     * Client Filings
     *
     * Returns all filing pipelines for a specific client.
     *
     * @urlParam client string required The client's UUID. Example: 01hx8f3k2m...
     * @response 200 {"success":true,"message":"Client filings retrieved successfully","data":[{"id":"01hx...","filing_type":"T2","current_stage":"Filed","filed_date":"2026-05-01"}],"meta":{"current_page":1,"last_page":1,"per_page":20,"total":2,"from":1,"to":2},"links":{}}
     */
    public function clientFilings(ListFilingPipelineRequest $request, string $clientId): JsonResponse
    {
        $filings = FilingPipeline::with('client', 'approver')
            ->where('client_id', $clientId)
            ->filterByFilingType($request->filing_type)
            ->filterByStage($request->current_stage)
            ->when($request->boolean('due_soon'), fn ($q) => $q->dueSoon())
            ->paginate($request->integer('per_page', 20));

        return ApiResponse::paginated(
            $filings->through(fn ($f) => new FilingPipelineResource($f)),
            'Client filings retrieved successfully'
        );
    }

    /**
     * Delete Filing Pipeline
     *
     * Soft-deletes the filing pipeline.
     *
     * @urlParam filing string required The filing pipeline's UUID. Example: 01hx8f3k2m...
     * @response 200 {"success":true,"message":"Filing pipeline deleted successfully","data":null}
     */
    public function destroy(string $id): JsonResponse
    {
        $filing = FilingPipeline::findOrFail($id);
        $filing->delete();

        return ApiResponse::success(null, 'Filing pipeline deleted successfully');
    }
}

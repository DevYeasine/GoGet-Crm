<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Document\UpdateChecklistRequest;
use App\Http\Resources\Api\V1\DocumentChecklistResource;
use App\Models\DocumentChecklist;
use App\Models\FilingPipeline;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @group Document Checklists
 *
 * Manage per-filing document checklists. Items are ordered by `sort_order`.
 * When a document is uploaded with a matching `document_type`, the listener
 * `UpdateChecklistOnDocumentUpload` automatically marks the checklist item as `is_received = true`.
 */
class DocumentChecklistController extends Controller
{
    /**
     * Get Checklist for Filing
     *
     * Returns all checklist items for the filing, ordered by `sort_order`, plus a completion summary.
     *
     * @urlParam filing string required The filing pipeline's UUID. Example: 01hx8f3k2m...
     * @response 200 {"success":true,"message":"Operation successful","data":{"items":[{"id":"01hx...","item_name":"T4","required":true,"is_received":true,"received_document_id":"01hx...","sort_order":1},{"id":"01hx...","item_name":"T5","required":true,"is_received":false,"sort_order":2}],"completion":{"filing_pipeline_id":"01hx...","total_items":5,"required_items":4,"received_required":2,"pending_required":2,"percentage":50.0,"is_complete":false}}}
     */
    public function index(string $filingId): JsonResponse
    {
        $filing = FilingPipeline::find($filingId);

        if (! $filing) {
            return ApiResponse::notFound('Filing pipeline not found.');
        }

        $items = DocumentChecklist::where('filing_pipeline_id', $filingId)
            ->with('receivedDocument')
            ->orderBy('sort_order')
            ->get();

        return ApiResponse::success([
            'items'      => DocumentChecklistResource::collection($items),
            'completion' => DocumentChecklist::completionFor($filingId),
        ]);
    }

    /**
     * Add Checklist Item
     *
     * Adds a new document requirement to the filing checklist. Item names must be unique per filing.
     *
     * @urlParam filing string required The filing pipeline's UUID. Example: 01hx8f3k2m...
     * @response 201 {"success":true,"message":"Checklist item created.","data":{"id":"01hx...","item_name":"T4","required":true,"is_received":false,"sort_order":3}}
     * @response 409 {"success":false,"message":"A checklist item with this name already exists for the pipeline."}
     */
    public function store(Request $request, string $filingId): JsonResponse
    {
        $filing = FilingPipeline::find($filingId);

        if (! $filing) {
            return ApiResponse::notFound('Filing pipeline not found.');
        }

        $validated = $request->validate([
            'item_name'  => ['required', 'string', 'max:255'],
            'required'   => ['sometimes', 'boolean'],
            'notes'      => ['sometimes', 'nullable', 'string', 'max:1000'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:65535'],
        ]);

        $exists = DocumentChecklist::where('filing_pipeline_id', $filingId)
            ->where('item_name', $validated['item_name'])
            ->exists();

        if ($exists) {
            return ApiResponse::error('A checklist item with this name already exists for the pipeline.', 409);
        }

        $item = DocumentChecklist::create(array_merge($validated, [
            'filing_pipeline_id' => $filingId,
        ]));

        return ApiResponse::created(new DocumentChecklistResource($item), 'Checklist item created.');
    }

    /**
     * Update Checklist Item
     *
     * @urlParam filing string required The filing pipeline's UUID. Example: 01hx8f3k2m...
     * @urlParam item string required The checklist item's UUID. Example: 01hx8f3k2m...
     * @response 200 {"success":true,"message":"Checklist item updated.","data":{"id":"01hx...","item_name":"T4","is_received":true,"received_document_id":"01hx..."}}
     */
    public function update(UpdateChecklistRequest $request, string $filingId, string $itemId): JsonResponse
    {
        $item = DocumentChecklist::where('filing_pipeline_id', $filingId)->find($itemId);

        if (! $item) {
            return ApiResponse::notFound('Checklist item not found.');
        }

        $data = $request->validated();

        // If renaming, check uniqueness
        if (isset($data['item_name']) && $data['item_name'] !== $item->item_name) {
            $exists = DocumentChecklist::where('filing_pipeline_id', $filingId)
                ->where('item_name', $data['item_name'])
                ->exists();

            if ($exists) {
                return ApiResponse::error('A checklist item with this name already exists for the pipeline.', 409);
            }
        }

        $item->update($data);

        return ApiResponse::success(new DocumentChecklistResource($item->load('receivedDocument')), 'Checklist item updated.');
    }

    /**
     * Delete Checklist Item
     *
     * @urlParam filing string required The filing pipeline's UUID. Example: 01hx8f3k2m...
     * @urlParam item string required The checklist item's UUID. Example: 01hx8f3k2m...
     * @response 200 {"success":true,"message":"Checklist item deleted.","data":null}
     */
    public function destroy(string $filingId, string $itemId): JsonResponse
    {
        $item = DocumentChecklist::where('filing_pipeline_id', $filingId)->find($itemId);

        if (! $item) {
            return ApiResponse::notFound('Checklist item not found.');
        }

        $item->delete();

        return ApiResponse::success(null, 'Checklist item deleted.');
    }

    /**
     * Get Completion Summary
     *
     * Returns only the completion statistics without the full item list.
     *
     * @urlParam filing string required The filing pipeline's UUID. Example: 01hx8f3k2m...
     * @response 200 {"success":true,"message":"Operation successful","data":{"filing_pipeline_id":"01hx...","total_items":5,"required_items":4,"received_required":4,"pending_required":0,"percentage":100.0,"is_complete":true}}
     */
    public function completion(string $filingId): JsonResponse
    {
        $filing = FilingPipeline::find($filingId);

        if (! $filing) {
            return ApiResponse::notFound('Filing pipeline not found.');
        }

        return ApiResponse::success(DocumentChecklist::completionFor($filingId));
    }
}

<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Lead\AddNoteRequest;
use App\Http\Requests\Api\V1\Lead\ConvertLeadRequest;
use App\Http\Requests\Api\V1\Lead\ListLeadRequest;
use App\Http\Requests\Api\V1\Lead\StoreLeadRequest;
use App\Http\Requests\Api\V1\Lead\UpdateLeadRequest;
use App\Http\Resources\Api\V1\ActivityResource;
use App\Http\Resources\Api\V1\LeadResource;
use App\Models\Activity;
use App\Models\Client;
use App\Models\Lead;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/**
 * @group Leads
 *
 * Manage sales leads through a 7-stage pipeline: New → Contacted → Qualified → Proposal → Negotiation → Closed Won/Lost.
 * Stage changes are automatically logged to the Activity Log. Leads can be converted to Clients.
 */
class LeadController extends Controller
{
    /**
     * List Leads
     *
     * Returns a paginated list of leads. Supports filtering by stage, assigned user, pipeline type, and full-text search.
     *
     * @response 200 {"success":true,"message":"Leads retrieved successfully","data":[{"id":"01hx...","name":"Acme Corp","email":"contact@acme.com","phone":"+1-555-0100","company_name":"Acme Inc","stage":"Qualified","probability":60,"pipeline_type":"tax","assigned_to":"01hx...","source":"referral","notes":null,"converted_to_client_id":null,"created_at":"2026-05-13T10:00:00+00:00"}],"meta":{"current_page":1,"last_page":2,"per_page":20,"total":35,"from":1,"to":20},"links":{}}
     */
    public function index(ListLeadRequest $request): JsonResponse
    {
        $leads = Lead::with('assignedUser')
            ->filterByStage($request->stage)
            ->filterByAssignedTo($request->assigned_to)
            ->filterByPipelineType($request->pipeline_type)
            ->search($request->search)
            ->paginate($request->integer('per_page', 20));

        return ApiResponse::paginated(
            $leads->through(fn ($lead) => new LeadResource($lead)),
            'Leads retrieved successfully'
        );
    }

    /**
     * Create Lead
     *
     * Creates a new lead. Automatically logs a `lead_created` activity and triggers any matching automation rules.
     *
     * @response 201 {"success":true,"message":"Lead created successfully","data":{"id":"01hx...","name":"Acme Corp","email":"contact@acme.com","stage":"New","probability":20,"pipeline_type":"tax","assigned_to":"01hx...","created_at":"2026-05-13T10:00:00+00:00"}}
     * @response 422 {"success":false,"message":"Validation failed","errors":{"email":["The email field is required."]}}
     */
    public function store(StoreLeadRequest $request): JsonResponse
    {
        $data = $request->validated();

        // Normalise: contact_name is the frontend field; name is the DB column
        if (empty($data['name']) && !empty($data['contact_name'])) {
            $data['name'] = $data['contact_name'];
        }
        // Normalise: lead_source → source
        if (empty($data['source']) && !empty($data['lead_source'])) {
            $data['source'] = $data['lead_source'];
        }
        // Default stage if not provided or invalid
        if (empty($data['stage'])) {
            $data['stage'] = 'New Lead';
        }

        $lead = Lead::create($data);
        $lead->load('assignedUser');

        return ApiResponse::created(new LeadResource($lead), 'Lead created successfully');
    }

    /**
     * Get Lead
     *
     * @urlParam lead string required The lead's UUID. Example: 01hx8f3k2m...
     * @response 200 {"success":true,"message":"Operation successful","data":{"id":"01hx...","name":"Acme Corp","email":"contact@acme.com","stage":"Qualified","probability":60,"converted_to_client_id":null,"created_at":"2026-05-13T10:00:00+00:00"}}
     * @response 404 {"success":false,"message":"No query results for model [App\\Models\\Lead]"}
     */
    public function show(string $id): JsonResponse
    {
        $lead = Lead::with('assignedUser', 'convertedClient')->findOrFail($id);

        return ApiResponse::success(new LeadResource($lead));
    }

    /**
     * Update Lead
     *
     * Update lead fields. Stage changes are automatically logged and trigger automation rules.
     *
     * @urlParam lead string required The lead's UUID. Example: 01hx8f3k2m...
     * @response 200 {"success":true,"message":"Lead updated successfully","data":{"id":"01hx...","stage":"Proposal","probability":70,"updated_at":"2026-05-13T11:00:00+00:00"}}
     */
    public function update(UpdateLeadRequest $request, string $id): JsonResponse
    {
        $lead = Lead::findOrFail($id);
        $lead->update($request->validated());
        // 'stage_change' activity is auto-logged via Lead::boot() updated event.
        $lead->load('assignedUser');

        return ApiResponse::success(new LeadResource($lead), 'Lead updated successfully');
    }

    /**
     * Convert Lead to Client
     *
     * Converts the lead to a Client record within a transaction. Sets stage to `Closed Won`,
     * links `converted_to_client_id`, and logs a `note` activity for the conversion milestone.
     *
     * @urlParam lead string required The lead's UUID. Example: 01hx8f3k2m...
     * @response 200 {"success":true,"message":"Lead converted to client successfully","data":{"id":"01hx...","stage":"Closed Won","converted_to_client_id":"01hx...","converted_client":{"id":"01hx...","name":"Acme Corp","email":"contact@acme.com"}}}
     * @response 422 {"success":false,"message":"This lead has already been converted to a client."}
     */
    public function convert(ConvertLeadRequest $request, string $id): JsonResponse
    {
        $lead = Lead::findOrFail($id);

        if ($lead->converted_to_client_id) {
            return ApiResponse::error('This lead has already been converted to a client.', [], 422);
        }

        DB::transaction(function () use ($lead, $request) {
            $displayName = $lead->contact_name ?? $lead->name ?? $lead->company_name ?? 'Unknown';
            $client = Client::create([
                'legal_name'           => $lead->company_name ?? $displayName,
                'primary_contact_name' => $displayName,
                'primary_email'        => $lead->email,
                'primary_phone'        => $lead->phone,
                'notes'                => $request->notes ?? $lead->notes,
                'status'               => 'Active',
                'client_type'          => 'Individual',
            ]);

            // Triggers updating/updated model events → auto-logs 'stage_change' activity.
            $lead->update([
                'stage'                  => 'Closed Leads',
                'converted_to_client_id' => $client->id,
            ]);

            // Log the conversion milestone (separate from the stage-change activity).
            Activity::create([
                'lead_id'     => $lead->id,
                'client_id'   => $client->id,
                'type'        => Activity::TYPE_NOTE,
                'description' => "Lead '{$lead->name}' was converted to client '{$client->legal_name}'.",
                'metadata'    => ['client_id' => $client->id, 'client_name' => $client->legal_name],
                'created_by'  => auth()->id(),
            ]);
        });

        $lead->refresh()->load('assignedUser', 'convertedClient');

        return ApiResponse::success(new LeadResource($lead), 'Lead converted to client successfully');
    }

    /**
     * Add Note to Lead
     *
     * Appends a free-text note as a `note` activity entry on the lead's timeline.
     *
     * @urlParam lead string required The lead's UUID. Example: 01hx8f3k2m...
     * @response 201 {"success":true,"message":"Note added successfully","data":{"id":"01hx...","type":"note","description":"Followed up by phone — interested in Q3 filing.","lead_id":"01hx...","created_at":"2026-05-13T10:00:00+00:00"}}
     */
    public function addNote(AddNoteRequest $request, string $id): JsonResponse
    {
        $lead = Lead::findOrFail($id);

        $activity = Activity::create([
            'lead_id'     => $lead->id,
            'type'        => Activity::TYPE_NOTE,
            'description' => $request->note,
            'created_by'  => auth()->id(),
        ]);

        $activity->load('creator');

        return ApiResponse::created(new ActivityResource($activity), 'Note added successfully');
    }

    /**
     * Delete Lead
     *
     * Soft-deletes the lead. The record is retained in the database and can be queried with `withTrashed()`.
     *
     * @urlParam lead string required The lead's UUID. Example: 01hx8f3k2m...
     * @response 200 {"success":true,"message":"Lead deleted successfully","data":null}
     * @response 404 {"success":false,"message":"No query results for model [App\\Models\\Lead]"}
     */
    public function destroy(string $id): JsonResponse
    {
        $lead = Lead::findOrFail($id);
        $lead->delete();

        return ApiResponse::success(null, 'Lead deleted successfully');
    }
}

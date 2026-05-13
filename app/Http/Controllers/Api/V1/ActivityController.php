<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Activity\ListActivityRequest;
use App\Http\Requests\Api\V1\Activity\StoreActivityRequest;
use App\Http\Resources\Api\V1\ActivityResource;
use App\Models\Activity;
use Illuminate\Http\JsonResponse;

/**
 * @group Activity Log
 *
 * Tracks all CRM interactions — lead/client stage changes, notes, appointments, and filings.
 * Activities are auto-created by model events; use POST /activities for manual entries.
 */
class ActivityController extends Controller
{
    /**
     * List Activities
     *
     * Returns a paginated list of all activity log entries. Filter by type, date range, or user.
     *
     * @queryParam type string[] optional Filter by activity type(s). Example: ["lead_created","stage_change"]
     * @queryParam from_date date optional Filter activities on or after this date. Example: 2026-01-01
     * @queryParam to_date date optional Filter activities on or before this date. Example: 2026-12-31
     * @queryParam user_id string optional Filter by creating user UUID.
     * @queryParam per_page int optional Items per page (1–100, default 20). Example: 20
     * @response 200 {"success":true,"message":"Activities retrieved successfully","data":[{"id":"01hx...","type":"lead_created","description":"Lead 'Acme Corp' was created.","lead_id":"01hx...","client_id":null,"from_stage":null,"to_stage":null,"metadata":null,"created_by":"01hx...","creator":{"id":"01hx...","name":"Jane Doe"},"created_at":"2026-05-13T10:00:00+00:00"}],"meta":{"current_page":1,"last_page":3,"per_page":20,"total":42,"from":1,"to":20},"links":{"first":"http://localhost:8000/api/v1/activities?page=1","last":"http://localhost:8000/api/v1/activities?page=3","prev":null,"next":"http://localhost:8000/api/v1/activities?page=2"}}
     */
    public function index(ListActivityRequest $request): JsonResponse
    {
        $query = Activity::with('creator');

        if ($request->filled('type')) {
            $query->whereIn('type', $request->type);
        }

        if ($request->filled('from_date')) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }

        if ($request->filled('user_id')) {
            $query->where('created_by', $request->user_id);
        }

        $perPage    = $request->integer('per_page', 20);
        $activities = $query->paginate($perPage);

        return ApiResponse::paginated(
            $activities->through(fn ($a) => new ActivityResource($a)),
            'Activities retrieved successfully'
        );
    }

    /**
     * Log Activity
     *
     * Manually records an activity entry against a lead or client.
     *
     * @response 201 {"success":true,"message":"Activity logged successfully","data":{"id":"01hx...","type":"note","description":"Followed up by phone.","lead_id":"01hx...","client_id":null,"created_by":"01hx...","creator":{"id":"01hx...","name":"Jane Doe"},"created_at":"2026-05-13T10:00:00+00:00"}}
     * @response 422 {"success":false,"message":"Validation failed","errors":{"type":["The selected type is invalid."]}}
     */
    public function store(StoreActivityRequest $request): JsonResponse
    {
        $activity = Activity::create([
            ...$request->validated(),
            'created_by' => $request->user()->id,
        ]);

        $activity->load('creator');

        return ApiResponse::created(
            new ActivityResource($activity),
            'Activity logged successfully'
        );
    }

    /**
     * Lead Timeline
     *
     * Returns all activity log entries for a specific lead, ordered newest-first.
     *
     * @urlParam lead string required The lead's UUID. Example: 01hx8f3k2m...
     * @response 200 {"success":true,"message":"Lead timeline retrieved successfully","data":[{"id":"01hx...","type":"stage_change","description":"Stage changed from 'New' to 'Qualified'.","from_stage":"New","to_stage":"Qualified","created_at":"2026-05-13T10:00:00+00:00"}],"meta":{"current_page":1,"last_page":1,"per_page":20,"total":5,"from":1,"to":5},"links":{}}
     */
    public function leadTimeline(ListActivityRequest $request, string $leadId): JsonResponse
    {
        $query = Activity::with('creator')
            ->where('lead_id', $leadId);

        if ($request->filled('type')) {
            $query->whereIn('type', $request->type);
        }

        if ($request->filled('from_date')) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }

        $perPage    = $request->integer('per_page', 20);
        $activities = $query->paginate($perPage);

        return ApiResponse::paginated(
            $activities->through(fn ($a) => new ActivityResource($a)),
            'Lead timeline retrieved successfully'
        );
    }

    /**
     * Client Timeline
     *
     * Returns all activity log entries for a specific client, ordered newest-first.
     *
     * @urlParam client string required The client's UUID. Example: 01hx8f3k2m...
     * @response 200 {"success":true,"message":"Client timeline retrieved successfully","data":[{"id":"01hx...","type":"appointment_created","description":"Appointment 'Tax Review Q1' scheduled.","client_id":"01hx...","created_at":"2026-05-13T10:00:00+00:00"}],"meta":{"current_page":1,"last_page":1,"per_page":20,"total":3,"from":1,"to":3},"links":{}}
     */
    public function clientTimeline(ListActivityRequest $request, string $clientId): JsonResponse
    {
        $query = Activity::with('creator')
            ->where('client_id', $clientId);

        if ($request->filled('type')) {
            $query->whereIn('type', $request->type);
        }

        if ($request->filled('from_date')) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }

        $perPage    = $request->integer('per_page', 20);
        $activities = $query->paginate($perPage);

        return ApiResponse::paginated(
            $activities->through(fn ($a) => new ActivityResource($a)),
            'Client timeline retrieved successfully'
        );
    }
}

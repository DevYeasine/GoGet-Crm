<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Appointment\CheckAvailabilityRequest;
use App\Http\Requests\Api\V1\Appointment\ListAppointmentRequest;
use App\Http\Requests\Api\V1\Appointment\StoreAppointmentRequest;
use App\Http\Requests\Api\V1\Appointment\UpdateAppointmentRequest;
use App\Http\Requests\Api\V1\Appointment\UpdateAppointmentStatusRequest;
use App\Http\Resources\Api\V1\AppointmentResource;
use App\Models\Activity;
use App\Models\Appointment;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;

/**
 * @group Appointments
 *
 * Schedule and manage client appointments with conflict detection.
 * `assigned_to` is a JSON array of email addresses; scheduling conflicts are checked
 * across all provided emails before creation or update.
 */
class AppointmentController extends Controller
{
    /**
     * List Appointments
     *
     * @response 200 {"success":true,"message":"Appointments retrieved successfully","data":[{"id":"01hx...","title":"Tax Review Q1","client_id":"01hx...","start_time":"2026-05-20T10:00:00+00:00","end_time":"2026-05-20T11:00:00+00:00","status":"scheduled","assigned_to":["jane@firm.com"],"reminder_sent":false}],"meta":{"current_page":1,"last_page":1,"per_page":20,"total":3,"from":1,"to":3},"links":{}}
     */
    public function index(ListAppointmentRequest $request): JsonResponse
    {
        $appointments = Appointment::with('client', 'creator')
            ->filterByClient($request->client_id)
            ->filterByAssignedEmail($request->assigned_to_email)
            ->filterByStatus($request->status)
            ->startAfter($request->start_after)
            ->startBefore($request->start_before)
            ->paginate($request->integer('per_page', 20));

        return ApiResponse::paginated(
            $appointments->through(fn ($a) => new AppointmentResource($a)),
            'Appointments retrieved successfully'
        );
    }

    /**
     * Create Appointment
     *
     * Creates an appointment after verifying no scheduling conflicts exist for the provided assignees.
     * Returns 409 if conflicts are detected.
     *
     * @response 201 {"success":true,"message":"Appointment created successfully","data":{"id":"01hx...","title":"Tax Review Q1","start_time":"2026-05-20T10:00:00+00:00","end_time":"2026-05-20T11:00:00+00:00","status":"scheduled","assigned_to":["jane@firm.com"]}}
     * @response 409 {"success":false,"message":"Scheduling conflict detected. One or more assignees are unavailable.","errors":[{"id":"01hx...","title":"Existing Meeting","start_time":"2026-05-20T09:30:00+00:00","end_time":"2026-05-20T10:30:00+00:00"}]}
     */
    public function store(StoreAppointmentRequest $request): JsonResponse
    {
        $startTime = Carbon::parse($request->start_time);
        $endTime   = Carbon::parse($request->end_time);
        $emails    = $request->assigned_to ?? [];

        if (!empty($emails)) {
            $conflicts = Appointment::findConflicts($emails, $startTime, $endTime);
            if (!empty($conflicts)) {
                return ApiResponse::error(
                    'Scheduling conflict detected. One or more assignees are unavailable.',
                    $conflicts,
                    409
                );
            }
        }

        $appointment = Appointment::create([
            ...$request->validated(),
            'assigned_to' => $emails ?: null,
            'created_by'  => auth()->id(),
        ]);

        try {
            Activity::create([
                'client_id'   => $appointment->client_id,
                'type'        => Activity::TYPE_APPOINTMENT_CREATED,
                'description' => "Appointment '{$appointment->title}' scheduled for {$startTime->toDateTimeString()}.",
                'metadata'    => ['appointment_id' => $appointment->id],
                'created_by'  => auth()->id(),
            ]);
        } catch (\Throwable $e) {
            // Don't fail appointment creation if activity logging fails
        }

        $appointment->load('client', 'creator');

        return ApiResponse::created(new AppointmentResource($appointment), 'Appointment created successfully');
    }

    /**
     * Get Appointment
     *
     * @urlParam appointment string required The appointment's UUID. Example: 01hx8f3k2m...
     * @response 200 {"success":true,"message":"Operation successful","data":{"id":"01hx...","title":"Tax Review Q1","client_id":"01hx...","start_time":"2026-05-20T10:00:00+00:00","end_time":"2026-05-20T11:00:00+00:00","status":"scheduled","assigned_to":["jane@firm.com"],"location":"Office B","reminder_sent":false}}
     */
    public function show(string $id): JsonResponse
    {
        $appointment = Appointment::with('client', 'creator')->findOrFail($id);

        return ApiResponse::success(new AppointmentResource($appointment));
    }

    /**
     * Update Appointment
     *
     * Re-validates for scheduling conflicts when time or assignees change.
     *
     * @urlParam appointment string required The appointment's UUID. Example: 01hx8f3k2m...
     * @response 200 {"success":true,"message":"Appointment updated successfully","data":{"id":"01hx...","start_time":"2026-05-21T14:00:00+00:00","end_time":"2026-05-21T15:00:00+00:00"}}
     * @response 409 {"success":false,"message":"Scheduling conflict detected. One or more assignees are unavailable."}
     */
    public function update(UpdateAppointmentRequest $request, string $id): JsonResponse
    {
        $appointment = Appointment::findOrFail($id);

        // Re-evaluate conflicts with the new time window / assignees
        $startTime = Carbon::parse($request->start_time ?? $appointment->start_time);
        $endTime   = Carbon::parse($request->end_time   ?? $appointment->end_time);
        $emails    = $request->assigned_to ?? $appointment->assigned_to ?? [];

        $conflicts = Appointment::findConflicts($emails, $startTime, $endTime, excludeId: $id);

        if (! empty($conflicts)) {
            return ApiResponse::error(
                'Scheduling conflict detected. One or more assignees are unavailable.',
                $conflicts,
                409
            );
        }

        $appointment->update($request->validated());
        $appointment->load('client', 'creator');

        return ApiResponse::success(new AppointmentResource($appointment), 'Appointment updated successfully');
    }

    /**
     * Update Appointment Status
     *
     * Transitions the appointment status (scheduled → confirmed → completed / cancelled / no_show).
     * Logs an `appointment_status_change` activity.
     *
     * @urlParam appointment string required The appointment's UUID. Example: 01hx8f3k2m...
     * @response 200 {"success":true,"message":"Appointment status updated successfully","data":{"id":"01hx...","status":"confirmed"}}
     * @response 422 {"success":false,"message":"Appointment is already 'confirmed'."}
     */
    public function updateStatus(UpdateAppointmentStatusRequest $request, string $id): JsonResponse
    {
        $appointment = Appointment::findOrFail($id);
        $oldStatus   = $appointment->status;
        $newStatus   = $request->status;

        if ($oldStatus === $newStatus) {
            return ApiResponse::error("Appointment is already '{$newStatus}'.", [], 422);
        }

        $appointment->update([
            'status' => $newStatus,
            'notes'  => $request->notes ?? $appointment->notes,
        ]);

        Activity::create([
            'client_id'   => $appointment->client_id,
            'type'        => Activity::TYPE_APPOINTMENT_STATUS_CHANGE,
            'description' => "Appointment '{$appointment->title}' status changed from '{$oldStatus}' to '{$newStatus}'.",
            'from_stage'  => $oldStatus,
            'to_stage'    => $newStatus,
            'metadata'    => ['appointment_id' => $appointment->id],
            'created_by'  => auth()->id(),
        ]);

        return ApiResponse::success(new AppointmentResource($appointment), 'Appointment status updated successfully');
    }

    /**
     * Check Availability
     *
     * Non-destructive conflict check. Returns whether the time slot is free for all provided emails.
     *
     * @response 200 scenario="Available" {"success":true,"message":"The time slot is available for all provided emails.","data":{"available":true,"conflicts":[]}}
     * @response 200 scenario="Conflicts Found" {"success":true,"message":"One or more emails have scheduling conflicts.","data":{"available":false,"conflicts":[{"id":"01hx...","title":"Existing Meeting","start_time":"2026-05-20T09:30:00+00:00"}]}}
     */
    public function checkAvailability(CheckAvailabilityRequest $request): JsonResponse
    {
        $startTime = Carbon::parse($request->start_time);
        $endTime   = Carbon::parse($request->end_time);

        $conflicts = Appointment::findConflicts(
            $request->emails,
            $startTime,
            $endTime,
            $request->exclude_id
        );

        if (empty($conflicts)) {
            return ApiResponse::success(
                ['available' => true, 'conflicts' => []],
                'The time slot is available for all provided emails.'
            );
        }

        return ApiResponse::success(
            ['available' => false, 'conflicts' => $conflicts],
            'One or more emails have scheduling conflicts.'
        );
    }

    /**
     * Delete Appointment
     *
     * @urlParam appointment string required The appointment's UUID. Example: 01hx8f3k2m...
     * @response 200 {"success":true,"message":"Appointment deleted successfully","data":null}
     */
    public function destroy(string $id): JsonResponse
    {
        $appointment = Appointment::findOrFail($id);
        $appointment->delete();

        return ApiResponse::success(null, 'Appointment deleted successfully');
    }
}

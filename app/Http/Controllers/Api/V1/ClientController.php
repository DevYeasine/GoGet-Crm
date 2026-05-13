<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Client\ListClientRequest;
use App\Http\Requests\Api\V1\Client\SearchClientRequest;
use App\Http\Requests\Api\V1\Client\StoreClientRequest;
use App\Http\Requests\Api\V1\Client\UpdateClientRequest;
use App\Http\Requests\Api\V1\Client\UpdateClientStatusRequest;
use App\Http\Requests\Api\V1\Client\UpdateSecureFieldsRequest;
use App\Http\Resources\Api\V1\ClientResource;
use App\Http\Resources\Api\V1\ClientSecureResource;
use App\Models\Client;
use Illuminate\Http\JsonResponse;

/**
 * @group Clients
 *
 * Manage CRM clients. Sensitive fields (tax number, incorporation number, credentials) are
 * encrypted at rest and only exposed via the `/secure` endpoints (admin and accounting roles).
 */
class ClientController extends Controller
{
    /**
     * List Clients
     *
     * Returns a paginated list of clients. Filter by status, assigned user, or search by name/email.
     *
     * @response 200 {"success":true,"message":"Clients retrieved successfully","data":[{"id":"01hx...","name":"Acme Corp","email":"contact@acme.com","phone":"+1-555-0100","status":"active","province":"ON","assigned_to":"01hx...","created_at":"2026-05-13T10:00:00+00:00"}],"meta":{"current_page":1,"last_page":1,"per_page":20,"total":8,"from":1,"to":8},"links":{}}
     */
    public function index(ListClientRequest $request): JsonResponse
    {
        $clients = Client::with('assignedUser')
            ->filterByStatus($request->status)
            ->filterByAssignedTo($request->assigned_to)
            ->search($request->search)
            ->paginate($request->integer('per_page', 20));

        return ApiResponse::paginated(
            $clients->through(fn ($c) => new ClientResource($c)),
            'Clients retrieved successfully'
        );
    }

    /**
     * Create Client
     *
     * @response 201 {"success":true,"message":"Client created successfully","data":{"id":"01hx...","name":"Acme Corp","email":"contact@acme.com","status":"active","created_at":"2026-05-13T10:00:00+00:00"}}
     */
    public function store(StoreClientRequest $request): JsonResponse
    {
        $client = Client::create($request->validated());
        $client->load('assignedUser');

        return ApiResponse::created(new ClientResource($client), 'Client created successfully');
    }

    /**
     * Get Client
     *
     * Returns public client fields. Encrypted fields are not included — use `GET /{client}/secure`.
     *
     * @urlParam client string required The client's UUID. Example: 01hx8f3k2m...
     * @response 200 {"success":true,"message":"Operation successful","data":{"id":"01hx...","name":"Acme Corp","email":"contact@acme.com","phone":"+1-555-0100","status":"active","province":"ON","assigned_to":"01hx...","converted_from_lead_id":null,"created_at":"2026-05-13T10:00:00+00:00"}}
     */
    public function show(string $id): JsonResponse
    {
        $client = Client::with('assignedUser', 'convertedFromLead')->findOrFail($id);

        return ApiResponse::success(new ClientResource($client));
    }

    /**
     * Update Client
     *
     * @urlParam client string required The client's UUID. Example: 01hx8f3k2m...
     * @response 200 {"success":true,"message":"Client updated successfully","data":{"id":"01hx...","name":"Acme Corp","status":"active"}}
     */
    public function update(UpdateClientRequest $request, string $id): JsonResponse
    {
        $client = Client::findOrFail($id);
        $client->update($request->validated());
        $client->load('assignedUser');

        return ApiResponse::success(new ClientResource($client), 'Client updated successfully');
    }

    /**
     * Update Client Status
     *
     * Changes a client's status (active, inactive, suspended).
     *
     * @urlParam client string required The client's UUID. Example: 01hx8f3k2m...
     * @response 200 {"success":true,"message":"Client status updated successfully","data":{"id":"01hx...","status":"inactive"}}
     */
    public function updateStatus(UpdateClientStatusRequest $request, string $id): JsonResponse
    {
        $client = Client::findOrFail($id);
        $client->update(['status' => $request->status]);

        return ApiResponse::success(new ClientResource($client), 'Client status updated successfully');
    }

    /**
     * Get Client (Secure)
     *
     * Returns decrypted sensitive fields: tax number, incorporation number, credentials.
     * Requires `admin` or `accounting` role.
     *
     * @urlParam client string required The client's UUID. Example: 01hx8f3k2m...
     * @response 200 {"success":true,"message":"Secure client data retrieved successfully","data":{"id":"01hx...","name":"Acme Corp","safe_tax_number":"123456789","safe_incorporation_number":"ON-987654","safe_credentials":{"portal":"taxportal.ca","username":"acme_user"}}}
     * @response 403 {"success":false,"message":"You do not have permission to access this resource."}
     */
    public function showSecure(string $id): JsonResponse
    {
        $client = Client::with('assignedUser')->findOrFail($id);

        return ApiResponse::success(
            new ClientSecureResource($client),
            'Secure client data retrieved successfully'
        );
    }

    /**
     * Update Client (Secure)
     *
     * Updates encrypted sensitive fields. Requires `admin` or `accounting` role.
     *
     * @urlParam client string required The client's UUID. Example: 01hx8f3k2m...
     * @response 200 {"success":true,"message":"Secure fields updated successfully","data":{"id":"01hx...","safe_tax_number":"123456789"}}
     * @response 403 {"success":false,"message":"You do not have permission to access this resource."}
     */
    public function updateSecure(UpdateSecureFieldsRequest $request, string $id): JsonResponse
    {
        $client = Client::findOrFail($id);

        // Only update fields that were actually sent in the request
        $client->update($request->validated());

        return ApiResponse::success(
            new ClientSecureResource($client),
            'Secure fields updated successfully'
        );
    }

    /**
     * Search Clients
     *
     * Full-text search across client name and email. Accepts POST to avoid query-string exposure.
     *
     * @response 200 {"success":true,"message":"Search results retrieved successfully","data":[{"id":"01hx...","name":"Acme Corp","email":"contact@acme.com"}],"meta":{"current_page":1,"last_page":1,"per_page":20,"total":1,"from":1,"to":1},"links":{}}
     */
    public function search(SearchClientRequest $request): JsonResponse
    {
        $clients = Client::with('assignedUser')
            ->search($request->query)
            ->paginate($request->integer('per_page', 20));

        return ApiResponse::paginated(
            $clients->through(fn ($c) => new ClientResource($c)),
            'Search results retrieved successfully'
        );
    }

    /**
     * Delete Client
     *
     * Soft-deletes the client record.
     *
     * @urlParam client string required The client's UUID. Example: 01hx8f3k2m...
     * @response 200 {"success":true,"message":"Client deleted successfully","data":null}
     */
    public function destroy(string $id): JsonResponse
    {
        $client = Client::findOrFail($id);
        $client->delete();

        return ApiResponse::success(null, 'Client deleted successfully');
    }
}

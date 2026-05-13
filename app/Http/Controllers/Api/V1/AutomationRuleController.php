<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\AutomationRule\CreateAutomationRuleRequest;
use App\Http\Requests\Api\V1\AutomationRule\UpdateAutomationRuleRequest;
use App\Http\Resources\Api\V1\AutomationRuleResource;
use App\Models\AutomationRule;
use Illuminate\Http\JsonResponse;

/**
 * @group Automation Rules
 *
 * Define event-driven rules that trigger actions automatically when leads are created
 * or their stage changes. All endpoints require the `admin` role.
 *
 * **Supported triggers:** `lead_created`, `stage_change`, `appointment_confirmed`
 *
 * **Supported actions:** `send_email` (creates/sends EmailDraft), `create_task` (logs Activity), `update_field` (patches the model)
 *
 * **Condition operators:** exact match, `>50`, `>=50`, `<50`, `<=50`
 */
class AutomationRuleController extends Controller
{
    /**
     * List Automation Rules
     *
     * Returns all rules ordered by trigger event and name.
     *
     * @response 200 {"success":true,"message":"Operation successful","data":[{"id":"01hx...","name":"Welcome email on lead creation","trigger_event":"lead_created","conditions":{},"action_type":"send_email","action_config":{"subject":"Welcome {{name}}","body":"Hi {{name}}, thanks for reaching out!","recipient_field":"email"},"is_active":true}]}
     */
    public function index(): JsonResponse
    {
        $rules = AutomationRule::orderBy('trigger_event')->orderBy('name')->get();

        return ApiResponse::success(AutomationRuleResource::collection($rules));
    }

    /**
     * Create Rule
     *
     * @response 201 {"success":true,"message":"Automation rule created.","data":{"id":"01hx...","name":"Qualify high-probability leads","trigger_event":"stage_change","conditions":{"to_stage":"Qualified","probability":">50"},"action_type":"create_task","action_config":{"title":"Follow up with {{name}} — high probability"},"is_active":true}}
     */
    public function store(CreateAutomationRuleRequest $request): JsonResponse
    {
        $rule = AutomationRule::create($request->validated());

        return ApiResponse::created(new AutomationRuleResource($rule), 'Automation rule created.');
    }

    /**
     * Update Rule
     *
     * @urlParam rule string required The automation rule's UUID. Example: 01hx8f3k2m...
     * @response 200 {"success":true,"message":"Automation rule updated.","data":{"id":"01hx...","is_active":false}}
     */
    public function update(UpdateAutomationRuleRequest $request, string $id): JsonResponse
    {
        $rule = AutomationRule::find($id);

        if (! $rule) {
            return ApiResponse::notFound('Automation rule not found.');
        }

        $rule->update($request->validated());

        return ApiResponse::success(new AutomationRuleResource($rule), 'Automation rule updated.');
    }

    /**
     * Delete Rule
     *
     * @urlParam rule string required The automation rule's UUID. Example: 01hx8f3k2m...
     * @response 200 {"success":true,"message":"Automation rule deleted.","data":null}
     */
    public function destroy(string $id): JsonResponse
    {
        $rule = AutomationRule::find($id);

        if (! $rule) {
            return ApiResponse::notFound('Automation rule not found.');
        }

        $rule->delete();

        return ApiResponse::success(null, 'Automation rule deleted.');
    }
}

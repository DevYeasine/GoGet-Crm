<?php

namespace App\Http\Requests\Api\V1\AutomationRule;

use App\Helpers\ApiResponse;
use App\Models\AutomationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class UpdateAutomationRuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'          => ['sometimes', 'string', 'max:255'],
            'trigger_event' => ['sometimes', 'string', 'max:100'],
            'conditions'    => ['sometimes', 'nullable', 'array'],
            'action_type'   => ['sometimes', 'in:' . implode(',', AutomationRule::ACTIONS)],
            'action_config' => ['sometimes', 'nullable', 'array'],
            'is_active'     => ['sometimes', 'boolean'],
        ];
    }

    protected function failedValidation(Validator $validator): never
    {
        throw new \Illuminate\Validation\ValidationException(
            $validator,
            ApiResponse::validationError($validator->errors()->toArray())
        );
    }
}

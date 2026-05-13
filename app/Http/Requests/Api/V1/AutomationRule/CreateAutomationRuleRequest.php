<?php

namespace App\Http\Requests\Api\V1\AutomationRule;

use App\Helpers\ApiResponse;
use App\Models\AutomationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class CreateAutomationRuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'          => ['required', 'string', 'max:255'],
            'trigger_event' => ['required', 'string', 'max:100'],
            'conditions'    => ['nullable', 'array'],
            'action_type'   => ['required', 'in:' . implode(',', AutomationRule::ACTIONS)],
            'action_config' => ['nullable', 'array'],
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

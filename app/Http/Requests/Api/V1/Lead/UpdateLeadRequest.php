<?php

namespace App\Http\Requests\Api\V1\Lead;

use App\Helpers\ApiResponse;
use App\Models\Lead;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class UpdateLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'          => ['sometimes', 'required', 'string', 'max:255'],
            'email'         => ['sometimes', 'required', 'email', 'max:255'],
            'phone'         => ['sometimes', 'required', 'string', 'max:30'],
            'company_name'  => ['nullable', 'string', 'max:255'],
            'stage'         => ['nullable', Rule::in(Lead::STAGES)],
            'probability'   => ['nullable', 'integer', 'min:0', 'max:100'],
            'pipeline_type' => ['nullable', 'string', 'max:100'],
            'assigned_to'   => ['sometimes', 'required', 'uuid', 'exists:users,id'],
            'source'        => ['nullable', 'string', 'max:100'],
            'notes'         => ['nullable', 'string', 'max:5000'],
            'lost_reason'   => ['nullable', 'string', 'max:5000'],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            ApiResponse::validationError($validator->errors()->toArray())
        );
    }
}

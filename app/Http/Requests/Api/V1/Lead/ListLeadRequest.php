<?php

namespace App\Http\Requests\Api\V1\Lead;

use App\Helpers\ApiResponse;
use App\Models\Lead;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class ListLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'stage'         => ['nullable', Rule::in(Lead::STAGES)],
            'assigned_to'   => ['nullable', 'uuid', 'exists:users,id'],
            'pipeline_type' => ['nullable', 'string', 'max:1000'],
            'search'        => ['nullable', 'string', 'max:255'],
            'per_page'      => ['nullable', 'integer', 'min:1', 'max:1000'],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            ApiResponse::validationError($validator->errors()->toArray())
        );
    }
}

<?php

namespace App\Http\Requests\Api\V1\FilingPipeline;

use App\Helpers\ApiResponse;
use App\Models\FilingPipeline;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class ListFilingPipelineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'client_id'     => ['nullable', 'uuid', 'exists:clients,id'],
            'filing_type'   => ['nullable', Rule::in(FilingPipeline::FILING_TYPES)],
            'current_stage' => ['nullable', Rule::in(FilingPipeline::STAGES)],
            'due_soon'      => ['nullable', 'boolean'],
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

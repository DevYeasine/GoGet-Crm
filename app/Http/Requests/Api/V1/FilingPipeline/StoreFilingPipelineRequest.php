<?php

namespace App\Http\Requests\Api\V1\FilingPipeline;

use App\Helpers\ApiResponse;
use App\Models\FilingPipeline;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class StoreFilingPipelineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'client_id'   => ['required', 'uuid', 'exists:clients,id'],
            'filing_type' => ['required', Rule::in(FilingPipeline::FILING_TYPES)],
            'due_date'    => ['nullable', 'date', 'after:today'],
            'notes'       => ['nullable', 'string', 'max:5000'],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            ApiResponse::validationError($validator->errors()->toArray())
        );
    }
}

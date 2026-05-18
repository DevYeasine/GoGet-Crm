<?php

namespace App\Http\Requests\Api\V1\FilingPipeline;

use App\Helpers\ApiResponse;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreFilingPipelineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'client_id'     => ['required', 'uuid', 'exists:clients,id'],
            'filing_type'   => ['required', 'string', 'max:100'],
            'filing_year'   => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'current_stage' => ['nullable', 'string', 'max:150'],
            'due_date'      => ['nullable', 'date'],
            'notes'         => ['nullable', 'string', 'max:5000'],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            ApiResponse::validationError($validator->errors()->toArray())
        );
    }
}

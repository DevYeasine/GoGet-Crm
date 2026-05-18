<?php

namespace App\Http\Requests\Api\V1\Document;

use App\Helpers\ApiResponse;
use App\Models\Document;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class ListDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'client_id'          => ['nullable', 'uuid', 'exists:clients,id'],
            'filing_pipeline_id' => ['nullable', 'uuid', 'exists:filing_pipelines,id'],
            'document_type'      => ['nullable', 'string', 'max:1000'],
            'status'             => ['nullable', 'in:' . implode(',', Document::STATUSES)],
            'per_page'           => ['nullable', 'integer', 'min:1', 'max:1000'],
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

<?php

namespace App\Http\Requests\Api\V1\Document;

use App\Helpers\ApiResponse;
use App\Models\Document;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class UpdateDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'document_type' => ['sometimes', 'string', 'max:100'],
            'status'        => ['sometimes', 'in:' . implode(',', Document::STATUSES)],
            'metadata'      => ['sometimes', 'nullable', 'array'],
            'tags'          => ['sometimes', 'nullable', 'array'],
            'tags.*'        => ['string', 'max:50'],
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

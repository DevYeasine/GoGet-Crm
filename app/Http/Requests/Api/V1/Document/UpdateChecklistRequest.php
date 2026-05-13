<?php

namespace App\Http\Requests\Api\V1\Document;

use App\Helpers\ApiResponse;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class UpdateChecklistRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'item_name'            => ['sometimes', 'string', 'max:255'],
            'required'             => ['sometimes', 'boolean'],
            'is_received'          => ['sometimes', 'boolean'],
            'received_document_id' => ['sometimes', 'nullable', 'uuid', 'exists:documents,id'],
            'notes'                => ['sometimes', 'nullable', 'string', 'max:1000'],
            'sort_order'           => ['sometimes', 'integer', 'min:0', 'max:65535'],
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

<?php

namespace App\Http\Requests\Api\V1\EmailDraft;

use App\Helpers\ApiResponse;
use App\Models\EmailDraft;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class ListEmailDraftRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status'    => ['nullable', 'in:' . implode(',', EmailDraft::STATUSES)],
            'client_id' => ['nullable', 'uuid', 'exists:clients,id'],
            'per_page'  => ['nullable', 'integer', 'min:1', 'max:1000'],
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

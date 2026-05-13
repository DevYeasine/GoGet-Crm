<?php

namespace App\Http\Requests\Api\V1\Client;

use App\Helpers\ApiResponse;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateSecureFieldsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'safe_tax_number'           => ['sometimes', 'nullable', 'string', 'max:500'],
            'safe_incorporation_number' => ['sometimes', 'nullable', 'string', 'max:500'],
            'safe_credentials'          => ['sometimes', 'nullable', 'string', 'max:5000'],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            ApiResponse::validationError($validator->errors()->toArray())
        );
    }
}

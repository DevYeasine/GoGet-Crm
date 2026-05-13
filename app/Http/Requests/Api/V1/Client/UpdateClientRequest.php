<?php

namespace App\Http\Requests\Api\V1\Client;

use App\Helpers\ApiResponse;
use App\Models\Client;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class UpdateClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $clientId = $this->route('client');

        return [
            'legal_name'     => ['sometimes', 'required', 'string', 'max:255'],
            'operating_name' => ['nullable', 'string', 'max:255'],
            'business_number'=> ['sometimes', 'required', 'string', 'max:50',
                Rule::unique('clients', 'business_number')->ignore($clientId),
            ],
            'email'          => ['sometimes', 'required', 'email', 'max:255',
                Rule::unique('clients', 'email')->ignore($clientId),
            ],
            'phone'          => ['sometimes', 'required', 'string', 'max:30'],
            'address'        => ['nullable', 'string', 'max:500'],
            'city'           => ['nullable', 'string', 'max:100'],
            'province'       => ['nullable', 'string', 'max:50'],
            'postal_code'    => ['nullable', 'string', 'max:20'],
            'country'        => ['nullable', 'string', 'max:100'],
            'assigned_to'    => ['sometimes', 'required', 'uuid', 'exists:users,id'],
            'notes'          => ['nullable', 'string', 'max:5000'],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            ApiResponse::validationError($validator->errors()->toArray())
        );
    }
}

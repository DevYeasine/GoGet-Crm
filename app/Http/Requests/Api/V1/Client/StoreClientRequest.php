<?php

namespace App\Http\Requests\Api\V1\Client;

use App\Helpers\ApiResponse;
use App\Models\Client;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class StoreClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'legal_name'              => ['required', 'string', 'max:255'],
            'operating_name'          => ['nullable', 'string', 'max:255'],
            'business_number'         => ['required', 'string', 'max:50', 'unique:clients,business_number'],
            'email'                   => ['required', 'email', 'max:255', 'unique:clients,email'],
            'phone'                   => ['required', 'string', 'max:30'],
            'address'                 => ['nullable', 'string', 'max:500'],
            'city'                    => ['nullable', 'string', 'max:100'],
            'province'                => ['nullable', 'string', 'max:50'],
            'postal_code'             => ['nullable', 'string', 'max:20'],
            'country'                 => ['nullable', 'string', 'max:100'],
            'status'                  => ['nullable', Rule::in(Client::STATUSES)],
            'assigned_to'             => ['required', 'uuid', 'exists:users,id'],
            'converted_from_lead_id'  => ['nullable', 'uuid', 'exists:leads,id'],
            'notes'                   => ['nullable', 'string', 'max:5000'],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            ApiResponse::validationError($validator->errors()->toArray())
        );
    }
}

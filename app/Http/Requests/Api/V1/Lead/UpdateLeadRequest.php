<?php

namespace App\Http\Requests\Api\V1\Lead;

use App\Helpers\ApiResponse;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'                => ['nullable', 'string', 'max:255'],
            'contact_name'        => ['nullable', 'string', 'max:255'],
            'email'               => ['nullable', 'email', 'max:255'],
            'phone'               => ['nullable', 'string', 'max:30'],
            'company_name'        => ['nullable', 'string', 'max:255'],
            'lead_type'           => ['nullable', 'string', 'max:100'],
            'stage'               => ['nullable', 'string', 'max:100'],
            'probability'         => ['nullable', 'integer', 'min:0', 'max:100'],
            'pipeline_type'       => ['nullable', 'string', 'max:100'],
            'assigned_to'         => ['nullable', 'uuid', 'exists:users,id'],
            'source'              => ['nullable', 'string', 'max:100'],
            'lead_source'         => ['nullable', 'string', 'max:100'],
            'referral_source'     => ['nullable', 'string', 'max:255'],
            'services_interested' => ['nullable', 'array'],
            'services_interested.*' => ['string'],
            'estimated_value'     => ['nullable', 'numeric', 'min:0'],
            'urgency'             => ['nullable', 'string', 'max:100'],
            'next_follow_up'      => ['nullable', 'date'],
            'notes'               => ['nullable', 'string', 'max:5000'],
            'lost_reason'         => ['nullable', 'string', 'max:5000'],
            'converted_to_client_id' => ['nullable', 'uuid', 'exists:clients,id'],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            ApiResponse::validationError($validator->errors()->toArray())
        );
    }
}

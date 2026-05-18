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
            // Identity
            'client_type'               => ['nullable', Rule::in(['Business', 'Individual'])],
            'individual_type'           => ['nullable', 'string', 'max:100'],
            'business_type'             => ['nullable', 'string', 'max:100'],
            'legal_name'                => ['required', 'string', 'max:255'],
            'operating_name'            => ['nullable', 'string', 'max:255'],
            'industry'                  => ['nullable', 'string', 'max:255'],

            // Contact
            'primary_contact_name'      => ['nullable', 'string', 'max:255'],
            'contact_person_position'   => ['nullable', 'string', 'max:255'],
            'contact_person_email'      => ['nullable', 'email', 'max:255'],
            'contact_person_phone'      => ['nullable', 'string', 'max:30'],
            'primary_email'             => ['nullable', 'email', 'max:255'],
            'primary_phone'             => ['nullable', 'string', 'max:30'],
            'website'                   => ['nullable', 'string', 'max:255'],
            'address'                   => ['nullable', 'string', 'max:500'],
            'city'                      => ['nullable', 'string', 'max:100'],
            'province'                  => ['nullable', 'string', 'max:50'],
            'postal_code'               => ['nullable', 'string', 'max:20'],
            'country'                   => ['nullable', 'string', 'max:100'],
            'preferred_contact_method'  => ['nullable', 'string', 'max:100'],
            'preferred_office'          => ['nullable', 'string', 'max:100'],

            // Tax / business numbers
            'business_number'           => ['nullable', 'string', 'max:50'],
            'gst_hst_number'            => ['nullable', 'string', 'max:50'],
            'pst_number'                => ['nullable', 'string', 'max:50'],
            'payroll_number'            => ['nullable', 'string', 'max:50'],
            'corp_number_federal'       => ['nullable', 'string', 'max:50'],
            'corp_number_provincial'    => ['nullable', 'string', 'max:50'],
            'fiscal_year_end'           => ['nullable', 'string', 'max:10'],
            'incorporation_date'        => ['nullable', 'date'],
            'number_of_shareholders'    => ['nullable', 'integer', 'min:0'],
            'number_of_employees'       => ['nullable', 'integer', 'min:0'],

            // Financial
            'annual_revenue'            => ['nullable', 'string', 'max:100'],
            'last_year_revenue'         => ['nullable', 'string', 'max:100'],
            'payroll_frequency'         => ['nullable', 'string', 'max:50'],
            'current_accounting_software' => ['nullable', 'string', 'max:100'],
            'previous_accountant'       => ['nullable', 'string', 'max:255'],
            'outstanding_issues'        => ['nullable', 'string', 'max:5000'],

            // Services & CRM
            'services_needed'           => ['nullable', 'array'],
            'services_needed.*'         => ['string'],
            'special_requirements'      => ['nullable', 'string', 'max:1000'],
            'lead_source'               => ['nullable', 'string', 'max:100'],
            'referral_source'           => ['nullable', 'string', 'max:255'],
            'urgency_level'             => ['nullable', 'string', 'max:50'],
            'desired_start_date'        => ['nullable', 'date'],
            'client_value_tier'         => ['nullable', 'string', 'max:50'],
            'onboarding_checklist'      => ['nullable', 'array'],

            // Status & assignment
            'status'                    => ['nullable', Rule::in(Client::STATUSES)],
            'assigned_to'               => ['nullable', 'uuid', 'exists:users,id'],
            'converted_from_lead_id'    => ['nullable', 'uuid', 'exists:leads,id'],

            'notes'                     => ['nullable', 'string', 'max:5000'],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            ApiResponse::validationError($validator->errors()->toArray())
        );
    }
}

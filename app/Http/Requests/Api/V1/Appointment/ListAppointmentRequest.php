<?php

namespace App\Http\Requests\Api\V1\Appointment;

use App\Helpers\ApiResponse;
use App\Models\Appointment;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class ListAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'client_id'         => ['nullable', 'uuid', 'exists:clients,id'],
            'assigned_to_email' => ['nullable', 'email'],
            'start_after'       => ['nullable', 'date'],
            'start_before'      => ['nullable', 'date', 'after_or_equal:start_after'],
            'status'            => ['nullable', Rule::in(Appointment::STATUSES)],
            'per_page'          => ['nullable', 'integer', 'min:1', 'max:1000'],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            ApiResponse::validationError($validator->errors()->toArray())
        );
    }
}

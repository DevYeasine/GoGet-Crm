<?php

namespace App\Http\Requests\Api\V1\Appointment;

use App\Helpers\ApiResponse;
use App\Models\Appointment;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class UpdateAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'client_id'        => ['nullable', 'uuid', 'exists:clients,id'],
            'title'            => ['nullable', 'string', 'max:255'],
            'description'      => ['nullable', 'string', 'max:5000'],
            'appointment_type' => ['nullable', 'string', 'max:100'],
            'start_time'       => ['nullable', 'date'],
            'end_time'         => ['nullable', 'date'],
            'assigned_to'      => ['nullable', 'array'],
            'assigned_to.*'    => ['nullable', 'string', 'max:255'],
            'status'           => ['nullable', Rule::in(Appointment::STATUSES)],
            'location'         => ['nullable', 'string', 'max:255'],
            'meeting_link'     => ['nullable', 'string', 'max:500'],
            'notes'            => ['nullable', 'string', 'max:5000'],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            ApiResponse::validationError($validator->errors()->toArray())
        );
    }
}

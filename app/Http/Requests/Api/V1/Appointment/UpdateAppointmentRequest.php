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
            'client_id'    => ['sometimes', 'required', 'uuid', 'exists:clients,id'],
            'title'        => ['sometimes', 'required', 'string', 'max:255'],
            'description'  => ['nullable', 'string', 'max:5000'],
            'start_time'   => ['sometimes', 'required', 'date'],
            'end_time'     => ['sometimes', 'required', 'date', 'after:start_time'],
            'assigned_to'  => ['sometimes', 'required', 'array', 'min:1'],
            'assigned_to.*'=> ['required', 'email', 'max:255'],
            'status'       => ['nullable', Rule::in(Appointment::STATUSES)],
            'location'     => ['nullable', 'string', 'max:255'],
            'meeting_link' => ['nullable', 'url', 'max:500'],
            'notes'        => ['nullable', 'string', 'max:5000'],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            ApiResponse::validationError($validator->errors()->toArray())
        );
    }
}

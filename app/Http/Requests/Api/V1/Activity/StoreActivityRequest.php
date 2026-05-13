<?php

namespace App\Http\Requests\Api\V1\Activity;

use App\Helpers\ApiResponse;
use App\Models\Activity;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class StoreActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'lead_id'     => ['nullable', 'uuid'],
            'client_id'   => ['nullable', 'uuid'],
            'type'        => ['required', Rule::in(Activity::TYPES)],
            'description' => ['required', 'string', 'max:5000'],
            'from_stage'  => ['nullable', 'string', 'max:100'],
            'to_stage'    => ['nullable', 'string', 'max:100'],
            'metadata'    => ['nullable', 'array'],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            ApiResponse::validationError($validator->errors()->toArray())
        );
    }
}

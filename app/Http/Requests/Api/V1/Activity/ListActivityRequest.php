<?php

namespace App\Http\Requests\Api\V1\Activity;

use App\Helpers\ApiResponse;
use App\Models\Activity;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class ListActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type'        => ['nullable', 'array'],
            'type.*'      => [Rule::in(Activity::TYPES)],
            'from_date'   => ['nullable', 'date'],
            'to_date'     => ['nullable', 'date', 'after_or_equal:from_date'],
            'user_id'     => ['nullable', 'uuid', 'exists:users,id'],
            'per_page'    => ['nullable', 'integer', 'min:1', 'max:1000'],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            ApiResponse::validationError($validator->errors()->toArray())
        );
    }
}

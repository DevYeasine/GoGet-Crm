<?php

namespace App\Http\Requests\Api\V1\FilingPipeline;

use App\Helpers\ApiResponse;
use App\Models\FilingPipeline;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class MoveStageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'target_stage'     => ['required', Rule::in(FilingPipeline::STAGES)],
            'notes'            => ['nullable', 'string', 'max:5000'],
            // Required when moving to Rejected
            'rejection_reason' => [
                Rule::requiredIf(fn () => $this->target_stage === FilingPipeline::STAGE_REJECTED),
                'nullable',
                'string',
                'max:5000',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'rejection_reason.required' => 'A rejection reason is required when moving to Rejected stage.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            ApiResponse::validationError($validator->errors()->toArray())
        );
    }
}

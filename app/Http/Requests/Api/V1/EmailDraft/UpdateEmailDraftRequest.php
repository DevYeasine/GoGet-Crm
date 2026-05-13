<?php

namespace App\Http\Requests\Api\V1\EmailDraft;

use App\Helpers\ApiResponse;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class UpdateEmailDraftRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'client_id'          => ['sometimes', 'nullable', 'uuid', 'exists:clients,id'],
            'filing_pipeline_id' => ['sometimes', 'nullable', 'uuid', 'exists:filing_pipelines,id'],
            'task_id'            => ['sometimes', 'nullable', 'string', 'max:255'],
            'subject'            => ['sometimes', 'string', 'max:255'],
            'body'               => ['sometimes', 'string'],
            'recipient_email'    => ['sometimes', 'email'],
            'cc_emails'          => ['sometimes', 'nullable', 'array'],
            'cc_emails.*'        => ['email'],
        ];
    }

    protected function failedValidation(Validator $validator): never
    {
        throw new \Illuminate\Validation\ValidationException(
            $validator,
            ApiResponse::validationError($validator->errors()->toArray())
        );
    }
}

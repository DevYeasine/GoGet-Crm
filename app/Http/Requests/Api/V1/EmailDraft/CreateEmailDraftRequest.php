<?php

namespace App\Http\Requests\Api\V1\EmailDraft;

use App\Helpers\ApiResponse;
use App\Models\EmailDraft;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class CreateEmailDraftRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'client_id'          => ['nullable', 'uuid', 'exists:clients,id'],
            'filing_pipeline_id' => ['nullable', 'uuid', 'exists:filing_pipelines,id'],
            'task_id'            => ['nullable', 'string', 'max:255'],
            'subject'            => ['required', 'string', 'max:255'],
            'body'               => ['required', 'string'],
            'recipient_email'    => ['required', 'email'],
            'cc_emails'          => ['nullable', 'array'],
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

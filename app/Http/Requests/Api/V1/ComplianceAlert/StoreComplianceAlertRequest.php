<?php

namespace App\Http\Requests\Api\V1\ComplianceAlert;

use App\Helpers\ApiResponse;
use App\Models\ComplianceAlert;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class StoreComplianceAlertRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'client_id'          => ['required', 'uuid', 'exists:clients,id'],
            'filing_pipeline_id' => ['nullable', 'uuid', 'exists:filing_pipelines,id'],
            'severity'           => ['required', Rule::in(ComplianceAlert::SEVERITIES)],
            'title'              => ['required', 'string', 'max:255'],
            'description'        => ['required', 'string', 'max:5000'],
            'due_date'           => ['nullable', 'date'],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            ApiResponse::validationError($validator->errors()->toArray())
        );
    }
}

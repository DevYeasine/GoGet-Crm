<?php

namespace App\Http\Requests\Api\V1\ComplianceAlert;

use App\Helpers\ApiResponse;
use App\Models\ComplianceAlert;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class ListComplianceAlertRequest extends FormRequest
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
            'type'               => ['nullable', Rule::in(ComplianceAlert::TYPES)],
            'severity'           => ['nullable', Rule::in(ComplianceAlert::SEVERITIES)],
            'status'             => ['nullable', Rule::in(ComplianceAlert::STATUSES)],
            'per_page'           => ['nullable', 'integer', 'min:1', 'max:1000'],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            ApiResponse::validationError($validator->errors()->toArray())
        );
    }
}

<?php

namespace App\Http\Requests\Api\V1\Document;

use App\Helpers\ApiResponse;
use App\Models\Document;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class UploadDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $mimes = implode(',', array_map(
            fn($m) => ltrim(strstr($m, '/'), '/'),
            Document::ALLOWED_MIMES
        ));

        return [
            'file'                => ['required', 'file', 'max:20480', "mimetypes:" . implode(',', Document::ALLOWED_MIMES)],
            'client_id'           => ['required', 'uuid', 'exists:clients,id'],
            'filing_pipeline_id'  => ['nullable', 'uuid', 'exists:filing_pipelines,id'],
            'document_type'       => ['required', 'string', 'max:100'],
            'metadata'            => ['nullable', 'array'],
            'tags'                => ['nullable', 'array'],
            'tags.*'              => ['string', 'max:50'],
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

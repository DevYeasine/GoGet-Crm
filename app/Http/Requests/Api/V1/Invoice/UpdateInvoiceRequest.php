<?php

namespace App\Http\Requests\Api\V1\Invoice;

use App\Helpers\ApiResponse;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'issue_date'          => ['sometimes', 'date'],
            'due_date'            => ['sometimes', 'date', 'after_or_equal:issue_date'],
            'line_items'          => ['sometimes', 'array', 'min:1'],
            'line_items.*.description' => ['required_with:line_items', 'string', 'max:255'],
            'line_items.*.quantity'    => ['required_with:line_items', 'numeric', 'min:0.01'],
            'line_items.*.unit_price'  => ['required_with:line_items', 'numeric', 'min:0'],
            'tax_amount'          => ['sometimes', 'numeric', 'min:0'],
            'notes'               => ['sometimes', 'nullable', 'string', 'max:2000'],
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

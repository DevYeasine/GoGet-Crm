<?php

namespace App\Http\Requests\Api\V1\Invoice;

use App\Helpers\ApiResponse;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class CreateInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'client_id'           => ['required', 'uuid', 'exists:clients,id'],
            'issue_date'          => ['required', 'date'],
            'due_date'            => ['required', 'date', 'after_or_equal:issue_date'],
            'line_items'          => ['required', 'array', 'min:1'],
            'line_items.*.description' => ['required', 'string', 'max:255'],
            'line_items.*.quantity'    => ['required', 'numeric', 'min:0.01'],
            'line_items.*.unit_price'  => ['required', 'numeric', 'min:0'],
            'tax_amount'          => ['sometimes', 'numeric', 'min:0'],
            'notes'               => ['sometimes', 'nullable', 'string', 'max:2000'],
            'invoice_number'      => ['sometimes', 'string', 'max:50', 'unique:invoices,invoice_number'],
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

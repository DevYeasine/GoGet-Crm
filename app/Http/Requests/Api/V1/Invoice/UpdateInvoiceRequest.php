<?php

namespace App\Http\Requests\Api\V1\Invoice;

use App\Helpers\ApiResponse;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'invoice_date'         => ['nullable', 'date'],
            'issue_date'           => ['nullable', 'date'],
            'due_date'             => ['nullable', 'date'],
            'line_items'           => ['nullable', 'array'],
            'line_items.*.description' => ['nullable', 'string', 'max:255'],
            'line_items.*.quantity'    => ['nullable', 'numeric', 'min:0'],
            'line_items.*.unit_price'  => ['nullable', 'numeric', 'min:0'],
            'line_items.*.rate'        => ['nullable', 'numeric', 'min:0'],
            'line_items.*.amount'      => ['nullable', 'numeric', 'min:0'],
            'subtotal'             => ['nullable', 'numeric', 'min:0'],
            'tax_rate'             => ['nullable', 'numeric', 'min:0'],
            'tax_amount'           => ['nullable', 'numeric', 'min:0'],
            'total_amount'         => ['nullable', 'numeric', 'min:0'],
            'balance_due'          => ['nullable', 'numeric', 'min:0'],
            'amount_paid'          => ['nullable', 'numeric', 'min:0'],
            'payment_status'       => ['nullable', 'string', 'max:50'],
            'payment_method'       => ['nullable', 'string', 'max:100'],
            'payment_date'         => ['nullable', 'date'],
            'terms'                => ['nullable', 'string', 'max:100'],
            'notes'                => ['nullable', 'string', 'max:2000'],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            ApiResponse::validationError($validator->errors()->toArray())
        );
    }
}

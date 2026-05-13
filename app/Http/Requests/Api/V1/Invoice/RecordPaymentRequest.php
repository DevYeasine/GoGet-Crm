<?php

namespace App\Http\Requests\Api\V1\Invoice;

use App\Helpers\ApiResponse;
use App\Models\Invoice;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class RecordPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'amount'         => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', 'in:' . implode(',', Invoice::METHODS)],
            'transaction_id' => ['nullable', 'string', 'max:255'],
            'received_date'  => ['nullable', 'date'],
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

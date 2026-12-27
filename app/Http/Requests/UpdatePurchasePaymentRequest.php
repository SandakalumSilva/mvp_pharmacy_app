<?php

namespace App\Http\Requests;

use App\Services\PurchasePaymentService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePurchasePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'payment_method' => ['required', 'string', 'max:30', Rule::in(array_keys(PurchasePaymentService::PAYMENT_METHODS))],
            'amount' => ['required', 'numeric', 'gt:0'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'paid_at' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'payment_method.in' => 'The selected payment method is invalid.',
            'amount.gt' => 'Payment amount must be greater than zero.',
        ];
    }
}

<?php

namespace App\Http\Requests;

use App\Models\Purchase;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePurchaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'supplier_invoice_number' => ['nullable', 'string', 'max:80'],
            'status' => ['nullable', 'string', 'max:30', Rule::in([Purchase::STATUS_DRAFT])],
            'purchase_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:purchase_date'],
            'subtotal' => ['nullable', 'numeric', 'min:0'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'tax_amount' => ['nullable', 'numeric', 'min:0'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],

            'items' => ['nullable', 'array'],
            'items.*.id' => ['nullable', 'integer', 'exists:purchase_items,id'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.produt_batch_id' => ['nullable', 'integer', 'exists:produt_batches,id'],
            'items.*.batch_id' => ['nullable', 'integer', 'exists:produt_batches,id'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.received_quantity' => ['nullable', 'numeric', 'min:0'],
            'items.*.unit_cost' => ['required', 'numeric', 'min:0'],
            'items.*.discount_amount' => ['nullable', 'numeric', 'min:0'],
            'items.*.tax_amount' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}

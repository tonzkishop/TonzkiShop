<?php

namespace App\Http\Requests;

use App\Models\Product;
use App\Models\Sale;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreSaleReturnRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(['return', 'exchange'])],
            'customer_name' => 'nullable|string|max:255',
            'purchase_date' => 'required|date_format:Y-m-d|before_or_equal:today',
            'product_id' => 'required|exists:products,id',
            'exchange_product_id' => 'nullable|required_if:type,exchange|exists:products,id',
            'quantity' => 'nullable|integer|min:1',
            'reason' => ['required', Rule::in(array_keys(Sale::RETURN_REASONS))],
        ];
    }

    /**
     * An item can't have been bought before the shop started carrying it, so the
     * purchase date can't be earlier than the day the product was added.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->hasAny(['product_id', 'purchase_date'])) {
                    return;
                }

                $product = Product::find($this->input('product_id'));
                $listedOn = $product?->created_at?->toDateString();

                if ($listedOn && $this->input('purchase_date') < $listedOn) {
                    $validator->errors()->add(
                        'purchase_date',
                        "{$product->name} was only added on ".$product->created_at->format('F j, Y').', so it can’t have been bought before then.'
                    );
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'product_id.required' => 'Choose the item being returned.',
            'exchange_product_id.required_if' => 'Choose the item the customer is taking in exchange.',
            'purchase_date.before_or_equal' => 'The purchase date can’t be in the future.',
        ];
    }
}

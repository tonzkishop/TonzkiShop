<?php

namespace App\Http\Requests;

use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Support\ShopDate;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreSaleReturnRequest extends FormRequest
{
    public function authorize(): bool
    {
        if ($this->filled('sale_item_id')) {
            $itemId = $this->input('sale_item_id');
            $item = is_scalar($itemId) ? SaleItem::with('sale')->find($itemId) : null;
            abort_unless($item?->sale && $this->user()->can('view-sale', $item->sale), 404);
        }

        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(['return', 'exchange'])],
            'sale_item_id' => 'required|integer|exists:sale_items,id',
            'customer_name' => 'required|string|max:255',
            'customer_phone' => 'required|string|max:50|regex:/\A\+?[0-9][0-9 -]*\z/',
            'purchase_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.now(ShopDate::TIMEZONE)->toDateString()],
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
                if ($this->filled('sale_item_id') && ! $validator->errors()->has('sale_item_id')) {
                    $item = SaleItem::with('sale')->find($this->input('sale_item_id'));
                    if (! $item?->sale || ! $item->product_id || $item->quantity <= 0 || $item->sale->status !== 'completed' || $item->sale->isReturnOrExchange()) {
                        $validator->errors()->add('sale_item_id', 'Choose a product from a completed sale.');
                    } else {
                        if ((int) $this->input('product_id') !== $item->product_id) {
                            $validator->errors()->add('product_id', 'The returned product must match the selected sale item.');
                        }
                        if ($this->input('purchase_date') !== ShopDate::localDate($item->sale->created_at)) {
                            $validator->errors()->add('purchase_date', 'Use the purchase date from the selected sale.');
                        }
                        if ((int) $this->input('quantity', 1) > $item->returnable_quantity) {
                            $validator->errors()->add('quantity', 'The quantity exceeds the remaining quantity available to return.');
                        }
                    }
                }

                if ($validator->errors()->hasAny(['product_id', 'purchase_date'])) {
                    return;
                }

                $product = Product::find($this->input('product_id'));
                $listedOn = ShopDate::localDate($product?->created_at);

                if ($listedOn && $this->input('purchase_date') < $listedOn) {
                    $validator->errors()->add(
                        'purchase_date',
                        "{$product->name} was only added on ".$product->created_at->copy()->setTimezone(ShopDate::TIMEZONE)->format('F j, Y').', so it can’t have been bought before then.'
                    );
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'customer_phone.regex' => 'Enter a phone number using digits, spaces or hyphens, with an optional + at the start.',
            'sale_item_id.required' => 'Start a return from the original sale.',
            'product_id.required' => 'Choose the item being returned.',
            'exchange_product_id.required_if' => 'Choose the item the customer is taking in exchange.',
            'purchase_date.before_or_equal' => 'The purchase date can’t be in the future.',
        ];
    }
}

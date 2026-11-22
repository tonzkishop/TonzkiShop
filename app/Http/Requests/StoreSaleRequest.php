<?php

namespace App\Http\Requests;

use App\Models\Employee;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSaleRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * A sale needs at least one part (`items`) or service (`services`).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'customer_name' => 'nullable|string|max:255',
            'customer_phone' => 'nullable|string|max:50|regex:/\A\+?[0-9][0-9 -]*\z/',

            'items' => 'required_without:services|array',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',

            'services' => 'required_without:items|array',
            'services.*.service_id' => 'nullable|exists:services,id',
            'services.*.description' => 'nullable|string|max:255',
            'services.*.employee_id' => [
                'nullable',
                'integer',
                Rule::exists(Employee::class, 'id')->where('pay_type', 'commission')
                    ->where('is_active', true)->whereNull('removed_at'),
            ],
            'services.*.quantity' => 'nullable|integer|min:1',
            'services.*.price' => 'required|numeric|min:0',
            'services.*.commission' => $this->user()->can('manage-shop') ? 'required|numeric|min:0' : 'nullable|numeric|min:0',
        ];
    }

    public function messages(): array
    {
        return [
            'customer_phone.regex' => 'Enter a phone number using digits, spaces or hyphens, with an optional + at the start.',
            'items.required_without' => 'Add at least one part or service to the sale.',
            'services.required_without' => 'Add at least one part or service to the sale.',
            'services.*.employee_id.exists' => 'Choose an active commission employee.',
        ];
    }
}

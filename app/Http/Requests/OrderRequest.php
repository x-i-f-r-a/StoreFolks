<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OrderRequest extends FormRequest
{
    /**
     * @return array<string, array<int, ValidationRule|string>|string>
     */
    public function rules(): array
    {
        $storeId = $this->attributes->get('store')?->id;
        $address = fn (string $prefix) => [
            "$prefix.name" => ['required_with:'.$prefix, 'nullable', 'string', 'max:150'],
            "$prefix.phone" => ['nullable', 'regex:/^[6-9]\d{9}$/'],
            "$prefix.line1" => ['required_with:'.$prefix, 'nullable', 'string', 'max:255'],
            "$prefix.line2" => ['nullable', 'string', 'max:255'],
            "$prefix.city" => ['required_with:'.$prefix, 'nullable', 'string', 'max:100'],
            "$prefix.state" => ['required_with:'.$prefix, 'nullable', Rule::in(config('storefolks.states'))],
            "$prefix.pincode" => ['required_with:'.$prefix, 'nullable', 'regex:/^[1-9]\d{5}$/'],
        ];

        return [
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.variant_id' => ['required', 'integer', Rule::exists('product_variants', 'id')->where('store_id', $storeId)],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10000'],

            'customer_id' => ['nullable', 'integer', Rule::exists('customers', 'id')->where('store_id', $storeId)],
            'customer' => ['nullable', 'array', 'max:8'],
            'customer.first_name' => ['nullable', 'string', 'max:100'],
            'customer.last_name' => ['nullable', 'string', 'max:100'],
            'customer.email' => ['nullable', 'email', 'max:255'],
            'customer.phone' => ['nullable', 'regex:/^[6-9]\d{9}$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'regex:/^[6-9]\d{9}$/'],

            'shipping_address' => ['nullable', 'array', 'max:12'],
            'billing_address' => ['nullable', 'array', 'max:12'],
            ...$address('shipping_address'),
            ...$address('billing_address'),

            'payment_method' => ['required', Rule::in(['cod', 'manual', 'razorpay', 'cashfree'])],
            'mark_paid' => ['boolean'],
            'notify_customer' => ['boolean'],
            'discount_code' => ['nullable', 'string', 'max:40'],
            'shipping_rate_id' => ['nullable', 'integer', Rule::exists('shipping_rates', 'id')->where('store_id', $storeId)],
            'shipping_amount' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'shipping_method' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'tags' => ['nullable', 'array', 'max:30'],
            'tags.*' => ['string', 'max:50'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'items.required' => 'Add at least one product.',
            'items.min' => 'Add at least one product.',
            '*.phone.regex' => 'Enter a valid 10-digit Indian mobile number.',
            '*.pincode.regex' => 'Enter a valid 6-digit PIN code.',
        ];
    }
}

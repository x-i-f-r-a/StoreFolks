<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    /**
     * @return array<string, array<int, ValidationRule|string>|string>
     */
    public function rules(): array
    {
        $storeId = $this->attributes->get('store')?->id;

        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:20000'],
            'status' => ['required', Rule::in(['draft', 'active', 'archived'])],
            'vendor' => ['nullable', 'string', 'max:255'],
            'product_type' => ['nullable', 'string', 'max:255'],
            'tags' => ['nullable', 'array', 'max:50'],
            'tags.*' => ['string', 'max:50'],
            'hsn_code' => ['nullable', 'regex:/^\d{4,8}$/'],
            'gst_rate' => ['required', 'integer', Rule::in(config('storefolks.gst_rates'))],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:320'],

            'category_ids' => ['nullable', 'array', 'max:50'],
            'category_ids.*' => ['integer', Rule::exists('categories', 'id')->where('store_id', $storeId)],

            'options' => ['nullable', 'array', 'max:3'],
            'options.*.name' => ['required', 'string', 'max:50'],
            'options.*.values' => ['required', 'array', 'min:1', 'max:50'],
            'options.*.values.*' => ['required', 'string', 'max:50'],

            'variants' => ['required', 'array', 'min:1', 'max:100'],
            'variants.*.id' => ['nullable', 'integer', 'min:1', 'max:4294967295'],
            'variants.*.option1' => ['nullable', 'string', 'max:50'],
            'variants.*.option2' => ['nullable', 'string', 'max:50'],
            'variants.*.option3' => ['nullable', 'string', 'max:50'],
            'variants.*.sku' => ['nullable', 'string', 'max:100'],
            'variants.*.barcode' => ['nullable', 'string', 'max:100'],
            'variants.*.price' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'variants.*.compare_at_price' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'variants.*.cost' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'variants.*.track_inventory' => ['boolean'],
            'variants.*.inventory_quantity' => ['integer', 'min:-100000', 'max:10000000'],
            'variants.*.allow_backorder' => ['boolean'],
            'variants.*.weight_grams' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'variants.*.requires_shipping' => ['boolean'],

            'images' => ['nullable', 'array', 'max:20'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'hsn_code.regex' => 'HSN code must be 4 to 8 digits.',
            'images.*.max' => 'Each image must be under 5 MB.',
            'images.*.image' => 'Only image files can be uploaded.',
        ];
    }
}

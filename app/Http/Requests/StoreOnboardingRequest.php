<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreOnboardingRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => Str::lower((string) $this->input('slug')),
            'gstin' => $this->filled('gstin') ? Str::upper(trim((string) $this->input('gstin'))) : null,
        ]);
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        $options = config('storefolks.onboarding');

        return [
            'selling_stage' => ['required', Rule::in(array_keys($options['selling_stages']))],
            'category' => ['required', Rule::in(array_keys($options['categories']))],
            'revenue_band' => ['required', Rule::in(array_keys($options['revenue_bands']))],

            'name' => ['required', 'string', 'min:2', 'max:60'],
            'slug' => [
                'required',
                'regex:/^[a-z0-9][a-z0-9-]{1,28}[a-z0-9]$/',
                Rule::notIn(config('storefolks.reserved_slugs')),
                // demo-<theme> addresses belong to the platform's own demo stores.
                'not_regex:/^demo-/',
                Rule::unique('stores', 'slug'),
            ],

            'phone' => ['nullable', 'regex:/^[6-9]\d{9}$/'],
            'legal_name' => ['nullable', 'string', 'max:120'],
            'gstin' => ['nullable', 'regex:/^\d{2}[A-Z]{5}\d{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/'],
            'address_line' => ['nullable', 'string', 'max:200'],
            'city' => ['nullable', 'string', 'max:80'],
            'state' => ['nullable', Rule::in(config('storefolks.states'))],
            'pincode' => ['nullable', 'regex:/^[1-9]\d{5}$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slug.regex' => 'Use 3 to 30 lowercase letters, numbers or hyphens.',
            'slug.not_in' => 'This address is reserved. Please choose another.',
            'slug.not_regex' => 'This address is reserved. Please choose another.',
            'slug.unique' => 'This address is already taken.',
            'phone.regex' => 'Enter a valid 10-digit Indian mobile number.',
            'gstin.regex' => 'Enter a valid 15-character GSTIN.',
            'pincode.regex' => 'Enter a valid 6-digit PIN code.',
        ];
    }
}

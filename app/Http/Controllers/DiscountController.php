<?php

namespace App\Http\Controllers;

use App\Models\Discount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class DiscountController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('discounts/index', [
            'discounts' => Discount::query()->latest('id')->paginate(20),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('discounts/form', ['discount' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        Discount::create($this->validated($request));

        return to_route('discounts.index')->toast('Discount created.');
    }

    public function edit(Discount $discount): Response
    {
        return Inertia::render('discounts/form', ['discount' => $discount]);
    }

    public function update(Request $request, Discount $discount): RedirectResponse
    {
        $discount->update($this->validated($request, $discount));

        return to_route('discounts.index')->toast('Discount saved.');
    }

    public function destroy(Discount $discount): RedirectResponse
    {
        $discount->delete();

        return to_route('discounts.index')->toast('Discount deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Discount $discount = null): array
    {
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);

        $data = $request->validate([
            'code' => [
                'required', 'string', 'max:40', 'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('discounts', 'code')->where('store_id', $request->attributes->get('store')->id)->ignore($discount),
            ],
            'title' => ['nullable', 'string', 'max:255'],
            'type' => ['required', Rule::in(['percentage', 'fixed', 'free_shipping'])],
            'value' => ['required_unless:type,free_shipping', 'nullable', 'integer', 'min:0', 'max:1000000000'],
            'min_subtotal' => ['nullable', 'integer', 'min:0'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'once_per_customer' => ['boolean'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', ...($request->filled('starts_at') ? ['after:starts_at'] : [])],
            'is_active' => ['boolean'],
        ], ['code.regex' => 'Use only letters, numbers, hyphens and underscores.']);

        if ($data['type'] === 'percentage' && (($data['value'] ?? 0) > 100 || ($data['value'] ?? 0) < 1)) {
            throw ValidationException::withMessages(['value' => 'Percentage must be between 1 and 100.']);
        }

        $data['value'] = $data['type'] === 'free_shipping' ? 0 : (int) $data['value'];

        return $data;
    }
}

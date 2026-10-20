<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\ShippingRate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ShippingRateController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('settings/shipping', [
            'rates' => ShippingRate::query()->orderBy('price')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        ShippingRate::create($this->validated($request));

        return back()->toast('Shipping rate added.');
    }

    public function update(Request $request, ShippingRate $rate): RedirectResponse
    {
        $rate->update($this->validated($request));

        return back()->toast('Shipping rate saved.');
    }

    public function destroy(ShippingRate $rate): RedirectResponse
    {
        $rate->delete();

        return back()->toast('Shipping rate removed.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'price' => ['required', 'integer', 'min:0', 'max:100000000'],
            'min_subtotal' => ['nullable', 'integer', 'min:0'],
            'max_subtotal' => ['nullable', 'integer', 'gte:min_subtotal'],
            'is_active' => ['boolean'],
        ]);
    }
}

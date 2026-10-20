<?php

namespace App\Apps\Offers\Http;

use App\Apps\Offers\Models\StoreOffer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class OfferAdminController
{
    /** The most offers a store can keep; the product page shows the first eight that apply. */
    private const LIMIT = 30;

    public function index(): Response
    {
        return Inertia::render('apps/offers/index', [
            'offers' => StoreOffer::query()->orderBy('position')->orderBy('id')->get()->map(fn (StoreOffer $o) => [
                'id' => $o->id, 'kind' => $o->kind, 'title' => $o->title, 'text' => $o->text, 'terms' => $o->terms, 'code' => $o->code,
                'min_amount' => $o->min_amount, 'is_active' => $o->is_active,
            ])->all(),
            'kinds' => collect(StoreOffer::KINDS)->map(fn ($label, $value) => ['value' => $value, 'label' => $label])->values()->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (StoreOffer::query()->count() >= self::LIMIT) {
            return back()->withErrors(['title' => 'You can keep up to '.self::LIMIT.' offers. Delete one to add another.']);
        }

        StoreOffer::query()->create($this->data($request) + ['position' => (int) StoreOffer::query()->max('position') + 1]);

        return back()->toast('Offer added.');
    }

    public function update(Request $request, StoreOffer $offer): RedirectResponse
    {
        $offer->update($this->data($request));

        return back()->toast('Offer saved.');
    }

    public function destroy(StoreOffer $offer): RedirectResponse
    {
        $offer->delete();

        return back()->toast('Offer deleted.');
    }

    /** @return array<string, mixed> */
    private function data(Request $request): array
    {
        $data = $request->validate([
            'kind' => ['required', Rule::in(array_keys(StoreOffer::KINDS))],
            'title' => ['required', 'string', 'max:80'],
            'text' => ['nullable', 'string', 'max:240'],
            'terms' => ['nullable', 'string', 'max:500'],
            'code' => ['nullable', 'string', 'max:40', 'regex:/^[A-Za-z0-9_-]+$/'],
            'min_amount' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'is_active' => ['boolean'],
        ], ['code.regex' => 'A code can only have letters, numbers, dashes and underscores.']);

        return [...$data, 'code' => isset($data['code']) ? strtoupper($data['code']) : null, 'is_active' => (bool) ($data['is_active'] ?? true)];
    }
}

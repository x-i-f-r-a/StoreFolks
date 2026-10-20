<?php

namespace App\Apps\Restaurant\Http;

use App\Apps\Restaurant\OrderTypes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** What a shopper does on the store: pick delivery, takeaway or dine-in, or arrive from a table's QR code. */
class OrderTypeController
{
    public function __construct(private OrderTypes $types) {}

    public function choose(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(OrderTypes::TYPES))],
            'table' => ['nullable', 'string', 'max:12'],
        ]);

        $this->types->set($this->types->store(), $data['type'], $data['table'] ?? null);

        return back();
    }

    /** The address printed on a table's QR code: it sets dine-in and the table, then opens the menu. */
    public function table(string $table): RedirectResponse
    {
        $this->types->set($this->types->store(), 'dine_in', $table);

        return redirect('/');
    }
}

<?php

namespace App\Apps\CashOnDelivery\Http;

use App\Apps\CashOnDelivery\Rules;
use App\Models\Category;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** The merchant's rules for cash on delivery, and a short look at how those orders are going. */
class CodController
{
    public function show(Request $request): Response
    {
        $store = $request->attributes->get('store');
        $since = now()->subDays(30);
        $cod = fn () => Order::query()->where('payment_method', 'cod')->where('placed_at', '>=', $since);

        return Inertia::render('apps/cash-on-delivery/index', [
            'rules' => Rules::for($store),
            'states' => config('storefolks.states'),
            'categories' => Category::query()->orderBy('title')->get(['id', 'title']),
            // What cash orders did over the last 30 days: the number that matters most is how many never reach the customer.
            'stats' => [
                'orders' => $cod()->count(),
                'cancelled' => $cod()->where('status', 'cancelled')->count(),
                'paid' => $cod()->where('payment_status', 'paid')->count(),
                'waiting' => $cod()->where('status', 'open')->where('payment_status', 'pending')->count(),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $store = $request->attributes->get('store');
        $d = $request->validate([
            'enabled' => ['required', 'boolean'],
            'label' => ['required', 'string', 'min:2', 'max:40'],
            'note' => ['nullable', 'string', 'max:160'],
            'fee_type' => ['required', Rule::in(['none', 'flat', 'percent'])],
            'fee_amount' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'free_above' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'min_order' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'max_order' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'states' => ['array', 'max:40'],
            'states.*' => ['string', Rule::in(config('storefolks.states'))],
            'allow_pincodes' => ['nullable', 'string', 'max:20000'],
            'block_pincodes' => ['nullable', 'string', 'max:20000'],
            'block_contacts' => ['nullable', 'string', 'max:20000'],
            'max_open_per_phone' => ['required', 'integer', 'min:0', 'max:20'],
            'exclude_categories' => ['array', 'max:100'],
            'exclude_categories.*' => ['integer', 'min:1', 'max:4294967295'],
        ], ['label.required' => 'Give the payment method a name shoppers will see.']);

        if ($d['fee_type'] === 'percent' && $d['fee_amount'] > 50) {
            return back()->withErrors(['fee_amount' => 'A percentage fee cannot be more than 50.']);
        }

        if ($d['min_order'] > 0 && $d['max_order'] > 0 && $d['max_order'] < $d['min_order']) {
            return back()->withErrors(['max_order' => 'The largest order must be at least the smallest.']);
        }

        $pins = fn (?string $text) => array_values(array_unique(array_filter(preg_split('/[\s,;]+/', (string) $text) ?: [], fn ($p) => preg_match('/^[1-9]\d{5}$/', $p))));
        $contacts = fn (?string $text) => array_values(array_unique(array_filter(array_map(
            fn ($c) => filter_var(strtolower(trim($c)), FILTER_VALIDATE_EMAIL) ? strtolower(trim($c)) : Rules::digits($c),
            // One per line (or comma): a number may contain spaces, like +91 98765 43210.
            preg_split('/[
,;]+/', (string) $text) ?: [],
        ))));

        $store->updateSettings(['cod' => [
            'enabled' => (bool) $d['enabled'],
            'label' => trim($d['label']),
            'note' => trim((string) ($d['note'] ?? '')),
            'fee_type' => $d['fee_type'],
            'fee_amount' => $d['fee_type'] === 'none' ? 0 : ($d['fee_type'] === 'percent' ? (float) $d['fee_amount'] : (int) $d['fee_amount']),
            'free_above' => (int) $d['free_above'],
            'min_order' => (int) $d['min_order'],
            'max_order' => (int) $d['max_order'],
            'states' => array_values($d['states'] ?? []),
            'allow_pincodes' => $pins($d['allow_pincodes'] ?? null),
            'block_pincodes' => $pins($d['block_pincodes'] ?? null),
            'block_contacts' => $contacts($d['block_contacts'] ?? null),
            'max_open_per_phone' => (int) $d['max_open_per_phone'],
            'exclude_categories' => array_values(array_map('intval', $d['exclude_categories'] ?? [])),
        ]]);

        return back()->toast('Cash on delivery rules saved.');
    }
}

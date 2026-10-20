<?php

namespace App\Apps\StoreCredit\Http;

use App\Apps\StoreCredit\CreditService;
use App\Apps\StoreCredit\Models\CreditEntry;
use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/** The merchant's view of store credit: who holds how much, what happened lately, and a way to add or remove credit by hand. */
class CreditAdminController
{
    public function index(Request $request): Response
    {
        $q = trim((string) $request->query('q'));

        $members = Customer::query()
            ->select('customers.*', DB::raw('(select coalesce(sum(amount), 0) from credit_entries where credit_entries.customer_id = customers.id) as credit'))
            ->whereExists(fn ($w) => $w->select(DB::raw(1))->from('credit_entries')->whereColumn('credit_entries.customer_id', 'customers.id'))
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('email', 'like', "%$q%")->orWhere('first_name', 'like', "%$q%")->orWhere('last_name', 'like', "%$q%")))
            ->orderByDesc('credit')
            ->paginate(20)->withQueryString()
            ->through(fn ($c) => ['id' => $c->id, 'name' => $c->full_name, 'email' => $c->email, 'credit' => (int) $c->credit]);

        return Inertia::render('apps/store-credit/index', [
            'members' => $members,
            'filters' => ['q' => $q ?: null],
            'totals' => [
                'outstanding' => max(0, (int) CreditEntry::query()->sum('amount')),
                'members' => CreditEntry::query()->distinct()->count('customer_id'),
                'given' => (int) CreditEntry::query()->whereIn('reason', ['adjust', 'refund'])->where('amount', '>', 0)->sum('amount'),
                'spent' => abs((int) CreditEntry::query()->where('reason', 'redeem')->sum('amount')),
            ],
            'recent' => CreditEntry::query()->with('customer:id,first_name,last_name,email')->latest('id')->limit(10)->get()->map(fn (CreditEntry $e) => [
                'id' => $e->id, 'customer' => $e->customer?->full_name ?: $e->customer?->email, 'amount' => $e->amount, 'note' => $e->note, 'date' => $e->created_at?->toIso8601String(),
            ])->all(),
        ]);
    }

    /** Add or remove credit by hand, with a note the shopper sees in their history. */
    public function adjust(Request $request, CreditService $credit): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'amount' => ['required', 'integer', 'not_in:0', 'between:-100000000,100000000'],
            'note' => ['nullable', 'string', 'max:120'],
        ], ['email.required' => 'Enter the shopper\'s email.']);

        $customer = Customer::query()->where('email', strtolower($data['email']))->first();

        if (! $customer) {
            return back()->withErrors(['email' => 'No customer has that email.']);
        }

        $credit->adjust($customer, (int) $data['amount'], 'adjust', ($data['note'] ?? null) ?: 'Adjusted by the store');

        return back()->toast(($data['amount'] > 0 ? 'Added ₹' : 'Removed ₹').number_format(abs($data['amount']) / 100, 2).' credit.');
    }
}

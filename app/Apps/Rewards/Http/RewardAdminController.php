<?php

namespace App\Apps\Rewards\Http;

use App\Apps\Rewards\Models\RewardEntry;
use App\Apps\Rewards\RewardService;
use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/** The merchant's view of coins: who holds how many, what happened lately, and a way to add or remove coins by hand. */
class RewardAdminController
{
    public function index(Request $request, RewardService $rewards): Response
    {
        $q = trim((string) $request->query('q'));

        $members = Customer::query()
            ->select('customers.*', DB::raw('(select coalesce(sum(points), 0) from reward_entries where reward_entries.customer_id = customers.id) as coins'))
            ->whereExists(fn ($w) => $w->select(DB::raw(1))->from('reward_entries')->whereColumn('reward_entries.customer_id', 'customers.id'))
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('email', 'like', "%$q%")->orWhere('first_name', 'like', "%$q%")->orWhere('last_name', 'like', "%$q%")))
            ->orderByDesc('coins')
            ->paginate(20)->withQueryString()
            ->through(fn ($c) => ['id' => $c->id, 'name' => $c->full_name, 'email' => $c->email, 'coins' => (int) $c->coins]);

        return Inertia::render('apps/rewards/index', [
            'members' => $members,
            'filters' => ['q' => $q ?: null],
            'totals' => [
                'outstanding' => max(0, (int) RewardEntry::query()->sum('points')),
                'members' => RewardEntry::query()->distinct()->count('customer_id'),
                'earned' => (int) RewardEntry::query()->where('points', '>', 0)->sum('points'),
                'spent' => abs((int) RewardEntry::query()->where('reason', 'redeem')->sum('points')),
            ],
            'recent' => RewardEntry::query()->with('customer:id,first_name,last_name,email')->latest('id')->limit(10)->get()->map(fn (RewardEntry $e) => [
                'id' => $e->id, 'customer' => $e->customer?->full_name ?: $e->customer?->email, 'points' => $e->points, 'note' => $e->note, 'reason' => $e->reason, 'date' => $e->created_at?->toIso8601String(),
            ])->all(),
        ]);
    }

    /** Add or remove coins by hand, with a note the shopper sees in their history. */
    public function adjust(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'points' => ['required', 'integer', 'not_in:0', 'between:-1000000,1000000'],
            'note' => ['nullable', 'string', 'max:120'],
        ], ['email.required' => 'Enter the shopper\'s email.']);

        $customer = Customer::query()->where('email', strtolower($data['email']))->first();

        if (! $customer) {
            return back()->withErrors(['email' => 'No customer has that email.']);
        }

        RewardEntry::query()->create(['customer_id' => $customer->id, 'points' => (int) $data['points'], 'reason' => 'adjust', 'note' => ($data['note'] ?? null) ?: 'Adjusted by the store']);

        return back()->toast(($data['points'] > 0 ? 'Added ' : 'Removed ').abs($data['points']).' coins.');
    }
}

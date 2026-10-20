<?php

namespace App\Http\Controllers;

use App\Domains\StoreResolver;
use App\Models\Cart;
use App\Support\CurrentStore;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AbandonedCartController extends Controller
{
    public function index(Request $request, StoreResolver $resolver): Response
    {
        $contact = $request->query('filter') === 'contact';
        // Recovery links use the store's own address, never a platform one.
        $site = $request->getScheme().'://'.$resolver->canonicalHost(app(CurrentStore::class)->get());

        $carts = Cart::query()->abandoned()
            ->when($contact, fn ($q) => $q->where(fn ($w) => $w->whereNotNull('email')->orWhereNotNull('phone')))
            ->latest('last_activity_at')
            ->paginate(25)->withQueryString()
            ->through(fn (Cart $c) => [
                'id' => $c->id, 'name' => $c->name, 'email' => $c->email, 'phone' => $c->phone,
                'items' => $c->items, 'item_count' => $c->item_count, 'subtotal' => $c->subtotal,
                'reached_checkout' => $c->checkout_started_at !== null,
                'last_activity_at' => $c->last_activity_at->toIso8601String(),
                'recovery_url' => $site.'/cart/recover/'.$c->token,
            ]);

        $open = Cart::query()->abandoned();

        return Inertia::render('abandoned/index', [
            'carts' => $carts,
            'filters' => ['filter' => $contact ? 'contact' : 'all'],
            'totals' => ['count' => (clone $open)->count(), 'value' => (int) (clone $open)->sum('subtotal')],
        ]);
    }
}

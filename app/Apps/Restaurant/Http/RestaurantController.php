<?php

namespace App\Apps\Restaurant\Http;

use App\Apps\Restaurant\Launcher;
use App\Apps\Restaurant\Pos;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShippingRate;
use App\Models\StoreTheme;
use App\Platform\Apps\AppGate;
use App\Support\Media;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** The restaurant's two pages: launch the online store, and the counter (POS). */
class RestaurantController
{
    public function __construct(private Launcher $launcher, private Pos $pos) {}

    public function launch(Request $request): Response
    {
        $store = $request->attributes->get('store');
        $theme = StoreTheme::query()->first();

        return Inertia::render('apps/restaurant/launch', [
            'form' => [
                'name' => $store->name,
                'phone' => $store->phone,
                'color' => $theme?->tokens['brand'] ?? '#b4492b',
                'logo' => Media::url($theme?->regions['header']['props']['logo']['path'] ?? null),
            ],
            'launched' => $theme?->theme_slug === 'tablefresh' && ($theme->regions['header']['props']['logo'] ?? null) !== null,
            'storeUrl' => (parse_url((string) config('app.url'), PHP_URL_SCHEME) ?: 'https').'://'.$store->domain(),
            'steps' => [
                'products' => Product::query()->where('status', 'active')->count(),
                'categories' => Category::query()->count(),
                'shipping' => ShippingRate::query()->count(),
                // Cash on delivery counts, and so does any app that takes online payments.
                'payments' => collect(['cash-on-delivery', 'razorpay', 'cashfree', 'storefolks-pay'])->filter(fn ($id) => app(AppGate::class)->enabled($id, $store->id))->values()->all(),
            ],
        ]);
    }

    public function launchStore(Request $request): RedirectResponse
    {
        $store = $request->attributes->get('store');
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:60'],
            'phone' => ['nullable', 'regex:/^[6-9]\d{9}$/'],
            'color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp,svg', 'max:2048'],
        ], ['phone.regex' => 'Enter a valid 10-digit Indian mobile number.']);

        $this->launcher->launch($store, $data, $request->file('logo'));

        return back()->toast('Your restaurant is online.');
    }

    public function counter(Request $request): Response
    {
        $products = Product::query()->where('status', 'active')->with(['variants', 'images', 'categories:id'])->orderBy('title')->limit(400)->get();
        $today = Order::query()->where('source', 'pos')->where('placed_at', '>=', now()->startOfDay())->where('status', '!=', 'cancelled');

        return Inertia::render('apps/restaurant/pos', [
            'categories' => Category::query()->orderBy('title')->get(['id', 'title']),
            'products' => $products->map(fn (Product $p) => [
                'id' => $p->id,
                'title' => $p->title,
                'image' => $p->images->first()?->url,
                'categoryIds' => $p->categories->pluck('id')->all(),
                'variants' => $p->variants->map(fn ($v) => ['id' => $v->id, 'title' => $v->title === 'Default Title' ? null : $v->title, 'price' => $v->price, 'left' => $v->track_inventory && ! $v->allow_backorder ? $v->inventory_quantity : null])->all(),
            ])->all(),
            'sold' => $request->session()->pull('pos.sold'),
            'types' => Pos::TYPES,
            'payments' => Pos::PAYMENTS,
            'today' => ['orders' => (clone $today)->count(), 'total' => (int) (clone $today)->sum('total')],
            'recent' => Order::query()->where('source', 'pos')->latest('id')->limit(6)->get(['id', 'number', 'total', 'payment_method', 'payment_status', 'notes', 'placed_at']),
            'tabs' => Order::query()->where('source', 'pos')->where('payment_status', 'pending')->where('status', '!=', 'cancelled')->latest('id')->limit(30)->get(['id', 'number', 'total', 'notes']),
            'settle' => Pos::SETTLE,
        ]);
    }

    public function sell(Request $request): RedirectResponse
    {
        $store = $request->attributes->get('store');
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:60'],
            'items.*.variant_id' => ['required', 'integer', 'min:1', 'max:4294967295'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
            'type' => ['required', Rule::in(array_keys(Pos::TYPES))],
            'table' => ['nullable', 'string', 'max:12'],
            'name' => ['nullable', 'string', 'max:60'],
            'phone' => ['nullable', 'regex:/^[6-9]\d{9}$/'],
            'payment' => ['required', Rule::in(array_keys(Pos::PAYMENTS))],
            'notes' => ['nullable', 'string', 'max:200'],
        ], ['items.required' => 'Add something to the order first.', 'phone.regex' => 'Enter a valid 10-digit mobile number.']);

        $order = $this->pos->sell($store, $data, $request->user());

        $request->session()->put('pos.sold', ['id' => $order->id, 'number' => $order->number, 'total' => $order->total]);

        return back();
    }

    public function receipt(Order $order): Response
    {
        abort_unless($order->source === 'pos', 404);

        $order->load('items');
        $store = $order->store;

        return Inertia::render('apps/restaurant/receipt', [
            'store' => $store->only(['name', 'phone', 'legal_name', 'gstin', 'address_line', 'city', 'state', 'pincode']),
            'order' => [
                'number' => $order->number,
                'placed_at' => $order->placed_at?->toIso8601String(),
                'notes' => $order->notes,
                'payment' => $order->payment_status === 'paid' ? (Pos::PAYMENTS[$order->payment_method] ?? $order->payment_method) : 'Payment due',
                'prices_include_tax' => $order->prices_include_tax,
                'subtotal' => $order->subtotal,
                'discount_total' => $order->discount_total,
                'tax_total' => $order->tax_total,
                'total' => $order->total,
                'items' => $order->items->map(fn ($i) => ['title' => $i->title, 'variant_title' => $i->variant_title, 'quantity' => $i->quantity, 'total' => $i->total])->all(),
            ],
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\OrderRequest;
use App\Models\Order;
use App\Models\ShippingRate;
use App\Services\OrderService;
use App\Services\TaxCalculator;
use App\Shipping\ShippingRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function __construct(private OrderService $orders) {}

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'view' => ['nullable', Rule::in(['open', 'unfulfilled', 'unpaid', 'closed', 'cancelled'])],
        ]);

        $orders = Order::query()
            ->with('customer:id,first_name,last_name')
            ->withSum('items as items_count', 'quantity')
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(function ($q) use ($term) {
                $q->where('number', ltrim($term, '#'))
                    ->orWhere('email', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%")
                    ->orWhereHas('customer', fn ($c) => $c->where('first_name', 'like', "%{$term}%")->orWhere('last_name', 'like', "%{$term}%"));
            }))
            ->when($filters['view'] ?? null, fn ($q, $view) => match ($view) {
                'open' => $q->where('status', 'open'),
                'unfulfilled' => $q->where('status', '!=', 'cancelled')->where('fulfillment_status', '!=', 'fulfilled'),
                'unpaid' => $q->where('status', '!=', 'cancelled')->where('payment_status', 'pending'),
                'closed' => $q->where('status', 'closed'),
                'cancelled' => $q->where('status', 'cancelled'),
            })
            ->latest('placed_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('orders/index', [
            'orders' => $orders,
            'filters' => $filters + ['q' => null, 'view' => null],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('orders/create', [
            'shippingRates' => ShippingRate::query()->where('is_active', true)->get(['id', 'name', 'price', 'min_subtotal', 'max_subtotal']),
            'states' => config('storefolks.states'),
        ]);
    }

    public function store(OrderRequest $request): RedirectResponse
    {
        $order = $this->orders->create($request->attributes->get('store'), $request->validated(), $request->user());

        return to_route('orders.show', $order)->toast("Order #{$order->number} created.");
    }

    public function show(Request $request, Order $order): Response
    {
        $order->load(['customer', 'items', 'events.user:id,name', 'fulfillments', 'refunds']);

        return Inertia::render('orders/show', [
            'order' => $order,
            // Couriers set up for this store, offered when shipping.
            'carriers' => app(ShippingRegistry::class)->available($request->attributes->get('store')),
            'tax' => TaxCalculator::split($order->tax_total, $order->is_interstate),
            'cancelReasons' => ['Customer changed or cancelled order', 'Out of stock', 'Fraud or suspicious order', 'Payment issue', 'Other'],
        ]);
    }
}

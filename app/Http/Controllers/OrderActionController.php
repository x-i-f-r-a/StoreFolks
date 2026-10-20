<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\OrderService;
use App\Shipping\ShippingFlow;
use App\Services\TaxCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OrderActionController extends Controller
{
    public function __construct(private OrderService $orders) {}

    public function markPaid(Request $request, Order $order): RedirectResponse
    {
        $this->orders->markPaid($order, $request->user());

        return back()->toast('Payment marked as received.');
    }

    public function fulfill(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.order_item_id' => ['required', 'integer', 'min:1', 'max:4294967295'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'tracking_company' => ['nullable', 'string', 'max:100'],
            'tracking_number' => ['nullable', 'string', 'max:100'],
            'tracking_url' => ['nullable', 'url', 'max:500'],
            'carrier' => ['nullable', 'string', 'max:40'],
            'notify_customer' => ['boolean'],
        ]);

        // A courier app books the shipment and supplies the tracking itself.
        if (filled($data['carrier'] ?? null)) {
            app(ShippingFlow::class)->ship($order, $request->attributes->get('store'), $data['items'], $data['carrier'], $request->user(), $data['notify_customer'] ?? true);

            return back()->toast('Shipment booked and items fulfilled.');
        }

        $this->orders->fulfill(
            $order,
            $data['items'],
            collect($data)->only(['tracking_company', 'tracking_number', 'tracking_url'])->all(),
            $request->user(),
            $data['notify_customer'] ?? true,
        );

        return back()->toast('Items fulfilled.');
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
            'restock' => ['boolean'],
            'notify_customer' => ['boolean'],
        ]);

        $this->orders->cancel($order, $data['reason'] ?? null, $data['restock'] ?? true, $request->user(), $data['notify_customer'] ?? true);

        return back()->toast('Order cancelled.');
    }

    public function refund(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'reason' => ['nullable', 'string', 'max:255'],
            'restock' => ['boolean'],
            'items' => ['nullable', 'array', 'max:200'],
            'items.*.order_item_id' => ['required', 'integer', 'min:1', 'max:4294967295'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'notify_customer' => ['boolean'],
        ]);

        $this->orders->refund(
            $order,
            $data['amount'],
            $data['items'] ?? [],
            $data['restock'] ?? false,
            $data['reason'] ?? null,
            $request->user(),
            $data['notify_customer'] ?? true,
        );

        return back()->toast('Refund recorded.');
    }

    public function note(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate(['note' => ['required', 'string', 'max:1000']]);

        $this->orders->addNote($order, $data['note'], $request->user());

        return back();
    }

    public function invoice(Request $request, Order $order): Response
    {
        $store = $request->attributes->get('store');
        $order->load(['items', 'customer']);

        return Inertia::render('orders/invoice', [
            'order' => $order,
            'seller' => $store->only(['name', 'legal_name', 'gstin', 'address_line', 'city', 'state', 'pincode', 'phone']),
            'tax' => TaxCalculator::split($order->tax_total, $order->is_interstate),
        ]);
    }
}

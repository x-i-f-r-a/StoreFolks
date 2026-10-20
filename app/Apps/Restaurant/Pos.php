<?php

namespace App\Apps\Restaurant;

use App\Models\Order;
use App\Models\Store;
use App\Models\User;
use App\Services\OrderService;

/**
 * A counter sale: a normal order, so stock, GST, reports and refunds all work. Paid now it is settled at once; "pay later" keeps a tab open
 * (a table that eats first and pays at the end) until it is collected. Either way it goes to the kitchen, whose last step completes it.
 */
class Pos
{
    public const TYPES = ['dine_in' => 'Dine-in', 'takeaway' => 'Takeaway', 'delivery' => 'Delivery'];

    public const PAYMENTS = ['cash' => 'Cash', 'upi' => 'UPI', 'card' => 'Card', 'later' => 'Pay later'];

    /** How a tab is settled. */
    public const SETTLE = ['cash' => 'Cash', 'upi' => 'UPI', 'card' => 'Card'];

    public function __construct(private OrderService $orders) {}

    /**
     * @param  array{items: array<int, array{variant_id: int, quantity: int}>, type: string, table?: ?string, name?: ?string, phone?: ?string, payment: string, notes?: ?string}  $data
     */
    public function sell(Store $store, array $data, ?User $actor): Order
    {
        $where = self::TYPES[$data['type']].(filled($data['table'] ?? null) ? ' · Table '.$data['table'] : '');
        $notes = trim($where.(filled($data['name'] ?? null) ? ' · '.$data['name'] : '').(filled($data['notes'] ?? null) ? "\n".$data['notes'] : ''));

        $order = $this->orders->create($store, [
            'items' => $data['items'],
            'payment_method' => $data['payment'],
            'phone' => $data['phone'] ?? null,
            'notes' => $notes,
            'tags' => ['pos', $data['type']],
            'mark_paid' => $data['payment'] !== 'later',
        ], $actor, 'pos');

        return $order->refresh();
    }

    /** Settle an open tab. */
    public function collect(Order $order, string $method, ?User $actor): Order
    {
        $order->update(['payment_method' => $method]);

        return $this->orders->markPaid($order, $actor);
    }
}

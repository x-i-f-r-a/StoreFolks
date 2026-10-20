<?php

namespace App\Apps\Restaurant;

use App\Apps\Restaurant\Models\Ticket;
use App\Mail\Store\KitchenUpdate;
use App\Models\Order;
use App\Models\User;
use App\Platform\Apps\AppInstaller;
use App\Services\OrderService;
use Illuminate\Support\Facades\Mail;

/**
 * The kitchen's view of an order: new, preparing, ready, done. Moving a ticket on is what the customer sees on their order page,
 * and finishing it completes the order (handed over, served or delivered), so reports and stock follow with no extra step.
 */
class Kitchen
{
    public const STAGES = ['new', 'preparing', 'ready', 'done'];

    /** What each stage is called to the customer, by order type. */
    private const WORDS = [
        'delivery' => ['Order received', 'Being prepared', 'Out for delivery', 'Delivered'],
        'takeaway' => ['Order received', 'Being prepared', 'Ready to collect', 'Collected'],
        'dine_in' => ['Order received', 'Being prepared', 'On its way to your table', 'Served'],
    ];

    public function __construct(private OrderService $orders, private AppInstaller $settings) {}

    /** A ticket for a food order, made once. Orders without a food type (no tag) are left alone. */
    public function open(Order $order): ?Ticket
    {
        $type = collect($order->tags ?? [])->first(fn ($tag) => isset(OrderTypes::TYPES[$tag]));

        if ($type === null) {
            return null;
        }

        preg_match('/Table ([A-Za-z0-9-]{1,12})/', (string) $order->notes, $table);

        return Ticket::query()->firstOrCreate(['order_id' => $order->id], [
            'store_id' => $order->store_id,
            'type' => $type,
            'table_name' => $table[1] ?? null,
        ]);
    }

    public function move(Ticket $ticket, string $stage, ?User $actor): Ticket
    {
        $order = $ticket->order;

        if (! in_array($stage, self::STAGES, true) || $order->isCancelled()) {
            return $ticket;
        }

        $before = $ticket->stage;
        $at = now();
        $ticket->fill([
            'stage' => $stage,
            'preparing_at' => $ticket->preparing_at ?? ($stage !== 'new' ? $at : null),
            'ready_at' => $ticket->ready_at ?? (in_array($stage, ['ready', 'done'], true) ? $at : null),
            'done_at' => $stage === 'done' ? $at : null,
        ])->save();

        $this->orders->event($order, 'kitchen', 'Kitchen: '.self::WORDS[$ticket->type][array_search($stage, self::STAGES, true)].'.', $actor);

        // "Out for delivery" and "ready to collect" are the moments a customer wants an email; dine-in guests are already at the table.
        if ($stage === 'ready' && $before !== 'ready' && in_array($ticket->type, ['delivery', 'takeaway'], true) && $this->settings->setting($order->store, 'restaurant', 'kitchen_emails', true)) {
            $this->email($order, $ticket->type);
        }

        // The kitchen's own emails above replace the generic "shipped" email, so completing an order never sends one.
        if ($stage === 'done' && $order->fulfillment_status !== 'fulfilled') {
            $this->orders->fulfill($order, $order->items->map(fn ($i) => ['order_item_id' => $i->id, 'quantity' => $i->quantity])->all(), [], $actor, notifyCustomer: false);
        }

        return $ticket;
    }

    private function email(Order $order, string $type): void
    {
        if (! $order->email || ! filter_var($order->email, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        try {
            Mail::to($order->email)->queue(new KitchenUpdate($order, $type));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /**
     * The progress strip on the customer's order page. Null when there is nothing to track (not a food order, or cancelled).
     *
     * @return array{type: string, table: ?string, stage: string, label: string, steps: array<int, array{label: string, state: string}>, finished: bool}|null
     */
    public function tracker(Order $order): ?array
    {
        $ticket = Ticket::query()->where('order_id', $order->id)->first();

        if (! $ticket || $order->isCancelled()) {
            return null;
        }

        $at = array_search($ticket->stage, self::STAGES, true);
        $steps = [];

        foreach (self::WORDS[$ticket->type] as $i => $label) {
            $steps[] = ['label' => $label, 'state' => $i < $at || $ticket->stage === 'done' ? 'done' : ($i === $at ? 'current' : 'next')];
        }

        return ['type' => $ticket->type, 'table' => $ticket->table_name, 'stage' => $ticket->stage, 'label' => self::WORDS[$ticket->type][$at], 'steps' => $steps, 'finished' => $ticket->stage === 'done'];
    }
}

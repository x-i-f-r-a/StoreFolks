<?php

namespace App\Apps\Returns;

use App\Apps\Returns\Models\ReturnRequest;
use App\Domains\StoreResolver;
use App\Mail\Store\StoreMessage;
use App\Models\Order;
use App\Models\Store;
use App\Models\User;
use App\Platform\Apps\AppInstaller;
use App\Services\OrderService;
use Illuminate\Database\Eloquent\Builder;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

/** The life of a return: ask, decide, receive, then refund the money or send a replacement. */
class ReturnService
{
    private const APP = 'returns';

    public function __construct(private AppInstaller $settings, private OrderService $orders) {}

    public function setting(Store $store, string $key, mixed $default): mixed
    {
        return $this->settings->setting($store, self::APP, $key, $default);
    }

    /** Days after delivery a shopper can still ask. 0 turns returns off. */
    public function windowDays(Store $store): int
    {
        return max(0, min(365, (int) $this->setting($store, 'window_days', 7)));
    }

    /** @return array<int, string> The kinds of request the store allows. */
    public function kinds(Store $store): array
    {
        return array_values(array_filter([
            $this->setting($store, 'allow_refund', true) ? 'refund' : null,
            $this->setting($store, 'allow_replacement', true) ? 'replacement' : null,
        ]));
    }

    /** When the shopper received it: the last delivery, else the last shipment. */
    public function deliveredAt(Order $order): ?CarbonInterface
    {
        $order->loadMissing('fulfillments');

        return $order->fulfillments->map(fn ($f) => $f->delivered_at ?? $f->shipped_at ?? $f->created_at)->max();
    }

    /** Why this order cannot be returned, or null when it can. */
    public function refusal(Order $order): ?string
    {
        $store = $order->store;
        $days = $this->windowDays($store);

        if ($days === 0 || $this->kinds($store) === []) {
            return 'This store is not taking returns right now.';
        }

        if ($order->status === 'cancelled' || ! in_array($order->fulfillment_status, ['fulfilled', 'partial'], true)) {
            return 'Returns open once your order has shipped.';
        }

        if ($this->deliveredAt($order)?->addDays($days)->isPast()) {
            return "The {$days}-day return window for this order has closed.";
        }

        if ($this->open($order)->exists()) {
            return 'You already have a request open for this order.';
        }

        return $this->returnable($order) === [] ? 'Everything in this order has already been returned or refunded.' : null;
    }

    /** @return Builder<ReturnRequest> */
    public function open(Order $order): Builder
    {
        return ReturnRequest::query()->where('order_id', $order->id)->whereIn('status', ['requested', 'approved', 'received']);
    }

    /**
     * What can still come back, per order line: shipped, and not refunded or already in a finished return.
     *
     * @return array<int, array{id: int, title: string, variantTitle: ?string, image: ?string, max: int}>
     */
    public function returnable(Order $order): array
    {
        $order->loadMissing('items');
        $taken = ReturnRequest::query()->where('order_id', $order->id)->where('status', 'completed')->where('kind', 'replacement')->pluck('items')->flatten(1)
            ->groupBy('order_item_id')->map(fn ($rows) => $rows->sum('quantity'));

        // A finished refund is already counted in refunded_quantity; a finished replacement is not.
        return $order->items->map(function ($i) use ($taken) {
            $max = $i->fulfilled_quantity - $i->refunded_quantity - (int) ($taken[$i->id] ?? 0);

            return $max > 0 ? ['id' => $i->id, 'title' => $i->title, 'variantTitle' => $i->variant_title, 'image' => $i->image_url, 'max' => $max] : null;
        })->filter()->values()->all();
    }

    /**
     * @param  array{kind: string, reason: string, details?: ?string, items: array<int, array{order_item_id: int, quantity: int}>}  $data
     */
    public function request(Order $order, array $data): ReturnRequest
    {
        if ($message = $this->refusal($order)) {
            throw ValidationException::withMessages(['order' => $message]);
        }

        if (! in_array($data['kind'], $this->kinds($order->store), true)) {
            throw ValidationException::withMessages(['kind' => 'Choose one of the options shown.']);
        }

        $room = collect($this->returnable($order))->keyBy('id');
        $items = [];

        foreach ($data['items'] as $i => $line) {
            $qty = (int) $line['quantity'];
            $has = $room->get((int) $line['order_item_id']);

            if ($qty < 1 || ! $has || $qty > $has['max']) {
                throw ValidationException::withMessages(["items.$i.quantity" => 'Pick a quantity you can still return.']);
            }

            $items[] = ['order_item_id' => (int) $line['order_item_id'], 'quantity' => $qty];
        }

        if ($items === []) {
            throw ValidationException::withMessages(['items' => 'Choose what you want to send back.']);
        }

        $request = ReturnRequest::query()->create([
            'store_id' => $order->store_id,
            'order_id' => $order->id,
            'customer_id' => $order->customer_id,
            'kind' => $data['kind'],
            'reason' => $data['reason'],
            'details' => $data['details'] ?? null,
            'items' => $items,
            'status' => 'requested',
        ]);

        $this->orders->event($order, 'return', "Return #{$request->id} requested: ".($data['kind'] === 'refund' ? 'refund' : 'replacement').' ('.ReturnRequest::REASONS[$data['reason']].').');
        $this->tell($request, 'We got your request', ["We received your request #{$request->id} for order #{$order->number}.", 'The store will look at it and email you its decision.']);

        return $request;
    }

    public function decide(ReturnRequest $request, bool $approve, ?string $note, ?User $actor = null): void
    {
        $this->guard($request, ['requested']);

        $request->update(['status' => $approve ? 'approved' : 'rejected', 'merchant_note' => $note, 'resolved_at' => $approve ? null : now()]);
        $this->orders->event($request->order, 'return', 'Return #'.$request->id.($approve ? ' approved.' : ' declined.'), $actor);

        $this->tell($request, $approve ? 'Your request is approved' : 'About your request', $approve
            ? ["Good news: request #{$request->id} for order #{$request->order->number} is approved.", 'Please send the items back as the store tells you below.']
            : ["The store could not approve request #{$request->id} for order #{$request->order->number}."], $note);
    }

    public function received(ReturnRequest $request, ?User $actor = null): void
    {
        $this->guard($request, ['approved']);

        $request->update(['status' => 'received']);
        $this->orders->event($request->order, 'return', 'Return #'.$request->id.' received back at the store.', $actor);
    }

    /**
     * Finish it. A refund sends money back through the order (the gateway first, then the record); a replacement records the
     * reference of what was sent. Nothing changes if the refund is refused.
     */
    public function complete(ReturnRequest $request, bool $restock, ?int $amount = null, ?string $ref = null, ?User $actor = null): void
    {
        $this->guard($request, ['approved', 'received']);
        $order = $request->order;

        if ($request->kind === 'refund') {
            $amount ??= $this->itemsValue($order, $request->items);
            $refund = $this->orders->refund($order, $amount, $request->items, $restock, 'Return #'.$request->id, $actor);
            $request->refund_id = $refund->id;
        } else {
            $request->replacement_ref = $ref;
            $this->orders->event($order, 'return', 'Return #'.$request->id.' closed: replacement sent'.($ref ? " ($ref)." : '.'), $actor);
        }

        $request->status = 'completed';
        $request->resolved_at = now();
        $request->save();

        $this->tell($request, $request->kind === 'refund' ? 'Your return is complete' : 'Your replacement is on its way', $request->kind === 'refund'
            ? ["Request #{$request->id} for order #{$order->number} is complete. We refunded ".StoreMessage::inr((int) $amount).'.']
            : ["Request #{$request->id} for order #{$order->number} is complete. We are sending your replacement".($ref ? " ($ref)." : '.')], $request->merchant_note);
    }

    public function cancel(ReturnRequest $request): void
    {
        $this->guard($request, ['requested']);

        $request->update(['status' => 'cancelled', 'resolved_at' => now()]);
        $this->orders->event($request->order, 'return', 'Return #'.$request->id.' cancelled by the customer.');
    }

    /**
     * What the picked lines cost, pro rata of what the customer paid for each line.
     *
     * @param  array<int, array{order_item_id: int, quantity: int}>  $items
     */
    public function itemsValue(Order $order, array $items): int
    {
        $lines = $order->items->keyBy('id');
        $sum = 0;

        foreach ($items as $l) {
            $line = $lines->get($l['order_item_id']);
            $sum += $line ? (int) round($line->total * $l['quantity'] / max(1, $line->quantity)) : 0;
        }

        return max(0, min($sum, $order->total - $order->refunded_total));
    }

    /** @param array<int, string> $allowed */
    private function guard(ReturnRequest $request, array $allowed): void
    {
        if (! in_array($request->status, $allowed, true)) {
            throw ValidationException::withMessages(['status' => 'This request has already moved on.']);
        }
    }

    /** @param array<int, string> $lines */
    private function tell(ReturnRequest $request, string $subject, array $lines, ?string $note = null): void
    {
        $order = $request->order;

        if (! $order->email || ! filter_var($order->email, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        $scheme = parse_url((string) config('app.url'), PHP_URL_SCHEME) ?: 'https';
        $url = $scheme.'://'.app(StoreResolver::class)->canonicalHost($order->store).'/returns/'.$order->public_token;

        try {
            Mail::to($order->email)->queue(new StoreMessage($order->store, $subject, 'Hi '.($order->shipping_address['name'] ?? 'there').',', $lines, 'See your request', $url, $note ? ['Note from the store: '.$note] : []));
        } catch (\Throwable $e) {
            report($e);
        }
    }
}

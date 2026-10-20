<?php

namespace App\Apps\Restaurant\Http;

use App\Apps\Restaurant\Kitchen;
use App\Apps\Restaurant\Models\Ticket;
use App\Apps\Restaurant\Pos;
use App\Models\Order;
use App\Models\Product;
use App\Platform\Apps\AppInstaller;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** The kitchen board (orders to cook, dishes to switch off), the table QR sheet, and settling an open tab. */
class KitchenController
{
    private const HIDDEN = 'restaurant_hidden';

    public function __construct(private Kitchen $kitchen, private Pos $pos, private AppInstaller $settings) {}

    public function board(Request $request): Response
    {
        $store = $request->attributes->get('store');
        $hidden = (array) $store->setting(self::HIDDEN, []);

        $tickets = Ticket::query()->with('order.items')
            ->where(fn ($q) => $q->where('stage', '!=', 'done')->orWhere('done_at', '>=', now()->subHour()))
            ->whereHas('order', fn ($q) => $q->where('status', '!=', 'cancelled'))
            ->orderBy('id')->limit(80)->get();

        return Inertia::render('apps/restaurant/kitchen', [
            'tickets' => $tickets->map(fn (Ticket $t) => [
                'id' => $t->id,
                'number' => $t->order->number,
                'orderId' => $t->order_id,
                'type' => $t->type,
                'table' => $t->table_name,
                'stage' => $t->stage,
                'placedAt' => $t->order->placed_at?->toIso8601String(),
                'note' => $t->order->notes && str_contains($t->order->notes, "\n") ? trim(substr($t->order->notes, strpos($t->order->notes, "\n"))) : null,
                'paid' => $t->order->payment_status === 'paid',
                'total' => $t->order->total,
                'source' => $t->order->source,
                'items' => $t->order->items->map(fn ($i) => ['title' => $i->title, 'variant' => $i->variant_title, 'quantity' => $i->quantity])->all(),
            ])->all(),
            'menu' => Product::query()->where(fn ($q) => $q->where('status', 'active')->orWhereIn('id', $hidden))->orderBy('title')->limit(400)->get(['id', 'title', 'status'])
                ->map(fn ($p) => ['id' => $p->id, 'title' => $p->title, 'off' => $p->status !== 'active'])->all(),
            'sound' => (bool) $this->settings->setting($store, 'restaurant', 'kitchen_sound', true),
        ]);
    }

    public function move(Request $request, Ticket $ticket): RedirectResponse
    {
        $data = $request->validate(['stage' => ['required', Rule::in(Kitchen::STAGES)]]);

        $this->kitchen->move($ticket->load('order.items'), $data['stage'], $request->user());

        return back();
    }

    /** Switch a dish off the menu for today ("sold out") or back on. Only dishes switched off here can be switched back on here. */
    public function availability(Request $request, Product $product): RedirectResponse
    {
        $store = $request->attributes->get('store');
        $hidden = collect((array) $store->setting(self::HIDDEN, []));
        $off = $product->status === 'active';

        abort_unless($off || $hidden->contains($product->id), 404);

        $product->update(['status' => $off ? 'draft' : 'active']);
        $store->updateSettings([self::HIDDEN => $off ? $hidden->push($product->id)->unique()->values()->all() : $hidden->reject(fn ($id) => $id === $product->id)->values()->all()]);

        return back();
    }

    public function pay(Request $request, Order $order): RedirectResponse
    {
        abort_unless($order->source === 'pos' && $order->payment_status === 'pending' && ! $order->isCancelled(), 404);

        $data = $request->validate(['method' => ['required', Rule::in(array_keys(Pos::SETTLE))]]);

        $this->pos->collect($order, $data['method'], $request->user());

        return back()->toast("Order #{$order->number} paid.");
    }

    public function tables(Request $request): Response
    {
        $store = $request->attributes->get('store');
        $count = max(1, min(60, (int) $request->query('count', 10)));
        $base = (parse_url((string) config('app.url'), PHP_URL_SCHEME) ?: 'https').'://'.$store->domain().'/table/';
        $writer = new Writer(new ImageRenderer(new RendererStyle(256, 1), new SvgImageBackEnd));

        return Inertia::render('apps/restaurant/tables', [
            'count' => $count,
            'store' => $store->name,
            'tables' => collect(range(1, $count))->map(fn ($n) => ['name' => (string) $n, 'qr' => 'data:image/svg+xml;base64,'.base64_encode($writer->writeString($base.$n))])->all(),
        ]);
    }
}

<?php

namespace App\Apps\Returns\Http;

use App\Apps\Returns\Models\ReturnRequest;
use App\Apps\Returns\ReturnService;
use App\Models\Order;
use App\Storefront\PagePresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/** What a shopper does with a return: see their requests for an order, ask for a refund or replacement, or withdraw a request. The order's long token is the way in. */
class ReturnStorefrontController
{
    public function __construct(private ReturnService $returns, private PagePresenter $presenter) {}

    public function show(Request $request, string $token): Response
    {
        $store = $request->attributes->get('storefront.store');
        $order = $this->order($token);

        return Inertia::render('returns', [
            ...$this->presenter->shell($store),
            'returns' => [
                'token' => $token,
                'orderNumber' => $order->number,
                'refusal' => $this->returns->refusal($order),
                'kinds' => $this->returns->kinds($store),
                'reasons' => ReturnRequest::REASONS,
                'items' => $this->returns->returnable($order),
                'days' => $this->returns->windowDays($store),
                'requests' => ReturnRequest::query()->where('order_id', $order->id)->latest('id')->get()->map(fn (ReturnRequest $r) => [
                    'id' => $r->id,
                    'kind' => $r->kind,
                    'status' => $r->status,
                    'reason' => ReturnRequest::REASONS[$r->reason] ?? $r->reason,
                    'note' => $r->merchant_note,
                    'ref' => $r->replacement_ref,
                    'date' => $r->created_at?->toIso8601String(),
                    'items' => collect($r->items)->map(fn ($l) => ['title' => $order->items->firstWhere('id', $l['order_item_id'])?->title ?? 'Item', 'quantity' => $l['quantity']])->all(),
                ])->all(),
            ],
        ])->toResponse($request);
    }

    public function submit(Request $request, string $token): RedirectResponse
    {
        $order = $this->order($token);
        $store = $request->attributes->get('storefront.store');

        $data = $request->validate([
            'kind' => ['required', Rule::in(['refund', 'replacement'])],
            'reason' => ['required', Rule::in(array_keys(ReturnRequest::REASONS))],
            'details' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.order_item_id' => ['required', 'integer', 'min:1', 'max:4294967295'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000'],
        ], ['items.required' => 'Choose what you want to send back.']);

        $this->returns->request($order, $data);

        return back()->with('success', 'Request sent. We will email you the store\'s decision.');
    }

    public function cancel(Request $request, string $token, int $id): RedirectResponse
    {
        $order = $this->order($token);
        $this->returns->cancel(ReturnRequest::query()->where('order_id', $order->id)->findOrFail($id));

        return back()->with('success', 'Request withdrawn.');
    }

    private function order(string $token): Order
    {
        return Order::query()->where('public_token', $token)->with(['items', 'fulfillments', 'store'])->firstOrFail();
    }
}

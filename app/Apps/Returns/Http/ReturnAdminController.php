<?php

namespace App\Apps\Returns\Http;

use App\Apps\Returns\Models\ReturnRequest;
use App\Apps\Returns\ReturnService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** The merchant's side of returns: read a request, approve or decline it, mark it received, then refund or replace. */
class ReturnAdminController
{
    public function __construct(private ReturnService $returns) {}

    public function index(Request $request): Response
    {
        $filters = $request->validate(['status' => ['nullable', Rule::in(ReturnRequest::STATUSES)], 'q' => ['nullable', 'string', 'max:40']]);

        $query = ReturnRequest::query()->with(['order.items'])->latest('id')
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->whereHas('order', fn ($o) => $o->where('number', ltrim($term, '#'))->orWhere('email', 'like', '%'.addcslashes($term, '%_\\').'%')));

        $counts = ReturnRequest::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return Inertia::render('apps/returns/index', [
            'requests' => $query->paginate(15)->withQueryString()->through(function (ReturnRequest $r) {
                $lines = $r->order->items->keyBy('id');

                return [
                    'id' => $r->id,
                    'kind' => $r->kind,
                    'status' => $r->status,
                    'reason' => ReturnRequest::REASONS[$r->reason] ?? $r->reason,
                    'details' => $r->details,
                    'note' => $r->merchant_note,
                    'ref' => $r->replacement_ref,
                    'date' => $r->created_at?->toIso8601String(),
                    'order' => ['id' => $r->order_id, 'number' => $r->order->number, 'email' => $r->order->email, 'paid' => $r->order->payment_status !== 'pending'],
                    'items' => collect($r->items)->map(fn ($l) => ['title' => $lines->get($l['order_item_id'])?->title ?? 'Removed item', 'quantity' => $l['quantity']])->all(),
                    'amount' => $r->kind === 'refund' ? $this->returns->itemsValue($r->order, $r->items) : null,
                    'refundable' => $r->order->total - $r->order->refunded_total,
                ];
            }),
            'counts' => ['all' => (int) $counts->sum()] + collect(ReturnRequest::STATUSES)->mapWithKeys(fn ($s) => [$s => (int) ($counts[$s] ?? 0)])->all(),
            'filters' => ['status' => $filters['status'] ?? null, 'q' => $filters['q'] ?? ''],
        ]);
    }

    public function decide(Request $request, ReturnRequest $returnRequest): RedirectResponse
    {
        $d = $request->validate(['approve' => ['required', 'boolean'], 'note' => ['nullable', 'string', 'max:500']]);
        $this->returns->decide($returnRequest, (bool) $d['approve'], $d['note'] ?? null, $request->user());

        return back()->toast($d['approve'] ? 'Request approved. The customer has been told.' : 'Request declined. The customer has been told.');
    }

    public function received(Request $request, ReturnRequest $returnRequest): RedirectResponse
    {
        $this->returns->received($returnRequest, $request->user());

        return back()->toast('Marked as received.');
    }

    public function complete(Request $request, ReturnRequest $returnRequest): RedirectResponse
    {
        $d = $request->validate([
            'restock' => ['boolean'],
            'amount' => ['nullable', 'integer', 'min:1', 'max:1000000000'],
            'ref' => ['nullable', 'string', 'max:120'],
        ]);

        $this->returns->complete($returnRequest, (bool) ($d['restock'] ?? false), $d['amount'] ?? null, $d['ref'] ?? null, $request->user());

        return back()->toast($returnRequest->kind === 'refund' ? 'Refund sent and the request is closed.' : 'Replacement recorded and the request is closed.');
    }
}

<?php

namespace App\Apps\Reviews\Http;

use App\Apps\Reviews\Models\Review;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** The merchant's side of reviews: read, approve, hide, reply, delete, export and import. */
class ReviewAdminController
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(Review::STATUSES)],
            'rating' => ['nullable', 'integer', 'between:1,5'],
            'q' => ['nullable', 'string', 'max:80'],
        ]);

        $query = Review::query()->with('product:id,title,slug')->latest('id')
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($filters['rating'] ?? null, fn ($q, $r) => $q->where('rating', $r))
            ->when($filters['q'] ?? null, function ($q, $term) {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $q->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('body', 'like', $like)->orWhere('author_name', 'like', $like)
                    ->orWhereHas('product', fn ($p) => $p->where('title', 'like', $like)));
            });

        $counts = Review::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return Inertia::render('apps/reviews/index', [
            'reviews' => $query->paginate(15)->withQueryString()->through(fn (Review $r) => [
                'id' => $r->id,
                'rating' => $r->rating,
                'title' => $r->title,
                'body' => $r->body,
                'author' => $r->author_name,
                'email' => $r->author_email,
                'verified' => $r->verified,
                'status' => $r->status,
                'source' => $r->source,
                'reply' => $r->reply,
                'photos' => $r->photoUrls(),
                'date' => ($r->reviewed_at ?? $r->created_at)?->toIso8601String(),
                'product' => $r->product ? ['id' => $r->product->id, 'title' => $r->product->title] : null,
            ]),
            'counts' => ['all' => (int) $counts->sum()] + collect(Review::STATUSES)->mapWithKeys(fn ($s) => [$s => (int) ($counts[$s] ?? 0)])->all(),
            'filters' => ['status' => $filters['status'] ?? null, 'rating' => $filters['rating'] ?? null, 'q' => $filters['q'] ?? ''],
        ]);
    }

    public function status(Request $request, Review $review): RedirectResponse
    {
        $review->update(['status' => $request->validate(['status' => ['required', Rule::in(Review::STATUSES)]])['status']]);

        return back()->toast('Review updated.');
    }

    public function reply(Request $request, Review $review): RedirectResponse
    {
        $reply = trim(strip_tags((string) $request->validate(['reply' => ['nullable', 'string', 'max:1000']])['reply']));

        $review->update(['reply' => $reply === '' ? null : $reply, 'replied_at' => $reply === '' ? null : now()]);

        return back()->toast($reply === '' ? 'Reply removed.' : 'Reply posted.');
    }

    public function destroy(Review $review): RedirectResponse
    {
        $review->delete();

        return back()->toast('Review deleted.');
    }

    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:200'],
            'ids.*' => ['integer', 'min:1', 'max:4294967295'],
            'action' => ['required', Rule::in([...Review::STATUSES, 'delete'])],
        ]);

        $query = Review::query()->whereIn('id', $data['ids']);
        $data['action'] === 'delete' ? $query->delete() : $query->update(['status' => $data['action']]);

        return back()->toast(count($data['ids']).' reviews updated.');
    }

    public function export(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['product_handle', 'rating', 'title', 'body', 'reviewer_name', 'reviewer_email', 'status', 'verified', 'review_date', 'reply']);

            Review::query()->with('product:id,slug')->orderBy('id')->chunk(500, function ($chunk) use ($out) {
                foreach ($chunk as $r) {
                    fputcsv($out, array_map(self::safe(...), [$r->product?->slug, $r->rating, $r->title, $r->body, $r->author_name, $r->author_email, $r->status, $r->verified ? 'yes' : 'no', ($r->reviewed_at ?? $r->created_at)?->toDateString(), $r->reply]));
                }
            });

            fclose($out);
        }, 'reviews.csv', ['Content-Type' => 'text/csv']);
    }

    /**
     * Import from a CSV with product_handle, rating, body (and optionally title, reviewer_name, reviewer_email,
     * review_date, status). This is the layout Judge.me and most other review apps export, so a merchant can
     * bring their existing reviews along. Imported reviews are published unless the file says otherwise.
     */
    public function import(Request $request): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:5120']]);

        $handle = fopen($request->file('file')->getRealPath(), 'r');
        $head = array_map(fn ($h) => strtolower(trim((string) $h)), (array) fgetcsv($handle));
        $store = $request->attributes->get('store');
        $products = Product::query()->pluck('id', 'slug');
        $made = 0;
        $skipped = 0;

        while (($row = fgetcsv($handle)) !== false && $made + $skipped < 5000) {
            $r = array_combine($head, array_pad($row, count($head), null)) ?: [];
            $productId = $products[trim((string) ($r['product_handle'] ?? ''))] ?? null;
            $rating = (int) ($r['rating'] ?? 0);

            if (! $productId || $rating < 1 || $rating > 5) {
                $skipped++;

                continue;
            }

            $date = ! empty($r['review_date']) ? date_create((string) $r['review_date']) : false;
            $status = in_array($r['status'] ?? '', Review::STATUSES, true) ? $r['status'] : 'published';

            Review::query()->create([
                'store_id' => $store->id,
                'product_id' => $productId,
                'rating' => $rating,
                'title' => mb_substr(trim(strip_tags((string) ($r['title'] ?? ''))), 0, 120) ?: null,
                'body' => mb_substr(trim(strip_tags((string) ($r['body'] ?? ''))), 0, 3000) ?: null,
                'author_name' => mb_substr(trim(strip_tags((string) ($r['reviewer_name'] ?? ''))), 0, 80) ?: 'Customer',
                'author_email' => filter_var($r['reviewer_email'] ?? null, FILTER_VALIDATE_EMAIL) ?: null,
                'verified' => false,
                'status' => $status,
                'source' => 'import',
                'reviewed_at' => $date ?: now(),
            ]);
            $made++;
        }

        fclose($handle);

        return back()->toast("Imported $made reviews".($skipped ? ", skipped $skipped that did not match a product or had no rating" : '').'.');
    }

    /** A spreadsheet treats a cell starting with = + - @ as a formula; prefix those so shoppers' words stay text. */
    private static function safe(mixed $value): mixed
    {
        return is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}

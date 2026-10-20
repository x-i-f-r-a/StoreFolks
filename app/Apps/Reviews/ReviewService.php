<?php

namespace App\Apps\Reviews;

use App\Apps\Reviews\Models\Review;
use App\Apps\Reviews\Models\ReviewRequest;
use App\Mail\Store\StoreMessage;
use App\Models\Fulfillment;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Platform\Apps\AppGate;
use App\Platform\Apps\AppInstaller;
use App\Storefront\Seo;
use App\Support\Media;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * The rules of product reviews: who may review, what gets published straight away, how a request
 * email is scheduled and sent, and the ratings shown on the storefront. Nothing in the core knows this class.
 */
class ReviewService
{
    public const APP = 'reviews';

    public function __construct(private AppInstaller $settings) {}

    public function setting(Store $store, string $key, mixed $default): mixed
    {
        return $this->settings->setting($store, self::APP, $key, $default);
    }

    /**
     * Store a review. Whether it appears at once is the merchant's choice (default: they approve each one first).
     *
     * @param  array{rating: int, title?: ?string, body?: ?string, name: string, email?: ?string}  $data
     * @param  array<int, UploadedFile>  $photos
     */
    public function submit(Store $store, Product $product, array $data, array $photos = [], ?ReviewRequest $request = null, string $source = 'storefront'): Review
    {
        $verified = $request !== null;
        $body = trim((string) ($data['body'] ?? ''));
        $status = $this->initialStatus($store, (int) $data['rating'], $verified, $body);

        $stored = [];

        if ($this->setting($store, 'photos', true)) {
            foreach (array_slice($photos, 0, 3) as $photo) {
                $stored[] = Media::store($photo, "stores/{$store->id}/reviews");
            }
        }

        $review = Review::query()->create([
            'store_id' => $store->id,
            'product_id' => $product->id,
            'order_id' => $request?->order_id,
            'customer_id' => $request?->order?->customer_id,
            'rating' => (int) $data['rating'],
            'title' => $this->clean($data['title'] ?? null, 120),
            'body' => $this->clean($body, 3000),
            'author_name' => $this->clean($data['name'], 80) ?? 'Customer',
            'author_email' => isset($data['email']) ? mb_strtolower(trim($data['email'])) : $request?->email,
            'verified' => $verified,
            'status' => $status,
            'source' => $request ? 'request' : $source,
            'photos' => $stored ?: null,
            'reviewed_at' => now(),
        ]);

        $request?->update(['completed_at' => now()]);

        return $review;
    }

    private function initialStatus(Store $store, int $rating, bool $verified, string $body): string
    {
        // Links in a review are the usual sign of spam: the merchant always looks at those first.
        if (preg_match_all('#https?://|www\.#i', $body) > 1) {
            return 'pending';
        }

        return match ($this->setting($store, 'moderation', 'hold_all')) {
            'auto_all' => 'published',
            'auto_verified_good' => $verified && $rating >= 4 ? 'published' : 'pending',
            default => 'pending',
        };
    }

    /** Plain text only: tags are removed, spaces tidied, length limited. */
    private function clean(?string $text, int $max): ?string
    {
        $text = trim(preg_replace('/[ \t]+/', ' ', strip_tags((string) $text)) ?? '');

        return $text === '' ? null : Str::limit($text, $max, '');
    }

    /** Has this email already reviewed the product recently? Stops double posts and floods. */
    public function isDuplicate(Product $product, ?string $email): bool
    {
        return $email !== null && Review::query()->where('product_id', $product->id)->where('author_email', mb_strtolower($email))->where('created_at', '>', now()->subDays(30))->exists();
    }

    /** @return array{avg: float, count: int, bars: array<int, int>} Published reviews only. */
    public function summary(int $productId): array
    {
        $counts = Review::query()->where('product_id', $productId)->where('status', 'published')
            ->selectRaw('rating, count(*) as total')->groupBy('rating')->pluck('total', 'rating');

        $count = (int) $counts->sum();
        $sum = $counts->map(fn ($total, $rating) => $total * $rating)->sum();

        return [
            'avg' => $count ? round($sum / $count, 1) : 0.0,
            'count' => $count,
            'bars' => collect(range(5, 1))->mapWithKeys(fn ($r) => [$r => (int) ($counts[$r] ?? 0)])->all(),
        ];
    }

    /**
     * @return array<string, mixed> A review as the storefront shows it.
     */
    public function present(Review $r): array
    {
        return [
            'id' => $r->id,
            'rating' => $r->rating,
            'title' => $r->title,
            'body' => $r->body,
            'author' => $r->displayName(),
            'verified' => $r->verified,
            'date' => ($r->reviewed_at ?? $r->created_at)?->format('j M Y'),
            'iso' => ($r->reviewed_at ?? $r->created_at)?->toDateString(),
            'reply' => $r->reply,
            'helpful' => $r->helpful_count,
            'photos' => $r->photoUrls(),
            'product' => $r->relationLoaded('product') && $r->product ? ['title' => $r->product->title, 'href' => '/products/'.$r->product->slug] : null,
        ];
    }

    // -- Requests -----------------------------------------------------------------------------

    /** After items ship, plan an invitation to review each product, a few days later. One per product per order. */
    public function scheduleRequests(Order $order, Fulfillment $fulfillment): void
    {
        $store = $order->store;

        if (! $this->setting($store, 'send_requests', true) || ! filter_var($order->email, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        $days = max(0, min(60, (int) $this->setting($store, 'request_delay_days', 7)));
        $shipped = collect($fulfillment->items ?? [])->pluck('order_item_id');

        foreach ($order->items()->whereIn('id', $shipped)->whereNotNull('product_id')->get()->unique('product_id') as $item) {
            ReviewRequest::query()->firstOrCreate(
                ['order_id' => $order->id, 'product_id' => $item->product_id],
                ['store_id' => $store->id, 'email' => $order->email, 'token' => Str::random(40), 'send_at' => now()->addDays($days)],
            );
        }
    }

    /** Send every invitation that is due. Run hourly. @return int How many were sent. */
    public function sendDue(): int
    {
        $sent = 0;

        ReviewRequest::query()->withoutGlobalScopes()->whereNull('sent_at')->whereNull('completed_at')->where('send_at', '<=', now())
            ->with(['order.store.owner', 'product'])->limit(200)->get()
            ->each(function (ReviewRequest $request) use (&$sent) {
                $store = $request->order?->store;
                $product = $request->product;

                // Products or orders that no longer exist, or an app that was switched off, are quietly dropped.
                if (! $store || ! $product || $request->order->isCancelled() || ! app(AppGate::class)->enabled(self::APP, $store->id)) {
                    $request->update(['sent_at' => now(), 'completed_at' => now()]);

                    return;
                }

                $link = app(Seo::class)->baseUrl($store).'/reviews/write/'.$request->token;
                $name = trim((string) ($request->order->shipping_address['name'] ?? '')) ?: 'there';

                try {
                    Mail::to($request->email)->queue(new StoreMessage(
                        $store,
                        "How is your {$product->title}?",
                        'Hi '.explode(' ', $name)[0].',',
                        ["Your {$product->title} from {$store->name} should have reached you by now. Would you take a minute to tell other shoppers what you think of it?"],
                        'Write a review',
                        $link,
                        ['It only takes a moment, and it really helps a small business.'],
                    ));
                    $request->update(['sent_at' => now()]);
                    $sent++;
                } catch (\Throwable $e) {
                    // A mail problem leaves the request due, so the next run tries again.
                    report($e);
                }
            });

        return $sent;
    }
}

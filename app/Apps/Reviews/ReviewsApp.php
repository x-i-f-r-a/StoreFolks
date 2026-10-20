<?php

namespace App\Apps\Reviews;

use App\Apps\Reviews\Http\ReviewAdminController;
use App\Apps\Reviews\Http\ReviewStorefrontController;
use App\Apps\Reviews\Listeners\ScheduleReviewRequests;
use App\Apps\Reviews\Models\Review;
use App\Events\Orders\OrderFulfilled;
use App\Models\Product;
use App\Models\Store;
use App\Platform\Apps\AppContext;
use App\Platform\Apps\AppEntry;
use App\Support\CurrentStore;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Route;

/**
 * Product reviews: shoppers rate and review what they bought, the merchant moderates, and the store
 * shows stars and reviews (and Google gets rating data). Plugs in through the platform's seams only.
 */
class ReviewsApp implements AppEntry
{
    private const PER_PAGE = 6;

    public function register(AppContext $app): void
    {
        $app->listen(OrderFulfilled::class, ScheduleReviewRequests::class);

        // Data for the app's sections.
        $app->sectionData('review_stars', fn (array $props, array $context) => ['reviews' => $this->stars($context)]);
        $app->sectionData('review_list', fn (array $props, array $context) => ['reviews' => $this->list($context)]);
        $app->sectionData('review_form', fn (array $props, array $context) => ['reviews' => $this->form($context)]);
        $app->sectionData('review_carousel', fn (array $props) => ['reviews' => ['items' => $this->latest((int) ($props['limit'] ?? 6))]]);

        // The product page shows the average rating, and Google gets it too.
        $app->productContext(fn (array $product) => $this->productFields((int) $product['id']));

        // Reviews and the form appear on product pages by themselves, until the merchant places them where they like.
        $app->slot('product.end', ['type' => 'review_list', 'variant' => 'summary_first', 'props' => ['heading' => 'Customer reviews']]);
        $app->slot('product.end', ['type' => 'review_form', 'variant' => 'card', 'props' => ['heading' => 'Write a review']]);

        // Category and search pages can be narrowed to well-rated products (average of published reviews).
        $app->catalogFilter('rating', 'Rating', ['4' => '4 stars and above', '3' => '3 stars and above'], fn ($query, string $min) => $query->whereIn(
            'products.id',
            Review::query()->where('status', 'published')->groupBy('product_id')->havingRaw('AVG(rating) >= ?', [(int) $min])->select('product_id'),
        ));

        $app->admin(function () {
            Route::get('reviews', [ReviewAdminController::class, 'index'])->name('reviews.index');
            Route::get('reviews/export', [ReviewAdminController::class, 'export'])->name('reviews.export');
            Route::post('reviews/import', [ReviewAdminController::class, 'import'])->middleware('throttle:10,1')->name('reviews.import');
            Route::post('reviews/bulk', [ReviewAdminController::class, 'bulk'])->name('reviews.bulk');
            Route::patch('reviews/{review}/status', [ReviewAdminController::class, 'status'])->name('reviews.status');
            Route::patch('reviews/{review}/reply', [ReviewAdminController::class, 'reply'])->name('reviews.reply');
            Route::delete('reviews/{review}', [ReviewAdminController::class, 'destroy'])->name('reviews.destroy');
        });

        $app->storefront(function () {
            Route::get('reviews/write/{token}', [ReviewStorefrontController::class, 'write'])->where('token', '[A-Za-z0-9]{40}')->name('reviews.write');
            Route::post('reviews/write/{token}', [ReviewStorefrontController::class, 'writeSubmit'])->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:10,1')->name('reviews.write.submit');
            Route::post('products/{slug}/reviews', [ReviewStorefrontController::class, 'submit'])->where('slug', '[a-z0-9-]+')->middleware('throttle:5,1')->name('reviews.submit');
            Route::post('reviews/{review}/helpful', [ReviewStorefrontController::class, 'helpful'])->where('review', '[0-9]+')->middleware('throttle:30,1')->name('reviews.helpful');
        });

        $app->schedule(fn (Schedule $s) => $s->call(fn () => app(ReviewService::class)->sendDue())->name('reviews:send-requests')->hourly()->withoutOverlapping());
    }

    /** @param array<string, mixed> $context */
    private function productId(array $context): ?int
    {
        return isset($context['product']['id']) ? (int) $context['product']['id'] : null;
    }

    /** @return array<string, mixed> */
    private function stars(array $context): array
    {
        $id = $this->productId($context);

        return $id ? ['summary' => app(ReviewService::class)->summary($id)] : ['summary' => ['avg' => 0, 'count' => 0, 'bars' => []]];
    }

    /** @return array<string, mixed> */
    private function list(array $context): array
    {
        $id = $this->productId($context);
        $service = app(ReviewService::class);

        if (! $id) {
            return ['summary' => ['avg' => 0, 'count' => 0, 'bars' => []], 'items' => [], 'page' => 1, 'lastPage' => 1, 'sort' => 'newest', 'stars' => null, 'photos' => false, 'verified' => false, 'gallery' => [], 'marked' => []];
        }

        $request = request();
        $sort = in_array($request->query('reviews_sort'), ['newest', 'highest', 'lowest', 'helpful'], true) ? $request->query('reviews_sort') : 'newest';
        $stars = in_array((int) $request->query('reviews_stars'), [1, 2, 3, 4, 5], true) ? (int) $request->query('reviews_stars') : null;
        $photos = $request->boolean('reviews_photos');
        $verified = $request->boolean('reviews_verified');

        $query = Review::query()->where('product_id', $id)->where('status', 'published')
            ->when($stars, fn ($q) => $q->where('rating', $stars))
            ->when($photos, fn ($q) => $q->whereNotNull('photos'))
            ->when($verified, fn ($q) => $q->where('verified', true));

        match ($sort) {
            'highest' => $query->orderByDesc('rating')->orderByDesc('id'),
            'lowest' => $query->orderBy('rating')->orderByDesc('id'),
            'helpful' => $query->orderByDesc('helpful_count')->orderByDesc('id'),
            default => $query->orderByDesc('reviewed_at')->orderByDesc('id'),
        };

        $page = $query->paginate(self::PER_PAGE, ['*'], 'reviews_page');

        return [
            'summary' => $service->summary($id),
            'items' => array_map($service->present(...), $page->items()),
            'page' => $page->currentPage(),
            'lastPage' => $page->lastPage(),
            'sort' => $sort,
            'stars' => $stars,
            'photos' => $photos,
            'verified' => $verified,
            // A strip of the newest customer photos, and which reviews this shopper already marked helpful.
            'gallery' => Review::query()->where('product_id', $id)->where('status', 'published')->whereNotNull('photos')->latest('id')->limit(6)->get()
                ->flatMap(fn (Review $r) => $r->photoUrls())->take(10)->values()->all(),
            'marked' => array_map('intval', (array) $request->session()->get('reviews.helpful', [])),
        ];
    }

    /** @return array<string, mixed> */
    private function form(array $context): array
    {
        $id = $this->productId($context);
        $store = Store::query()->find(app(CurrentStore::class)->id());
        $product = $id ? Product::query()->find($id) : null;

        if (! $product || ! $store) {
            return [];
        }

        $service = app(ReviewService::class);

        return [
            'productSlug' => $product->slug,
            'productTitle' => $product->title,
            'photos' => (bool) $service->setting($store, 'photos', true),
            'held' => $service->setting($store, 'moderation', 'hold_all') !== 'auto_all',
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function latest(int $limit): array
    {
        $service = app(ReviewService::class);

        return Review::query()->where('status', 'published')->where('rating', '>=', 4)->whereNotNull('body')->with('product:id,title,slug')
            ->latest('reviewed_at')->latest('id')->limit(max(1, min(12, $limit)))->get()
            ->map($service->present(...))->all();
    }

    /**
     * Rating fields for a product: the page shows stars, and the search-engine data lists a few real reviews.
     *
     * @return array<string, mixed>
     */
    private function productFields(int $productId): array
    {
        $service = app(ReviewService::class);
        $summary = $service->summary($productId);

        if ($summary['count'] === 0) {
            return [];
        }

        return [
            'rating' => ['avg' => $summary['avg'], 'count' => $summary['count']],
            'reviewSamples' => Review::query()->where('product_id', $productId)->where('status', 'published')->whereNotNull('body')
                ->latest('reviewed_at')->limit(5)->get()
                ->map(fn (Review $r) => ['author' => $r->displayName(), 'rating' => $r->rating, 'title' => $r->title, 'body' => $r->body, 'date' => ($r->reviewed_at ?? $r->created_at)?->toDateString()])->all(),
        ];
    }
}

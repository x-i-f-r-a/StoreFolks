<?php

namespace App\Apps\Reviews\Http;

use App\Apps\Reviews\Models\Review;
use App\Apps\Reviews\Models\ReviewRequest;
use App\Apps\Reviews\ReviewService;
use App\Models\Product;
use App\Storefront\PagePresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/** What shoppers do with reviews: write one (from the product page or an email link) and mark one helpful. */
class ReviewStorefrontController
{
    public function __construct(private ReviewService $reviews, private PagePresenter $presenter) {}

    /** The page an email link opens. The token proves the shopper bought the product. */
    public function write(Request $request, string $token): Response
    {
        $store = $request->attributes->get('storefront.store');
        $invite = ReviewRequest::query()->where('token', $token)->with(['product.images', 'order'])->first();

        if (! $invite || ! $invite->product) {
            abort(404);
        }

        return Inertia::render('review-write', [
            ...$this->presenter->shell($store),
            'review' => [
                'token' => $token,
                'done' => $invite->completed_at !== null,
                'product' => ['title' => $invite->product->title, 'image' => $invite->product->images->first()?->url, 'href' => '/products/'.$invite->product->slug],
                'name' => (string) ($invite->order?->shipping_address['name'] ?? ''),
                'photos' => (bool) $this->reviews->setting($store, 'photos', true),
                'held' => $this->reviews->setting($store, 'moderation', 'hold_all') !== 'auto_all',
            ],
        ])->toResponse($request);
    }

    public function writeSubmit(Request $request, string $token): RedirectResponse
    {
        $store = $request->attributes->get('storefront.store');
        $invite = ReviewRequest::query()->where('token', $token)->with(['product', 'order'])->firstOrFail();

        abort_unless($invite->product, 404);

        if ($invite->completed_at) {
            return back();
        }

        $data = $this->validated($request, emailRequired: false);

        // A bot that fills the hidden field gets a friendly page and nothing is saved.
        if (filled($request->input('website'))) {
            return back();
        }

        $this->reviews->submit($store, $invite->product, $data, $request->file('photos', []), $invite);

        return back();
    }

    /** The form on a product page. */
    public function submit(Request $request, string $slug): RedirectResponse
    {
        $store = $request->attributes->get('storefront.store');
        $product = Product::query()->where('slug', $slug)->where('status', 'active')->firstOrFail();
        $data = $this->validated($request, emailRequired: true);

        if (filled($request->input('website'))) {
            return back()->with('success', $this->thanks($store));
        }

        if ($this->reviews->isDuplicate($product, $data['email'])) {
            throw ValidationException::withMessages(['email' => 'You have already reviewed this product. Thank you.']);
        }

        $this->reviews->submit($store, $product, $data, $request->file('photos', []));

        return back()->with('success', $this->thanks($store));
    }

    /** One "helpful" per review per browser session. */
    public function helpful(Request $request, int $review): RedirectResponse
    {
        $found = Review::query()->where('status', 'published')->findOrFail($review);
        $marked = (array) $request->session()->get('reviews.helpful', []);

        if (! in_array($found->id, $marked, true)) {
            $found->increment('helpful_count');
            $request->session()->put('reviews.helpful', [...$marked, $found->id]);
        }

        return back();
    }

    private function thanks($store): string
    {
        return $this->reviews->setting($store, 'moderation', 'hold_all') === 'auto_all'
            ? 'Thank you for your review!'
            : 'Thank you! Your review will appear once the store has had a look at it.';
    }

    /** @return array{rating: int, title: ?string, body: ?string, name: string, email: ?string} */
    private function validated(Request $request, bool $emailRequired): array
    {
        return $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'title' => ['nullable', 'string', 'max:120'],
            'body' => ['nullable', 'string', 'max:3000'],
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'email' => [$emailRequired ? 'required' : 'nullable', 'email', 'max:255'],
            'photos' => ['nullable', 'array', 'max:3'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ], [
            'rating.required' => 'Choose a star rating.',
            'photos.*.image' => 'Photos must be JPG, PNG or WebP pictures.',
            'photos.*.max' => 'Each photo must be under 3 MB.',
        ]);
    }
}

<?php

use App\Apps\Reviews\Models\Review;
use App\Apps\Reviews\Models\ReviewRequest;
use App\Apps\Reviews\ReviewService;
use App\Events\Orders\OrderFulfilled;
use App\Mail\Store\StoreMessage;
use App\Models\Order;
use App\Models\Page;
use App\Models\Product;
use App\Models\Store;
use App\Platform\Apps\AppInstaller;
use App\Services\OrderService;
use App\Storefront\SectionDataLoader;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

// accountShop(), ACCT and makeProduct() come from CustomerAccountsTest.php and Pest.php.

function reviewShop(array $settings = []): array
{
    $store = accountShop();
    $product = makeProduct($store, ['title' => 'Linen Shirt', 'slug' => 'linen-shirt'], ['price' => 129900, 'inventory_quantity' => 9]);

    foreach ($settings as $key => $value) {
        app(AppInstaller::class)->saveSettings($store, 'reviews', [$key => $value]);
    }

    return [$store, $product];
}

function postReview($test, array $over = [], string $slug = 'linen-shirt')
{
    return $test->post(ACCT.'/products/'.$slug.'/reviews', array_merge([
        'rating' => 5, 'title' => 'Lovely', 'body' => 'Soft and well made.', 'name' => 'Meera Sharma', 'email' => 'meera@example.com',
    ], $over));
}

function shippedOrder(Store $store, Product $product, string $email = 'buyer@example.com'): Order
{
    $order = app(OrderService::class)->create($store, [
        'items' => [['variant_id' => $product->variants->first()->id, 'quantity' => 1]],
        'email' => $email, 'payment_method' => 'cod',
        'shipping_address' => ['name' => 'Ravi Kumar', 'line1' => '1 Road', 'city' => 'Pune', 'state' => 'Karnataka', 'pincode' => '411001'],
    ], null, 'admin');
    app(OrderService::class)->fulfill($order, [['order_item_id' => $order->items->first()->id, 'quantity' => 1]]);

    return $order->refresh();
}

test('a review from the product page is held until the merchant approves it', function () {
    [$store, $product] = reviewShop();

    postReview($this)->assertSessionHasNoErrors();

    $review = Review::query()->firstOrFail();
    expect($review->status)->toBe('pending')->and($review->verified)->toBeFalse()->and($review->author_email)->toBe('meera@example.com');

    // Nothing shows, and no rating is shown, until it is approved.
    $seo = $this->get(ACCT.'/products/linen-shirt')->viewData('page')['props'];
    expect($seo['data']['slot-review_list']['reviews']['items'])->toBe([])
        ->and($seo['context']['product'])->not->toHaveKey('rating');

    $review->update(['status' => 'published']);
    $props = $this->get(ACCT.'/products/linen-shirt')->viewData('page')['props'];
    expect($props['data']['slot-review_list']['reviews']['items'][0]['author'])->toBe('Meera S.')
        ->and($props['data']['slot-review_list']['reviews']['summary']['count'])->toBe(1)
        ->and($props['context']['product']['rating'])->toBe(['avg' => 5.0, 'count' => 1]);
});

test('the product page shows the reviews and the form without the merchant adding anything', function () {
    reviewShop();

    $this->get(ACCT.'/products/linen-shirt')->assertInertia(fn ($p) => $p
        ->where('page.sections.1.type', 'product_grid')
        ->where('page.sections.2.type', 'review_list')
        ->where('page.sections.3.type', 'review_form')
        ->where('data.slot-review_form.reviews.productSlug', 'linen-shirt'));
});

test('moderation modes decide what is published straight away', function (string $mode, int $rating, bool $verified, string $expected) {
    [$store, $product] = reviewShop(['moderation' => $mode]);

    if ($verified) {
        $order = shippedOrder($store, $product);
        $token = ReviewRequest::query()->firstOrFail()->token;
        $this->post(ACCT.'/reviews/write/'.$token, ['rating' => $rating, 'name' => 'Ravi Kumar'])->assertSessionHasNoErrors();
    } else {
        postReview($this, ['rating' => $rating]);
    }

    expect(Review::query()->firstOrFail()->status)->toBe($expected);
})->with([
    'hold all, good review' => ['hold_all', 5, true, 'pending'],
    'good verified review' => ['auto_verified_good', 5, true, 'published'],
    'bad verified review' => ['auto_verified_good', 2, true, 'pending'],
    'good unverified review' => ['auto_verified_good', 5, false, 'pending'],
    'publish everything' => ['auto_all', 1, false, 'published'],
]);

test('reviews with several links go to the merchant first even when publishing everything', function () {
    reviewShop(['moderation' => 'auto_all']);

    postReview($this, ['body' => 'Buy cheap at https://spam.example and http://more.example']);

    expect(Review::query()->firstOrFail()->status)->toBe('pending');
});

test('review text is stored as plain text and a bad submission is refused', function () {
    $this->withoutMiddleware(ThrottleRequests::class);
    reviewShop();

    postReview($this, ['body' => 'Nice <script>alert(1)</script><b>cloth</b>', 'name' => 'Meera <i>S</i>']);
    expect(Review::query()->firstOrFail()->body)->toBe('Nice alert(1)cloth');

    postReview($this, ['rating' => 9, 'email' => 'meera2@example.com'])->assertSessionHasErrors('rating');
    postReview($this, ['rating' => 0, 'email' => 'meera2@example.com'])->assertSessionHasErrors('rating');
    postReview($this, ['name' => '', 'email' => 'meera3@example.com'])->assertSessionHasErrors('name');
    postReview($this, ['email' => 'not-an-email'])->assertSessionHasErrors('email');
    postReview($this, [], 'no-such-product')->assertNotFound();
});

test('the same person cannot review the same product again within a month', function () {
    reviewShop();

    postReview($this)->assertSessionHasNoErrors();
    postReview($this)->assertSessionHasErrors('email');

    expect(Review::query()->count())->toBe(1);
});

test('a bot that fills the hidden field is ignored', function () {
    reviewShop();

    postReview($this, ['website' => 'http://bot.example'])->assertSessionHasNoErrors();

    expect(Review::query()->count())->toBe(0);
});

test('photos are stored with the review, at most three', function () {
    $this->withoutMiddleware(ThrottleRequests::class);
    Storage::fake('public');
    reviewShop();

    postReview($this, ['photos' => [UploadedFile::fake()->create('a.jpg', 100, 'image/jpeg'), UploadedFile::fake()->create('b.png', 100, 'image/png'), UploadedFile::fake()->create('c.jpg', 100, 'image/jpeg')]])->assertSessionHasNoErrors();
    expect(Review::query()->firstOrFail()->photos)->toHaveCount(3);

    postReview($this, ['email' => 'x@example.com', 'photos' => array_fill(0, 4, UploadedFile::fake()->create('a.jpg', 100, 'image/jpeg'))])->assertSessionHasErrors('photos');
    postReview($this, ['email' => 'y@example.com', 'photos' => [UploadedFile::fake()->create('virus.exe', 10)]])->assertSessionHasErrors('photos.0');
});

test('photos can be switched off', function () {
    Storage::fake('public');
    reviewShop(['photos' => false]);

    postReview($this, ['photos' => [UploadedFile::fake()->create('a.jpg', 100, 'image/jpeg')]]);

    expect(Review::query()->firstOrFail()->photos)->toBeNull();
});

test('shipping an order plans one review request per product, a week later', function () {
    [$store, $product] = reviewShop();
    $order = shippedOrder($store, $product);

    $request = ReviewRequest::query()->firstOrFail();
    expect($request->email)->toBe('buyer@example.com')
        ->and($request->product_id)->toBe($product->id)
        ->and($request->send_at->isSameDay(now()->addDays(7)))->toBeTrue()
        ->and($request->token)->toHaveLength(40);

    // Shipping again does not ask twice.
    event(new OrderFulfilled($order, $order->fulfillments->first()));
    expect(ReviewRequest::query()->count())->toBe(1);
});

test('requests follow the merchants settings', function () {
    [$store, $product] = reviewShop(['request_delay_days' => '2']);
    shippedOrder($store, $product);
    expect(ReviewRequest::query()->firstOrFail()->send_at->isSameDay(now()->addDays(2)))->toBeTrue();

    ReviewRequest::query()->delete();
    app(AppInstaller::class)->saveSettings($store, 'reviews', ['send_requests' => false]);
    shippedOrder($store, $product, 'again@example.com');
    expect(ReviewRequest::query()->count())->toBe(0);
});

test('due requests are emailed in the stores name with a link that proves the purchase', function () {
    Mail::fake();
    [$store, $product] = reviewShop();
    shippedOrder($store, $product);
    $request = ReviewRequest::query()->firstOrFail();

    expect(app(ReviewService::class)->sendDue())->toBe(0);

    $request->update(['send_at' => now()->subMinute()]);
    expect(app(ReviewService::class)->sendDue())->toBe(1);

    Mail::assertQueued(StoreMessage::class, function (StoreMessage $mail) use ($request) {
        $html = $mail->render();

        return $mail->hasTo('buyer@example.com')
            && str_contains($mail->actionUrl, '/reviews/write/'.$request->token)
            && str_contains($html, 'Acme Threads')
            && ! str_contains($html, config('app.name'));
    });

    // Sent once only.
    expect(app(ReviewService::class)->sendDue())->toBe(0);
});

test('requests for cancelled orders or when the app is off are dropped, not sent', function () {
    Mail::fake();
    [$store, $product] = reviewShop();
    $order = shippedOrder($store, $product);
    ReviewRequest::query()->update(['send_at' => now()->subMinute()]);
    $order->update(['status' => 'cancelled']);

    expect(app(ReviewService::class)->sendDue())->toBe(0);
    Mail::assertNotQueued(StoreMessage::class);

    $second = shippedOrder($store, $product, 'two@example.com');
    ReviewRequest::query()->where('order_id', $second->id)->update(['send_at' => now()->subMinute()]);
    app(AppInstaller::class)->disable($store, 'reviews');

    expect(app(ReviewService::class)->sendDue())->toBe(0);
    Mail::assertNotQueued(StoreMessage::class);
});

test('the emailed link opens a form that marks the review as from a real buyer, once', function () {
    [$store, $product] = reviewShop();
    shippedOrder($store, $product);
    $token = ReviewRequest::query()->firstOrFail()->token;

    $this->get(ACCT.'/reviews/write/'.$token)->assertOk()->assertInertia(fn ($p) => $p
        ->component('review-write')
        ->where('review.product.title', 'Linen Shirt')
        ->where('review.name', 'Ravi Kumar')
        ->where('review.done', false));

    $this->post(ACCT.'/reviews/write/'.$token, ['rating' => 4, 'name' => 'Ravi Kumar', 'body' => 'Good.'])->assertSessionHasNoErrors();

    $review = Review::query()->firstOrFail();
    expect($review->verified)->toBeTrue()->and($review->source)->toBe('request')->and($review->order_id)->not->toBeNull();

    $this->get(ACCT.'/reviews/write/'.$token)->assertInertia(fn ($p) => $p->where('review.done', true));
    $this->post(ACCT.'/reviews/write/'.$token, ['rating' => 1, 'name' => 'Ravi Kumar']);
    expect(Review::query()->count())->toBe(1);

    $this->get(ACCT.'/reviews/write/'.str_repeat('a', 40))->assertNotFound();
});

test('helpful votes count once per visitor', function () {
    [$store, $product] = reviewShop();
    postReview($this);
    $review = tap(Review::query()->firstOrFail())->update(['status' => 'published']);

    $this->post(ACCT.'/reviews/'.$review->id.'/helpful');
    $this->post(ACCT.'/reviews/'.$review->id.'/helpful');

    expect($review->refresh()->helpful_count)->toBe(1);

    // Hidden reviews cannot be voted on.
    $review->update(['status' => 'hidden']);
    $this->post(ACCT.'/reviews/'.$review->id.'/helpful')->assertNotFound();
});

test('reviews can be filtered, sorted and paged on the product page', function () {
    [$store, $product] = reviewShop(['moderation' => 'auto_all']);

    foreach (range(1, 8) as $i) {
        Review::query()->create(['store_id' => $store->id, 'product_id' => $product->id, 'rating' => $i % 5 + 1, 'author_name' => "Person $i", 'body' => "Review $i", 'status' => 'published', 'reviewed_at' => now()->subDays(9 - $i)]);
    }

    $first = $this->get(ACCT.'/products/linen-shirt')->viewData('page')['props']['data']['slot-review_list']['reviews'];
    expect($first['items'])->toHaveCount(6)->and($first['lastPage'])->toBe(2)->and($first['items'][0]['body'])->toBe('Review 8');

    $second = $this->get(ACCT.'/products/linen-shirt?reviews_page=2')->viewData('page')['props']['data']['slot-review_list']['reviews'];
    expect($second['items'])->toHaveCount(2);

    $fives = $this->get(ACCT.'/products/linen-shirt?reviews_stars=5')->viewData('page')['props']['data']['slot-review_list']['reviews'];
    expect(collect($fives['items'])->pluck('rating')->unique()->all())->toBe([5])->and($fives['stars'])->toBe(5);

    $lowest = $this->get(ACCT.'/products/linen-shirt?reviews_sort=lowest')->viewData('page')['props']['data']['slot-review_list']['reviews'];
    expect($lowest['items'][0]['rating'])->toBe(1);

    // Junk in the query is ignored, not trusted.
    $junk = $this->get(ACCT.'/products/linen-shirt?reviews_sort=drop%20table&reviews_stars=99')->viewData('page')['props']['data']['slot-review_list']['reviews'];
    expect($junk['sort'])->toBe('newest')->and($junk['stars'])->toBeNull();
});

test('google gets the rating and a few real reviews, and nothing when there are none', function () {
    [$store, $product] = reviewShop();

    $none = collect($this->get(ACCT.'/products/linen-shirt')->viewData('page')['props']['seo']['jsonLd'])->firstWhere('@type', 'Product');
    expect($none)->not->toHaveKey('aggregateRating')->and($none)->not->toHaveKey('review');

    Review::query()->create(['store_id' => $store->id, 'product_id' => $product->id, 'rating' => 4, 'author_name' => 'Meera Sharma', 'title' => 'Nice', 'body' => 'Soft cloth.', 'status' => 'published', 'reviewed_at' => now()]);
    Review::query()->create(['store_id' => $store->id, 'product_id' => $product->id, 'rating' => 5, 'author_name' => 'Hidden Person', 'body' => 'Never shown.', 'status' => 'hidden']);

    $ld = collect($this->get(ACCT.'/products/linen-shirt')->viewData('page')['props']['seo']['jsonLd'])->firstWhere('@type', 'Product');
    expect($ld['aggregateRating'])->toMatchArray(['ratingValue' => '4', 'reviewCount' => 1])
        ->and($ld['review'])->toHaveCount(1)
        ->and($ld['review'][0]['author']['name'])->toBe('Meera S.')
        ->and(json_encode($ld))->not->toContain('Hidden Person');
});

test('the customer carousel only shows real approved good reviews', function () {
    [$store, $product] = reviewShop();
    Review::query()->create(['store_id' => $store->id, 'product_id' => $product->id, 'rating' => 5, 'author_name' => 'Asha Rao', 'body' => 'Love it.', 'status' => 'published', 'reviewed_at' => now()]);
    Review::query()->create(['store_id' => $store->id, 'product_id' => $product->id, 'rating' => 2, 'author_name' => 'Low Rater', 'body' => 'Meh.', 'status' => 'published', 'reviewed_at' => now()]);
    Review::query()->create(['store_id' => $store->id, 'product_id' => $product->id, 'rating' => 5, 'author_name' => 'Pending One', 'body' => 'Wait.', 'status' => 'pending']);

    $data = app(SectionDataLoader::class)->load([['id' => 'c1', 'type' => 'review_carousel', 'variant' => 'cards', 'props' => ['limit' => 6]]], []);

    expect(collect($data['c1']['reviews']['items'])->pluck('author')->all())->toBe(['Asha R.']);
});

test('the merchant moderates reviews from the dashboard', function () {
    [$store, $product] = reviewShop();
    actingAsOwner($this, $store);
    postReview($this); // as a shopper, on the store domain
    $review = Review::query()->firstOrFail();

    $this->get(route('reviews.index'))->assertInertia(fn ($p) => $p
        ->component('apps/reviews/index')
        ->where('counts.pending', 1)->where('reviews.data.0.author', 'Meera Sharma'));

    $this->patch(route('reviews.status', $review), ['status' => 'published'])->assertSessionHasNoErrors();
    expect($review->refresh()->status)->toBe('published');
    $this->patch(route('reviews.status', $review), ['status' => 'nonsense'])->assertSessionHasErrors('status');

    $this->patch(route('reviews.reply', $review), ['reply' => 'Thank you <b>so</b> much!'])->assertSessionHasNoErrors();
    expect($review->refresh()->reply)->toBe('Thank you so much!')->and($review->replied_at)->not->toBeNull();

    $this->patch(route('reviews.reply', $review), ['reply' => ''])->assertSessionHasNoErrors();
    expect($review->refresh()->reply)->toBeNull();

    $this->get(route('reviews.index', ['status' => 'published', 'q' => 'Linen']))->assertInertia(fn ($p) => $p->has('reviews.data', 1));
    $this->get(route('reviews.index', ['status' => 'spam']))->assertInertia(fn ($p) => $p->has('reviews.data', 0));

    $this->delete(route('reviews.destroy', $review))->assertRedirect();
    expect(Review::query()->count())->toBe(0);
});

test('bulk actions change many reviews at once', function () {
    [$store, $product] = reviewShop();
    actingAsOwner($this, $store);

    $ids = collect(range(1, 3))->map(fn ($i) => Review::query()->create(['store_id' => $store->id, 'product_id' => $product->id, 'rating' => 3, 'author_name' => "P$i", 'status' => 'pending'])->id)->all();

    $this->post(route('reviews.bulk'), ['ids' => $ids, 'action' => 'published'])->assertSessionHasNoErrors();
    expect(Review::query()->where('status', 'published')->count())->toBe(3);

    $this->post(route('reviews.bulk'), ['ids' => $ids, 'action' => 'delete']);
    expect(Review::query()->count())->toBe(0);

    $this->post(route('reviews.bulk'), ['ids' => $ids, 'action' => 'explode'])->assertSessionHasErrors('action');
});

test('one store never sees or changes another stores reviews', function () {
    [$store, $product] = reviewShop();
    $other = Store::factory()->create(['slug' => 'other']);
    $theirs = Review::query()->create(['store_id' => $other->id, 'product_id' => makeProduct($other)->id, 'rating' => 5, 'author_name' => 'Elsewhere', 'status' => 'published']);

    actingAsOwner($this, $store);
    $this->get(route('reviews.index'))->assertInertia(fn ($p) => $p->where('counts.all', 0));
    $this->patch(route('reviews.status', $theirs->id), ['status' => 'hidden'])->assertNotFound();
    $this->delete(route('reviews.destroy', $theirs->id))->assertNotFound();
    $this->post(route('reviews.bulk'), ['ids' => [$theirs->id], 'action' => 'delete']);

    expect(Review::query()->withoutGlobalScopes()->find($theirs->id))->not->toBeNull();
});

test('reviews export as csv without spreadsheet formulas and import back', function () {
    [$store, $product] = reviewShop();
    actingAsOwner($this, $store);
    Review::query()->create(['store_id' => $store->id, 'product_id' => $product->id, 'rating' => 5, 'author_name' => '=HYPERLINK("x")', 'body' => '+cmd', 'status' => 'published', 'reviewed_at' => now()]);

    $csv = $this->get(route('reviews.export'))->assertOk()->streamedContent();
    expect($csv)->toContain('product_handle,rating')->toContain("'=HYPERLINK")->toContain("'+cmd")->toContain('linen-shirt');

    $file = UploadedFile::fake()->createWithContent('judgeme.csv', "title,body,rating,review_date,reviewer_name,reviewer_email,product_handle\nGreat,Really soft,5,2025-03-02,Anita Roy,anita@example.com,linen-shirt\nBad row,No product,4,2025-03-02,Someone,s@example.com,missing-product\nNo stars,Hmm,0,2025-03-02,Someone,s@example.com,linen-shirt\n");
    $this->post(route('reviews.import'), ['file' => $file])->assertSessionHasNoErrors();

    $imported = Review::query()->where('source', 'import')->get();
    expect($imported)->toHaveCount(1)
        ->and($imported->first()->author_name)->toBe('Anita Roy')
        ->and($imported->first()->status)->toBe('published')
        ->and($imported->first()->reviewed_at->toDateString())->toBe('2025-03-02');
});

test('switching the app off hides its pages, sections and menu entry', function () {
    [$store, $product] = reviewShop();
    actingAsOwner($this, $store);
    $this->get(route('reviews.index'))->assertOk()->assertInertia(fn ($p) => $p->where('appNav', fn ($nav) => collect($nav)->contains('title', 'Reviews')));

    app(AppInstaller::class)->disable($store, 'reviews');

    $this->get(route('reviews.index'))->assertNotFound();
    postReview($this)->assertNotFound();
    expect(Review::query()->count())->toBe(0);

    $types = collect($this->get(ACCT.'/products/linen-shirt')->viewData('page')['props']['page']['sections'])->pluck('type');
    expect($types)->not->toContain('review_list')->not->toContain('review_form');

    // Existing reviews are kept, so switching it back on restores everything.
    app(AppInstaller::class)->enable($store, 'reviews');
    $this->get(route('reviews.index'))->assertOk();
});

test('a section the merchant placed themselves is not added twice', function () {
    [$store, $product] = reviewShop();
    $page = Page::query()->where('type', 'product')->first();
    $schema = $page->publishedVersion->schema;
    array_splice($schema['sections'], 1, 0, [['id' => 'mine', 'type' => 'review_list', 'variant' => 'grid', 'props' => ['heading' => 'Reviews'], 'style' => [], 'visibility' => ['mobile' => true, 'desktop' => true]]]);
    $page->publish($schema, $store->owner_id, 'Test');

    $types = collect($this->get(ACCT.'/products/linen-shirt')->viewData('page')['props']['page']['sections'])->pluck('type');
    expect($types->filter(fn ($t) => $t === 'review_list'))->toHaveCount(1);
});

test('review submissions are rate limited', function () {
    reviewShop();

    foreach (range(1, 5) as $i) {
        postReview($this, ['email' => "p$i@example.com"])->assertSessionHasNoErrors();
    }

    postReview($this, ['email' => 'p6@example.com'])->assertStatus(429);
});

test('the review list filters by verified purchase, shows a photo strip, and remembers what this shopper marked helpful', function () {
    [$store, $product] = reviewShop();
    $make = fn (array $over) => Review::query()->create($over + ['store_id' => $store->id, 'product_id' => $product->id, 'rating' => 5, 'author_name' => 'Asha Rao', 'status' => 'published', 'reviewed_at' => now()]);
    $make(['verified' => true, 'title' => 'Bought it']);
    $make(['verified' => false, 'title' => 'Did not buy', 'photos' => ['reviews/a.jpg']]);

    $list = fn (string $query = '') => $this->get(ACCT.'/products/linen-shirt'.$query)->viewData('page')['props']['data'];
    $reviews = fn (array $data) => collect($data)->first(fn ($d) => isset($d['reviews']['items']))['reviews'];

    $all = $reviews($list());
    expect($all['items'])->toHaveCount(2)->and($all['gallery'])->toHaveCount(1)->and($all['marked'])->toBe([]);

    $verified = $reviews($list('?reviews_verified=1'));
    expect(collect($verified['items'])->pluck('title')->all())->toBe(['Bought it'])->and($verified['verified'])->toBeTrue();

    $id = Review::query()->where('title', 'Bought it')->value('id');
    $this->post(ACCT.'/reviews/'.$id.'/helpful')->assertRedirect();
    expect($reviews($list())['marked'])->toBe([$id]);
});

<?php

use App\Apps\Offers\Models\StoreOffer;
use App\Apps\ProductQa\Models\ProductQuestion;
use App\Apps\Reviews\Models\Review;
use App\Apps\Wishlist\Models\WishlistItem;
use App\Mail\Store\StoreMessage;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Store;
use App\Platform\Apps\AppInstaller;
use App\Services\OrderService;
use App\Storefront\Bestsellers;
use App\Support\CurrentStore;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;

// accountShop(), ACCT, register() come from CustomerAccountsTest.php (run these two files together); makeProduct(), actingAsOwner() from Pest.php.

beforeEach(fn () => $this->withoutMiddleware(ThrottleRequests::class));

/** @return array{0: Store, 1: Product} */
function toolsShop(array $apps = []): array
{
    $store = accountShop();

    foreach ($apps as $app) {
        app(AppInstaller::class)->enable($store, $app);
    }

    return [$store, makeProduct($store, ['title' => 'Linen Shirt', 'slug' => 'linen-shirt'], ['price' => 100000, 'inventory_quantity' => 50])];
}

test('a guest saves products to a wishlist and keeps them when they log in', function () {
    [$store, $product] = toolsShop(['wishlist']);
    $other = makeProduct($store, ['title' => 'Tee', 'slug' => 'tee'], ['price' => 50000]);

    $this->get(ACCT.'/')->assertInertia(fn ($p) => $p->where('apps.wishlist.ids', [])->where('apps.wishlist.headerIcon', true));

    $this->post(ACCT.'/wishlist/toggle', ['product_id' => $product->id])->assertRedirect();
    $this->post(ACCT.'/wishlist/toggle', ['product_id' => $other->id]);
    $this->get(ACCT.'/')->assertInertia(fn ($p) => $p->where('apps.wishlist.ids', [$other->id, $product->id]));

    // Tapping again removes it.
    $this->post(ACCT.'/wishlist/toggle', ['product_id' => $other->id]);
    $this->get(ACCT.'/wishlist')->assertOk()->assertInertia(fn ($p) => $p->component('wishlist')->has('wishlist.products', 1)->where('wishlist.products.0.title', 'Linen Shirt'));

    // Logging in carries the list over to the account, without doubling anything already saved there.
    $customer = Customer::query()->create(['first_name' => 'Asha', 'email' => 'asha@example.com', 'password' => 'secret-pass-1', 'account_created_at' => now()]);
    WishlistItem::query()->create(['customer_id' => $customer->id, 'product_id' => $product->id]);
    $this->actingAs($customer, 'customer');
    $this->get(ACCT.'/')->assertInertia(fn ($p) => $p->where('apps.wishlist.ids', [$product->id]));
    expect(WishlistItem::query()->whereNull('customer_id')->count())->toBe(0);
});

test('only active products of the store can be saved, and the wishlist is off until the app is on', function () {
    [$store, $product] = toolsShop();
    $this->get(ACCT.'/')->assertInertia(fn ($p) => $p->missing('apps.wishlist'));
    $this->post(ACCT.'/wishlist/toggle', ['product_id' => $product->id])->assertNotFound();

    app(AppInstaller::class)->enable($store, 'wishlist');
    $draft = makeProduct($store, ['slug' => 'draft', 'status' => 'draft']);
    $this->post(ACCT.'/wishlist/toggle', ['product_id' => $draft->id])->assertRedirect();
    $this->post(ACCT.'/wishlist/toggle', ['product_id' => 999999])->assertRedirect();
    expect(WishlistItem::query()->count())->toBe(0);
});

test('the merchant sees which products are saved most', function () {
    [$store, $product] = toolsShop(['wishlist']);
    WishlistItem::query()->create(['token' => str_repeat('a', 40), 'product_id' => $product->id]);
    WishlistItem::query()->create(['token' => str_repeat('b', 40), 'product_id' => $product->id]);

    actingAsOwner($this, $store);
    $this->get('/wishlist-report')->assertOk()->assertInertia(fn ($p) => $p
        ->component('apps/wishlist/index')->where('rows.0.saves', 2)->where('rows.0.people', 2)->where('totals.saves', 2));
});

test('a question is held until answered, then shows with the answer and the asker is emailed', function () {
    Mail::fake();
    [$store, $product] = toolsShop(['product-qa']);

    $this->post(ACCT.'/products/linen-shirt/questions', ['name' => 'Ravi', 'email' => 'ravi@example.com', 'question' => 'Does it shrink after a wash?'])->assertSessionHasNoErrors();
    $this->post(ACCT.'/products/linen-shirt/questions', ['name' => 'Ravi', 'email' => 'ravi@example.com', 'question' => 'Does it shrink after a wash?']);
    $this->post(ACCT.'/products/linen-shirt/questions', ['name' => 'Bot', 'question' => 'Buy cheap pills now please', 'website' => 'http://spam'])->assertSessionHas('success');
    $this->post(ACCT.'/products/linen-shirt/questions', ['name' => 'R', 'question' => 'short'])->assertSessionHasErrors(['name', 'question']);
    expect(ProductQuestion::query()->count())->toBe(1);

    $this->get(ACCT.'/products/linen-shirt')->assertInertia(fn ($p) => $p->where('data.slot-product_qa.qa.total', 0));

    actingAsOwner($this, $store);
    $question = ProductQuestion::query()->firstOrFail();
    $this->get('/questions')->assertOk()->assertInertia(fn ($p) => $p->component('apps/product-qa/index')->where('counts.pending', 1));
    $this->patch("/questions/{$question->id}/answer", ['answer' => ''])->assertSessionHasErrors('answer');
    $this->patch("/questions/{$question->id}/answer", ['answer' => 'It shrinks a little. Wash cold.'])->assertRedirect();
    Mail::assertQueued(StoreMessage::class, fn ($m) => $m->hasTo('ravi@example.com'));

    auth()->logout();
    $this->get(ACCT.'/products/linen-shirt')->assertInertia(fn ($p) => $p
        ->where('data.slot-product_qa.qa.total', 1)->where('data.slot-product_qa.qa.items.0.answer', 'It shrinks a little. Wash cold.')
        ->missing('data.slot-product_qa.qa.items.0.email'));
});

test('hidden and deleted questions never show', function () {
    [$store, $product] = toolsShop(['product-qa']);
    $q = ProductQuestion::query()->create(['product_id' => $product->id, 'name' => 'Ravi', 'question' => 'Is it real linen?', 'answer' => 'Yes.', 'status' => 'answered', 'answered_at' => now()]);

    $this->get(ACCT.'/products/linen-shirt')->assertInertia(fn ($p) => $p->where('data.slot-product_qa.qa.total', 1));

    actingAsOwner($this, $store);
    $this->patch("/questions/{$q->id}/hide")->assertRedirect();
    auth()->logout();
    $this->get(ACCT.'/products/linen-shirt')->assertInertia(fn ($p) => $p->where('data.slot-product_qa.qa.total', 0));
});

test('offers show on product pages only when active and the product costs enough', function () {
    [$store, $product] = toolsShop(['offers']);
    StoreOffer::query()->create(['kind' => 'bank', 'title' => '10% off on HDFC', 'text' => 'Up to ₹1,500', 'code' => 'HDFC10', 'position' => 1]);
    StoreOffer::query()->create(['kind' => 'emi', 'title' => 'No-cost EMI', 'min_amount' => 3000000, 'position' => 2]);
    StoreOffer::query()->create(['kind' => 'upi', 'title' => 'Flat ₹50 off', 'is_active' => false, 'position' => 3]);

    $this->get(ACCT.'/products/linen-shirt')->assertInertia(fn ($p) => $p
        ->has('context.product.offers', 1)->where('context.product.offers.0.title', '10% off on HDFC')->where('context.product.offers.0.label', 'Bank offer'));
});

test('the merchant manages offers and cannot add junk', function () {
    [$store] = toolsShop(['offers']);
    actingAsOwner($this, $store);

    $this->get('/offers')->assertOk()->assertInertia(fn ($p) => $p->component('apps/offers/index')->has('kinds', 5));
    $this->post('/offers', ['kind' => 'bank', 'title' => '10% off', 'code' => 'save 10!'])->assertSessionHasErrors('code');
    $this->post('/offers', ['kind' => 'wrong', 'title' => 'x'])->assertSessionHasErrors('kind');
    $this->post('/offers', ['kind' => 'coupon', 'title' => 'Festive', 'code' => 'festive10', 'min_amount' => 99900])->assertSessionHasNoErrors();

    $offer = StoreOffer::query()->firstOrFail();
    expect($offer->code)->toBe('FESTIVE10')->and($offer->is_active)->toBeTrue();
    $this->patch("/offers/{$offer->id}", ['kind' => 'coupon', 'title' => 'Festive sale', 'is_active' => false])->assertRedirect();
    expect($offer->refresh()->title)->toBe('Festive sale')->and($offer->is_active)->toBeFalse();
    $this->delete("/offers/{$offer->id}")->assertRedirect();
    expect(StoreOffer::query()->count())->toBe(0);
});

test('category pages filter by discount, and by rating when the reviews app is on', function () {
    [$store] = toolsShop(['reviews']);
    $cheap = makeProduct($store, ['title' => 'Plain', 'slug' => 'plain'], ['price' => 100000, 'compare_at_price' => null]);
    $sale = makeProduct($store, ['title' => 'Sale 30', 'slug' => 'sale-30'], ['price' => 70000, 'compare_at_price' => 100000]);
    $small = makeProduct($store, ['title' => 'Sale 10', 'slug' => 'sale-10'], ['price' => 90000, 'compare_at_price' => 100000]);
    Review::query()->create(['product_id' => $sale->id, 'rating' => 5, 'author_name' => 'A', 'status' => 'published']);
    Review::query()->create(['product_id' => $small->id, 'rating' => 2, 'author_name' => 'B', 'status' => 'published']);
    Review::query()->create(['product_id' => $cheap->id, 'rating' => 5, 'author_name' => 'C', 'status' => 'pending']);
    $titles = fn ($p) => collect($p)->pluck('title')->sort()->values()->all();

    $this->get(ACCT.'/search?q=')->assertOk();
    $this->get(ACCT.'/categories/none')->assertNotFound();

    $page = $this->get(ACCT.'/search?q=S');
    $page->assertInertia(fn ($p) => $p->where('context.listing.choices.0.key', 'discount')->where('context.listing.choices.1.key', 'rating'));

    $this->get(ACCT.'/search?q=Sale&discount=20')->assertInertia(fn ($p) => $p
        ->where('context.listing.products', fn ($rows) => $titles($rows) === ['Sale 30'])->where('context.listing.choices.0.value', '20'));
    $this->get(ACCT.'/search?q=Sale&discount=10')->assertInertia(fn ($p) => $p->where('context.listing.products', fn ($rows) => $titles($rows) === ['Sale 10', 'Sale 30']));
    $this->get(ACCT.'/search?q=Sale&rating=4')->assertInertia(fn ($p) => $p->where('context.listing.products', fn ($rows) => $titles($rows) === ['Sale 30']));
    $this->get(ACCT.'/search?q=Sale&rating=3&discount=10')->assertInertia(fn ($p) => $p->where('context.listing.products', fn ($rows) => $titles($rows) === ['Sale 30']));

    // A value that is not on offer is refused, not guessed.
    $this->get(ACCT.'/search?q=Sale&discount=99')->assertSessionHasErrors('discount');

    // With the reviews app off there is no rating filter.
    app(AppInstaller::class)->disable($store, 'reviews');
    $this->get(ACCT.'/search?q=Sale')->assertInertia(fn ($p) => $p->has('context.listing.choices', 1));
});

test('bestsellers come from recent sales, never cancelled orders, and a tag forces the badge', function () {
    [$store, $hot] = toolsShop();
    $cold = makeProduct($store, ['title' => 'Cold', 'slug' => 'cold'], ['price' => 50000]);
    $tagged = makeProduct($store, ['title' => 'Tagged', 'slug' => 'tagged', 'tags' => ['Bestseller']], ['price' => 50000]);

    $sell = fn (Product $p, int $qty) => app(OrderService::class)->create($store, [
        'items' => [['variant_id' => $p->variants->first()->id, 'quantity' => $qty]], 'email' => 'b@example.com', 'payment_method' => 'cod',
        'shipping_address' => ['name' => 'R', 'line1' => '1 Road', 'city' => 'Pune', 'state' => 'Karnataka', 'pincode' => '411001'],
    ], null, 'admin');

    $sell($hot, 4);
    $cancelled = $sell($cold, 9);
    app(OrderService::class)->cancel($cancelled, 'test', notifyCustomer: false);
    Cache::forget('bestsellers:'.$store->id);
    app(CurrentStore::class)->set($store);

    expect(app(Bestsellers::class)->ids())->toBe([$hot->id]);

    $badge = fn (string $q) => $this->get(ACCT.'/search?q='.$q)->viewData('page')['props']['context']['listing']['products'][0]['bestseller'];

    expect($badge('Linen'))->toBeTrue()->and($badge('Cold'))->toBeFalse()->and($badge('Tagged'))->toBeTrue();
});

test('category pages filter by size and colour from what the products really offer', function () {
    [$store] = toolsShop();
    $make = function (string $title, string $slug, string $option, array $values) use ($store) {
        $product = makeProduct($store, ['title' => $title, 'slug' => $slug, 'options' => [['name' => $option, 'values' => $values]]], ['title' => $values[0], 'option1' => $values[0]]);

        foreach (array_slice($values, 1) as $value) {
            $product->variants()->create(['title' => $value, 'option1' => $value, 'price' => 100000, 'inventory_quantity' => 5, 'store_id' => $store->id]);
        }

        return $product;
    };
    $make('Linen Tee', 'linen-tee', 'Size', ['S', 'M']);
    $make('Wool Tee', 'wool-tee', 'Size', ['L']);
    $make('Red Tee', 'red-tee', 'Colour', ['Red', 'Blue']);
    $titles = fn ($p) => collect($p)->pluck('title')->sort()->values()->all();

    $this->get(ACCT.'/search?q=Tee')->assertInertia(fn ($p) => $p
        ->where('context.listing.choices', fn ($c) => collect($c)->pluck('key')->all() === ['discount', 'size', 'color', 'rating'])
        ->where('context.listing.choices.1.options', fn ($o) => collect($o)->pluck('value')->all() === ['L', 'M', 'S']));

    $this->get(ACCT.'/search?q=Tee&size=M')->assertInertia(fn ($p) => $p->where('context.listing.products', fn ($rows) => $titles($rows) === ['Linen Tee']));
    $this->get(ACCT.'/search?q=Tee&size=L')->assertInertia(fn ($p) => $p->where('context.listing.products', fn ($rows) => $titles($rows) === ['Wool Tee']));
    $this->get(ACCT.'/search?q=Tee&color=Blue')->assertInertia(fn ($p) => $p->where('context.listing.products', fn ($rows) => $titles($rows) === ['Red Tee']));
    $this->get(ACCT.'/search?q=Tee&size=XXL')->assertSessionHasErrors('size');

    // Nothing to choose from on this page, no size or colour filter.
    makeProduct($store, ['title' => 'Plain Cap', 'slug' => 'plain-cap']);
    $this->get(ACCT.'/search?q=Cap')->assertInertia(fn ($p) => $p->where('context.listing.choices', fn ($c) => collect($c)->pluck('key')->all() === ['discount', 'rating']));
});

test('the store is emailed when a question comes in, unless it turned that off', function () {
    Mail::fake();
    [$store] = toolsShop(['product-qa']);

    $this->post(ACCT.'/products/linen-shirt/questions', ['name' => 'Ravi', 'question' => 'Does it shrink after a wash?'])->assertSessionHasNoErrors();
    $this->post(ACCT.'/products/linen-shirt/questions', ['name' => 'Ravi', 'question' => 'Does it shrink after a wash?']);
    Mail::assertQueued(StoreMessage::class, 1);
    Mail::assertQueued(StoreMessage::class, fn ($m) => $m->hasTo($store->owner->email) && str_contains($m->subjectText, 'Linen Shirt'));

    app(AppInstaller::class)->saveSettings($store, 'product-qa', ['notify_me' => false]);
    $this->post(ACCT.'/products/linen-shirt/questions', ['name' => 'Asha', 'question' => 'Is the fabric see-through?']);
    Mail::assertQueued(StoreMessage::class, 1);
});

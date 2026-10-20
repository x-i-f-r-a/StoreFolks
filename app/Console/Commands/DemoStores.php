<?php

namespace App\Console\Commands;

use App\Apps\Offers\Models\StoreOffer;
use App\Apps\ProductQa\Models\ProductQuestion;
use App\Apps\Reviews\Models\Review;
use App\Models\Discount;
use App\Models\Product;
use App\Models\ShippingRate;
use App\Models\Store;
use App\Models\User;
use App\Packages\ThemeSource;
use App\Platform\Apps\AppInstaller;
use App\Storefront\Demo\DemoData;
use App\Storefront\StorefrontProvisioner;
use App\Storefront\ThemeCatalog;
use App\Storefront\ThemeService;
use App\Support\CurrentStore;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Builds one public demo store per theme (demo-<theme>.<store domain>) with sample products, photos, reviews, offers and
 * questions, so a merchant can try a template before choosing it. Demo stores are read-only for visitors (nothing they do is
 * saved except filling a cart), are hidden from search engines, and belong to a platform demo account.
 */
class DemoStores extends Command
{
    protected $signature = 'storefolks:demo-stores {theme? : Only this theme} {--fresh : Delete a demo store first and build it again}';

    protected $description = 'Create or refresh a live demo store for every theme';

    public function handle(): int
    {
        // Only the platform's own themes (their slug has no publisher prefix); a developer's theme is not ours to demo.
        $themes = collect(ThemeSource::all())->reject(fn ($t) => str_contains($t['slug'], '/'))->when($this->argument('theme'), fn ($c, $slug) => $c->where('slug', $slug));

        if ($themes->isEmpty()) {
            $this->error('No such theme.');

            return self::FAILURE;
        }

        $owner = User::query()->where('email', 'demo@'.config('storefolks.store_domain'))->first() ?? $this->makeOwner();

        foreach ($themes as $theme) {
            $slug = 'demo-'.$theme['slug'];
            $existing = Store::query()->where('slug', $slug)->first();

            if ($existing && ! $this->option('fresh')) {
                $this->line("{$slug}: already there (use --fresh to rebuild)");

                continue;
            }

            $existing?->delete();
            $this->build($owner, $theme, $slug);
            $this->info("{$slug}: ready at https://{$slug}.".config('storefolks.store_domain'));
        }

        $this->newLine();
        $this->line('Locally, run `php artisan storefolks:hosts` so these addresses resolve on this computer.');

        return self::SUCCESS;
    }

    private function makeOwner(): User
    {
        return User::forceCreate([
            'name' => 'StoreFolks Demos', 'email' => 'demo@'.config('storefolks.store_domain'),
            'password' => Str::random(40), 'email_verified_at' => now(),
        ]);
    }

    /** @param array<string, mixed> $theme */
    private function build(User $owner, array $theme, string $slug): void
    {
        DB::transaction(function () use ($owner, $theme, $slug) {
            $kind = $theme['category'] ?? 'general';
            $store = Store::query()->forceCreate([
                'owner_id' => $owner->id, 'name' => $theme['name'], 'slug' => $slug, 'status' => 'active',
                'currency' => 'INR', 'timezone' => 'Asia/Kolkata', 'onboarded_at' => now(),
                'category' => array_key_exists($kind, config('storefolks.onboarding.categories')) ? $kind : 'other',
                'state' => 'Karnataka', 'city' => 'Bengaluru', 'pincode' => '560001', 'phone' => '9876543210',
                // The flag that makes a demo store read-only and hidden from search engines. Orders can never be placed on one.
                'settings' => ['demo_store' => true, 'locale' => ['languages' => ['hi', 'ta'], 'currencies' => [['code' => 'USD', 'inr_per_unit' => 83.5]]]],
            ]);

            app(CurrentStore::class)->set($store);
            app(StorefrontProvisioner::class)->ensure($store);
            app(ThemeService::class)->apply($store, $theme['slug'], resetHome: true, live: true);
            app(DemoData::class)->install($store, $kind);

            foreach (['wishlist', 'product-qa', 'offers', 'rewards', ...($kind === 'restaurant' ? ['restaurant'] : [])] as $app) {
                app(AppInstaller::class)->enable($store, $app);
            }

            $this->dress($store);
        });
    }

    /** Things a real store would have: shipping, a code, offers, reviews and a couple of answered questions. */
    private function dress(Store $store): void
    {
        ShippingRate::query()->create(['name' => 'Standard delivery', 'price' => 6000, 'is_active' => true]);
        ShippingRate::query()->create(['name' => 'Free delivery over ₹999', 'price' => 0, 'min_subtotal' => 99900, 'is_active' => true]);
        Discount::query()->create(['code' => 'WELCOME10', 'title' => 'Welcome', 'type' => 'percentage', 'value' => 10, 'is_active' => true]);

        foreach ([
            ['bank', '10% instant discount', 'On HDFC and ICICI credit cards, up to ₹1,500.', 'Valid on orders above ₹2,999. One use per card.', null, 1],
            ['upi', 'Flat ₹50 cashback on UPI', 'Pay with any UPI app on orders above ₹999.', null, null, 2],
            ['emi', 'No-cost EMI', 'On orders above ₹3,000 with major credit cards.', 'Interest is reduced from the price at checkout.', null, 3],
            ['coupon', 'First order: 10% off', 'Use the code at the cart.', null, 'WELCOME10', 4],
        ] as [$kind, $title, $text, $terms, $code, $position]) {
            StoreOffer::query()->create(compact('kind', 'title', 'text', 'terms', 'code', 'position'));
        }

        $people = [['Priya S.', 'Lucknow'], ['Ritika M.', 'Kolkata'], ['Aisha K.', 'Hyderabad'], ['Rohan D.', 'Pune']];
        $lines = [
            [5, 'Better than the photos', 'Packed beautifully and it reached in four days. Exactly as shown.'],
            [5, 'Worth every rupee', 'The quality is lovely and the finish is clean. Ordering again.'],
            [4, 'Really good', 'Looks great and fits well. Delivery was quick.'],
            [5, 'Gift was a hit', 'Bought this as a gift and they loved it.'],
        ];

        foreach (Product::query()->where('is_demo', true)->orderBy('id')->limit(6)->get() as $i => $product) {
            foreach (array_slice($lines, 0, 2 + $i % 3) as $n => [$rating, $title, $body]) {
                Review::query()->create([
                    'product_id' => $product->id, 'rating' => $rating, 'title' => $title, 'body' => $body, 'author_name' => $people[$n][0],
                    'verified' => true, 'status' => 'published', 'reviewed_at' => now()->subDays(3 + $n * 5 + $i),
                ]);
            }
        }

        $first = Product::query()->where('is_demo', true)->orderBy('id')->first();

        if ($first) {
            foreach ([
                ['Meera T.', 'How long does delivery take?', 'We pack within 48 hours. Most orders arrive in 3 to 7 working days across India, with a tracking link.'],
                ['Karan B.', 'Can I return it if it does not suit me?', 'Yes. You have 7 days after delivery to ask for a return or a replacement from your order page.'],
            ] as $n => [$name, $question, $answer]) {
                ProductQuestion::query()->create(['product_id' => $first->id, 'name' => $name, 'question' => $question, 'answer' => $answer, 'status' => 'answered', 'answered_at' => now()->subDays($n + 1)]);
            }
        }
    }
}

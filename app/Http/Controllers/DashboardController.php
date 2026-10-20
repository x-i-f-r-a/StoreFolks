<?php

namespace App\Http\Controllers;

use App\Models\Domain;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingRate;
use App\Models\Store;
use App\Models\StoreTheme;
use App\Services\StatsService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, StatsService $stats): Response
    {
        /** @var Store $store */
        $store = $request->attributes->get('store');
        $summary = $stats->summary(30);

        return Inertia::render('dashboard', [
            'setupGuide' => $this->setupGuide($store),
            'stats' => [
                'sales' => $summary['sales'],
                'orders' => $summary['orders'],
                'average_order_value' => $summary['average_order_value'],
                'customers' => $summary['customers'],
            ],
            'attention' => $this->attention($store),
            'previous' => $stats->previous(30),
            'topProducts' => $stats->topProducts(30, 5),
            'series' => $summary['series'],
            'recentOrders' => Order::query()
                ->latest('placed_at')->latest('id')->limit(5)
                ->get(['id', 'number', 'email', 'status', 'payment_status', 'fulfillment_status', 'total', 'placed_at']),
        ]);
    }

    /**
     * Things that need the merchant's action right now. Each count is a real query; nothing is estimated.
     *
     * @return array{toShip: int, unpaid: int, outOfStock: int, lowStock: int, drafts: int}
     */
    private function attention(Store $store): array
    {
        $open = Order::query()->where('status', 'open');
        $threshold = (int) $store->setting('low_stock_threshold');
        $tracked = ProductVariant::query()->where('track_inventory', true)->where('allow_backorder', false)
            ->whereHas('product', fn ($q) => $q->where('status', 'active'));

        return [
            'toShip' => (clone $open)->where('fulfillment_status', '!=', 'fulfilled')->count(),
            'unpaid' => (clone $open)->where('payment_status', 'pending')->count(),
            'outOfStock' => (clone $tracked)->where('inventory_quantity', '<=', 0)->distinct()->count('product_id'),
            'lowStock' => (clone $tracked)->where('inventory_quantity', '>', 0)->where('inventory_quantity', '<=', $threshold)->distinct()->count('product_id'),
            'drafts' => Product::query()->where('status', 'draft')->count(),
        ];
    }

    /**
     * Steps that get a new store ready to sell. Items without an `href`
     * belong to features that are not built yet and render as "coming soon".
     *
     * @return list<array{key: string, title: string, description: string, done: bool, href: string|null}>
     */
    private function setupGuide(Store $store): array
    {
        $hasBusinessDetails = filled($store->phone) && filled($store->address_line) && filled($store->state);

        return [
            [
                'key' => 'create_store',
                'title' => 'Create your store',
                'description' => 'Your store is set up and ready.',
                'done' => true,
                'href' => null,
            ],
            [
                'key' => 'add_product',
                'title' => 'Add your first product',
                'description' => 'Upload photos, set a price and track stock.',
                'done' => Product::query()->where('is_demo', false)->exists(),
                'href' => route('products.create', absolute: false),
            ],
            [
                'key' => 'choose_template',
                'title' => 'Choose a theme and make it yours',
                'description' => 'Pick a theme for your kind of store, then edit the pages in the editor.',
                'done' => StoreTheme::query()->where('theme_slug', '!=', 'starter')->exists(),
                'href' => route('online-store.index', absolute: false),
            ],
            [
                'key' => 'connect_payments',
                'title' => 'Set up payments',
                'description' => 'Enable Cash on Delivery now. Razorpay and Cashfree arrive as apps.',
                'done' => array_key_exists('cod_enabled', $store->settings ?? []),
                'href' => route('settings.payments.edit', absolute: false),
            ],
            [
                'key' => 'setup_shipping',
                'title' => 'Set up shipping rates',
                'description' => 'Add a flat or free-shipping rate customers will pay.',
                'done' => ShippingRate::query()->exists(),
                'href' => route('settings.shipping.index', absolute: false),
            ],
            [
                'key' => 'business_details',
                'title' => 'Add business details',
                'description' => 'Phone, address and GSTIN for invoices and shipping.',
                'done' => $hasBusinessDetails,
                'href' => route('settings.store.edit', absolute: false),
            ],
            [
                'key' => 'connect_domain',
                'title' => 'Connect your domain',
                'description' => 'Use your own domain instead of the free address.',
                'done' => Domain::query()->exists(),
                'href' => route('settings.domains.index', absolute: false),
            ],
        ];
    }
}

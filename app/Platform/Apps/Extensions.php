<?php

namespace App\Platform\Apps;

use App\Models\Customer;
use App\Models\Order;
use Closure;

/**
 * What apps have plugged into the core, collected at boot. The core asks this class "does any app
 * contribute here?" and never names an app. Every contribution is tied to its app id, so it is
 * ignored for any store where that app is off.
 */
class Extensions
{
    /** @var array<string, array{app: string, resolver: Closure}> */
    private array $sectionData = [];

    /** @var array<int, array{app: string, resolver: Closure}> */
    private array $productContext = [];

    /** @var array<string, array<int, array{app: string, section: array<string, mixed>}>> */
    private array $slots = [];

    /** @var array<int, array{app: string, resolver: Closure}> */
    private array $tracking = [];

    /** @var array<int, array{app: string, resolver: Closure}> */
    private array $orderLinks = [];

    /** @var array<int, array{app: string, resolver: Closure}> */
    private array $orderContext = [];

    /** @var array<int, array{app: string, title: string, href: string}> */
    private array $nav = [];

    /** @var array<string, array<int, array{app: string, resolver: Closure}>> */
    private array $extras = [];

    /** @var array<int, array{app: string, resolver: Closure}> */
    private array $checkoutModes = [];

    /** @var array<int, array{app: string, resolver: Closure}> */
    private array $widgets = [];

    /** @var array<int, array{app: string, resolver: Closure}> */
    private array $cartPerks = [];

    public function __construct(private AppGate $gate) {}

    /** @var array<int, array{app: string, key: string, label: string, options: array<string, string>, apply: Closure}> */
    private array $catalogFilters = [];

    /** @var array<int, array{app: string, resolver: Closure}> */
    private array $shared = [];

    public function addCatalogFilter(string $app, string $key, string $label, array $options, Closure $apply): void
    {
        $this->catalogFilters[] = compact('app', 'key', 'label', 'options', 'apply');
    }

    /**
     * Filters apps add to category and search pages, for stores where the app is on. Each is {key, label, options: value => label, apply}.
     *
     * @return array<int, array{key: string, label: string, options: array<string, string>, apply: Closure}>
     */
    public function catalogFilters(int $storeId): array
    {
        return array_values(array_map(
            fn ($f) => ['key' => $f['key'], 'label' => $f['label'], 'options' => $f['options'], 'apply' => $f['apply']],
            array_filter($this->catalogFilters, fn ($f) => $this->gate->enabled($f['app'], $storeId)),
        ));
    }

    public function addShared(string $app, Closure $resolver): void
    {
        $this->shared[] = ['app' => $app, 'resolver' => $resolver];
    }

    /**
     * Small facts apps hand every storefront page (which products are on a wishlist, say), keyed by app id. The storefront
     * reads them from `apps.<id>`; they are never code.
     *
     * @return array<string, mixed>
     */
    public function shared(int $storeId): array
    {
        $out = [];

        foreach ($this->shared as $entry) {
            if ($this->gate->enabled($entry['app'], $storeId) && ($data = ($entry['resolver'])($storeId)) !== null) {
                $out[$entry['app']] = $data;
            }
        }

        return $out;
    }

    public function addWidget(string $app, Closure $resolver): void
    {
        $this->widgets[] = ['app' => $app, 'resolver' => $resolver];
    }

    /**
     * Small floating pieces apps put on every page of the store, such as a chat button. Each is {type, props}; the storefront only
     * draws the types it ships, so an app asks for a widget and never sends code.
     *
     * @return array<int, array{type: string, props: array<string, mixed>}>
     */
    public function widgets(int $storeId): array
    {
        $out = [];

        foreach ($this->widgets as $entry) {
            if ($this->gate->enabled($entry['app'], $storeId) && ($widget = ($entry['resolver'])($storeId))) {
                $out[] = $widget;
            }
        }

        return $out;
    }

    /** @var array<int, array{app: string, resolver: Closure}> */
    private array $accountLinks = [];

    public function addAccountLink(string $app, Closure $resolver): void
    {
        $this->accountLinks[] = ['app' => $app, 'resolver' => $resolver];
    }

    /**
     * Pages apps add to a shopper's account menu, such as "Reward coins". Each is {label, href}.
     *
     * @return array<int, array{label: string, href: string}>
     */
    public function accountLinks(int $storeId, Customer $customer): array
    {
        $out = [];

        foreach ($this->accountLinks as $entry) {
            if ($this->gate->enabled($entry['app'], $storeId) && ($link = ($entry['resolver'])($customer))) {
                $out[] = $link;
            }
        }

        return $out;
    }

    public function addCartPerk(string $app, Closure $resolver): void
    {
        $this->cartPerks[] = ['app' => $app, 'resolver' => $resolver];
    }

    /**
     * Offers apps make to this shopper on the cart page, such as "use your reward coins". Each is {id, title, text, button, href};
     * the button posts to href, which is the app's own storefront route.
     *
     * @param  array<string, mixed>  $quote  The cart as priced now.
     * @return array<int, array{id: string, title: string, text: string, button: string, href: string}>
     */
    public function cartPerks(int $storeId, ?Customer $customer, array $quote): array
    {
        $out = [];

        foreach ($this->cartPerks as $entry) {
            if ($this->gate->enabled($entry['app'], $storeId) && ($perk = ($entry['resolver'])($customer, $quote))) {
                $out[] = $perk;
            }
        }

        return $out;
    }

    public function addNav(string $app, string $title, string $href): void
    {
        $this->nav[] = ['app' => $app, 'title' => $title, 'href' => $href];
    }

    /**
     * Sidebar links apps registered from code, for the stores where the app is on.
     *
     * @return array<int, array{app: string, title: string, href: string}>
     */
    public function navFor(int $storeId): array
    {
        return array_values(array_filter($this->nav, fn ($n) => $this->gate->enabled($n['app'], $storeId)));
    }

    public function addExtras(string $app, string $blockType, Closure $resolver): void
    {
        $this->extras[$blockType][] = ['app' => $app, 'resolver' => $resolver];
    }

    /**
     * Extra data apps add to a section the core already loads (for example the order type on a menu), for stores where the app is on.
     *
     * @param  array<string, mixed>  $props
     * @return array<string, mixed>
     */
    public function extrasFor(string $blockType, array $props, int $storeId): array
    {
        $out = [];

        foreach ($this->extras[$blockType] ?? [] as $entry) {
            if ($this->gate->enabled($entry['app'], $storeId)) {
                $out = array_merge($out, ($entry['resolver'])($props));
            }
        }

        return $out;
    }

    public function addCheckoutMode(string $app, Closure $resolver): void
    {
        $this->checkoutModes[] = ['app' => $app, 'resolver' => $resolver];
    }

    /**
     * How an app wants this checkout to run: {type, label, address (bool), note, tags}. Null when no app has a say. Takeaway and
     * dine-in orders need no delivery address and no shipping charge, for example.
     *
     * @return array{type: string, label: string, address: bool, note: ?string, tags: array<int, string>}|null
     */
    public function checkoutMode(int $storeId): ?array
    {
        foreach ($this->checkoutModes as $entry) {
            if ($this->gate->enabled($entry['app'], $storeId) && ($mode = ($entry['resolver'])())) {
                return $mode;
            }
        }

        return null;
    }

    public function addOrderLink(string $app, Closure $resolver): void
    {
        $this->orderLinks[] = ['app' => $app, 'resolver' => $resolver];
    }

    /**
     * Links apps add to a shopper's view of one order, such as "Return or replace".
     *
     * @return array<int, array{label: string, href: string}>
     */
    public function orderLinks(Order $order): array
    {
        $out = [];

        foreach ($this->orderLinks as $entry) {
            if ($this->gate->enabled($entry['app'], $order->store_id) && ($link = ($entry['resolver'])($order))) {
                $out[] = $link;
            }
        }

        return $out;
    }

    public function addOrderContext(string $app, Closure $resolver): void
    {
        $this->orderContext[] = ['app' => $app, 'resolver' => $resolver];
    }

    /** @return array<string, array<string, mixed>> What each app that is on for this store says about the order, by app id. */
    public function orderContext(Order $order): array
    {
        $out = [];

        foreach ($this->orderContext as $entry) {
            if ($this->gate->enabled($entry['app'], $order->store_id) && ($data = ($entry['resolver'])($order))) {
                $out[$entry['app']] = $data;
            }
        }

        return $out;
    }

    public function addTracking(string $app, Closure $resolver): void
    {
        $this->tracking[] = ['app' => $app, 'resolver' => $resolver];
    }

    public function addSectionData(string $app, string $blockType, Closure $resolver): void
    {
        $this->sectionData[$blockType] = ['app' => $app, 'resolver' => $resolver];
    }

    public function addProductContext(string $app, Closure $resolver): void
    {
        $this->productContext[] = ['app' => $app, 'resolver' => $resolver];
    }

    /** @param array<string, mixed> $section A section template: type, variant, props, style. */
    public function addSlot(string $app, string $slot, array $section): void
    {
        $this->slots[$slot][] = ['app' => $app, 'section' => $section];
    }

    /**
     * Data for a section an app owns, or null when no app does (or the app is off for this store).
     *
     * @param  array<string, mixed>  $props
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>|null
     */
    public function dataFor(string $blockType, array $props, array $context, int $storeId): ?array
    {
        $entry = $this->sectionData[$blockType] ?? null;

        if (! $entry || ! $this->gate->enabled($entry['app'], $storeId)) {
            return null;
        }

        return ($entry['resolver'])($props, $context);
    }

    /**
     * What the storefront should report to analytics tools for this page, from the apps that are on:
     * a list of {provider, id, events}. Nothing here is code; the page's own script reads it.
     *
     * @param  array<string, mixed>  $context
     * @return array<int, array<string, mixed>>
     */
    public function tracking(string $pageType, array $context, int $storeId): array
    {
        $out = [];

        foreach ($this->tracking as $entry) {
            if ($this->gate->enabled($entry['app'], $storeId) && ($found = ($entry['resolver'])($pageType, $context))) {
                $out[] = $found;
            }
        }

        return $out;
    }

    /**
     * Extra fields apps add to the product the page shows (for example a rating).
     *
     * @param  array<string, mixed>  $product
     * @return array<string, mixed>
     */
    public function extendProduct(array $product, int $storeId): array
    {
        foreach ($this->productContext as $entry) {
            if ($this->gate->enabled($entry['app'], $storeId)) {
                $product = array_merge($product, ($entry['resolver'])($product));
            }
        }

        return $product;
    }

    /**
     * Sections apps want on a page at a named slot, for stores where the app is on.
     *
     * @return array<int, array<string, mixed>>
     */
    public function slot(string $slot, int $storeId): array
    {
        return array_values(array_map(
            fn ($e) => $e['section'],
            array_filter($this->slots[$slot] ?? [], fn ($e) => $this->gate->enabled($e['app'], $storeId)),
        ));
    }
}

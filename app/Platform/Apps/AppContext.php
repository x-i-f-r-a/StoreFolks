<?php

namespace App\Platform\Apps;

use App\Models\Store;
use App\Payments\PaymentContext;
use App\Payments\PaymentGateway;
use App\Payments\PaymentOffer;
use App\Payments\PaymentRegistry;
use App\Shipping\ShippingCarrier;
use App\Shipping\ShippingRegistry;
use App\Support\Hosts;
use Closure;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;

/**
 * An app's window onto the platform. Today it offers events; slots, capabilities and head hooks join
 * it as the apps that need them are built. Listeners run only for stores where the app is on, and an
 * exception in one app is reported and contained: it never reaches checkout or another app.
 */
class AppContext
{
    /** @param array<string, mixed> $manifest */
    public function __construct(public readonly array $manifest, private AppGate $gate, private ?Extensions $extensions = null) {}

    public function id(): string
    {
        return $this->manifest['id'];
    }

    /** Data for a section type this app owns (the page's other data is loaded by the core). */
    public function sectionData(string $blockType, Closure $resolver): void
    {
        $this->extensions?->addSectionData($this->id(), $blockType, $resolver);
    }

    /** Add fields to the product a product page shows, such as a rating. */
    public function productContext(Closure $resolver): void
    {
        $this->extensions?->addProductContext($this->id(), $resolver);
    }

    /**
     * Put a section on a page at a named slot ("product.after_main", "product.end") unless the merchant
     * already placed one of that type there.
     *
     * @param  array<string, mixed>  $section
     */
    public function slot(string $slot, array $section): void
    {
        $this->extensions?->addSlot($this->id(), $slot, $section);
    }

    /**
     * Add a link under this app in the merchant's sidebar (a page the app registered with admin(), such as a list or an editor).
     * Links can also be declared in app.json under admin.nav; use this when the page is only known in code.
     */
    public function nav(string $title, string $href): void
    {
        if (! preg_match('~^/[a-z0-9/_?=&#-]*$~', $href)) {
            throw new \InvalidArgumentException("Sidebar link {$href} must be a path starting with /.");
        }

        $this->extensions?->addNav($this->id(), $title, $href);
    }

    /**
     * Add data to a section the core already loads. The closure gets the section's props and returns an array that is merged
     * into the section's data.
     */
    public function sectionExtras(string $blockType, Closure $resolver): void
    {
        $this->extensions?->addExtras($this->id(), $blockType, $resolver);
    }

    /**
     * Put a small floating piece on every page of the store (a chat button, say). The closure gets the store id and returns
     * {type, props} or null. Only widget types the storefront ships are drawn.
     */
    public function widget(Closure $resolver): void
    {
        $this->extensions?->addWidget($this->id(), $resolver);
    }

    /**
     * Add a filter to category and search pages. `$options` maps each value the shopper can pick to its label; `$apply` gets the
     * product query and the chosen value and narrows the query.
     *
     * @param  array<string, string>  $options
     */
    public function catalogFilter(string $key, string $label, array $options, Closure $apply): void
    {
        $this->extensions?->addCatalogFilter($this->id(), $key, $label, $options, $apply);
    }

    /**
     * Hand every storefront page a small fact, read by the storefront as `apps.<this app's id>`. The closure gets the store id
     * and returns data or null. Keep it small: it travels with every page.
     */
    public function share(Closure $resolver): void
    {
        $this->extensions?->addShared($this->id(), $resolver);
    }

    /** Add a page to the shopper's account menu. The closure gets the logged-in customer and returns {label, href} or null. */
    public function accountLink(Closure $resolver): void
    {
        $this->extensions?->addAccountLink($this->id(), $resolver);
    }

    /**
     * Make the shopper an offer on the cart page, such as spending reward coins. The closure gets the logged-in customer (or null) and
     * the priced cart, and returns {id, title, text, button, href} or null; the button posts to href, a route the app registered.
     */
    public function cartPerk(Closure $resolver): void
    {
        $this->extensions?->addCartPerk($this->id(), $resolver);
    }

    /**
     * Change how checkout runs, for example no address and no shipping for takeaway. The closure returns
     * {type, label, address, note, tags} or null for a normal checkout.
     */
    public function checkoutMode(Closure $resolver): void
    {
        $this->extensions?->addCheckoutMode($this->id(), $resolver);
    }

    /**
     * Add a link to the shopper's page for one order. The closure gets the order and returns {label, href} or null.
     */
    public function orderLink(Closure $resolver): void
    {
        $this->extensions?->addOrderLink($this->id(), $resolver);
    }

    /**
     * Add live facts to the shopper's page for one order, such as a kitchen's progress. The closure gets the order and returns
     * an array (or null); it is shown under the app's id.
     */
    public function orderContext(Closure $resolver): void
    {
        $this->extensions?->addOrderContext($this->id(), $resolver);
    }

    /**
     * Report page activity to an analytics tool. The resolver gets the page type and its data and returns
     * {provider, id, events: [{name, data, id}]} or null. The storefront's own script sends it; the app never ships script.
     */
    public function tracking(Closure $resolver): void
    {
        $this->extensions?->addTracking($this->id(), $resolver);
    }

    /**
     * Offer a payment method paid in person (cash on delivery, say): no provider, only rules. The closure gets the store and
     * what is known about the order and answers with a PaymentOffer: usable or not, its fee, and a line of help for the shopper.
     *
     * @param  Closure(Store, PaymentContext): PaymentOffer  $rules
     */
    public function offlinePaymentMethod(string $id, string $label, Closure $rules): void
    {
        app(PaymentRegistry::class)->addOffline($this->id(), $id, $label, $rules);
    }

    /**
     * Offer an online payment method at checkout. Shown only while this app is on and the gateway says it is set up.
     *
     * @param  class-string<PaymentGateway>  $gateway
     */
    public function paymentGateway(string $id, string $label, string $gateway): void
    {
        app(PaymentRegistry::class)->add($this->id(), $id, $label, $gateway);
    }

    /**
     * Offer a courier on the order screen. Shown only while this app is on and the carrier says it is set up.
     *
     * @param  class-string<ShippingCarrier>  $carrier
     */
    public function shippingCarrier(string $id, string $label, string $carrier): void
    {
        app(ShippingRegistry::class)->add($this->id(), $id, $label, $carrier);
    }

    /** Pages for the merchant dashboard. Only reachable when the app is on for the store. */
    public function admin(Closure $routes): void
    {
        Route::middleware(['web', 'auth', 'verified', 'store.onboarded', 'app.on:'.$this->id()])->group($routes);
    }

    /** Public pages on the store's own address. Only reachable when the app is on for the store. */
    public function storefront(Closure $routes): void
    {
        Route::domain('{storeHost}')
            ->where(['storeHost' => Hosts::storeHostPattern()])
            ->middleware(['web', 'storefront', 'app.on:'.$this->id()])
            ->name('storefront.')
            ->group($routes);
    }

    /** Jobs that run on a timetable. */
    public function schedule(Closure $define): void
    {
        $this->afterBoot[] = fn () => app()->booted(fn () => $define(app(Schedule::class)));
    }

    /** @var array<int, Closure> */
    public array $afterBoot = [];

    /**
     * Run $listener::$method when $event fires, but only for stores that have this app on.
     *
     * @param  class-string  $event
     * @param  class-string  $listener
     */
    public function listen(string $event, string $listener, string $method = 'handle'): void
    {
        Event::listen($event, function (object $payload) use ($listener, $method) {
            $storeId = $payload instanceof StoreEvent ? $payload->storeId() : null;

            if ($storeId === null || ! $this->gate->enabled($this->id(), $storeId)) {
                return;
            }

            try {
                app($listener)->{$method}($payload);
            } catch (\Throwable $e) {
                Log::warning("App {$this->id()} failed on ".class_basename($payload).': '.$e->getMessage());
                report($e);
            }
        });
    }
}

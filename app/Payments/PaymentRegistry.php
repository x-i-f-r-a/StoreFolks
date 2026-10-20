<?php

namespace App\Payments;

use App\Models\Store;
use App\Platform\Apps\AppGate;

/** The online payment methods apps have added. A method is offered only while its app is on and set up. */
class PaymentRegistry
{
    /** @var array<string, array{label: string, class: class-string<PaymentGateway>, app: string}> */
    private array $gateways = [];

    /** @var array<string, array{label: string, rules: \Closure, app: string}> Methods paid in person (cash on delivery and the like): no provider, just rules. */
    private array $offline = [];

    public function __construct(private AppGate $gate) {}

    /** @param \Closure(Store, PaymentContext): PaymentOffer $rules */
    public function addOffline(string $app, string $id, string $label, \Closure $rules): void
    {
        $this->offline[$id] = ['label' => $label, 'rules' => $rules, 'app' => $app];
    }

    /** The offline method's answer for this order, or null when no app provides it (or its app is off for the store). */
    public function offer(string $id, Store $store, PaymentContext $context): ?PaymentOffer
    {
        $entry = $this->offline[$id] ?? null;

        return $entry && $this->gate->enabled($entry['app'], $store->id) ? ($entry['rules'])($store, $context) : null;
    }

    /** The fee a method adds to this order (0 when it has none or is not in use). */
    public function fee(string $id, Store $store, PaymentContext $context): int
    {
        $offer = $this->offer($id, $store, $context);

        return $offer && $offer->available ? $offer->fee : 0;
    }

    /**
     * Why an offline method cannot be used for this order, or null when it can (or is not an offline method).
     * Checked again when the order is placed, so a changed page cannot get around a rule.
     */
    public function refusal(string $id, Store $store, PaymentContext $context): ?string
    {
        $offer = $this->offer($id, $store, $context);

        return $offer && ! $offer->available ? ($offer->reason ?? 'That payment method is not available for this order.') : null;
    }

    /** @return array<int, array{id: string, label: string, reason: string}> Offline methods that exist but cannot be used for this order. */
    public function unavailable(Store $store, PaymentContext $context): array
    {
        $out = [];

        foreach ($this->offline as $id => $entry) {
            $offer = $this->offer($id, $store, $context);

            if ($offer && ! $offer->available && $offer->reason) {
                $out[] = ['id' => $id, 'label' => $offer->label ?? $entry['label'], 'reason' => $offer->reason];
            }
        }

        return $out;
    }

    /** @param class-string<PaymentGateway> $class */
    public function add(string $app, string $id, string $label, string $class): void
    {
        $this->gateways[$id] = ['label' => $label, 'class' => $class, 'app' => $app];
    }

    public function knows(string $id): bool
    {
        return isset($this->gateways[$id]);
    }

    /** Every payment method id apps provide, online or offline (a typed-in id is checked against this). */
    public function isOffline(string $id): bool
    {
        return isset($this->offline[$id]);
    }

    /** @return array<int, string> */
    public function ids(): array
    {
        return array_keys($this->gateways);
    }

    /** The gateway for an order's payment method, if an app provides one and it is on for the store. */
    public function find(string $id, Store $store): ?PaymentGateway
    {
        $entry = $this->gateways[$id] ?? null;

        return $entry && $this->gate->enabled($entry['app'], $store->id) ? app($entry['class']) : null;
    }

    /** @return array<int, array{id: string, label: string, fee: int, note: ?string}> */
    public function methods(Store $store, ?PaymentContext $context = null): array
    {
        $methods = [];
        $context ??= new PaymentContext(0);

        foreach ($this->gateways as $id => $entry) {
            if ($this->find($id, $store)?->ready($store)) {
                $methods[] = ['id' => $id, 'label' => $entry['label'], 'fee' => 0, 'note' => null];
            }
        }

        foreach ($this->offline as $id => $entry) {
            $offer = $this->offer($id, $store, $context);

            if ($offer && $offer->available) {
                $methods[] = ['id' => $id, 'label' => $offer->label ?? $entry['label'], 'fee' => $offer->fee, 'note' => $offer->note];
            }
        }

        return $methods;
    }
}

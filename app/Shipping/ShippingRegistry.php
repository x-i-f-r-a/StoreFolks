<?php

namespace App\Shipping;

use App\Models\Store;
use App\Platform\Apps\AppGate;

/** The couriers apps have added. One is offered on the order screen only while its app is on and set up. */
class ShippingRegistry
{
    /** @var array<string, array{label: string, class: class-string<ShippingCarrier>, app: string}> */
    private array $carriers = [];

    public function __construct(private AppGate $gate) {}

    /** @param class-string<ShippingCarrier> $class */
    public function add(string $app, string $id, string $label, string $class): void
    {
        $this->carriers[$id] = ['label' => $label, 'class' => $class, 'app' => $app];
    }

    /** @return array<int, string> */
    public function ids(): array
    {
        return array_keys($this->carriers);
    }

    public function appOf(string $id): ?string
    {
        return $this->carriers[$id]['app'] ?? null;
    }

    public function find(string $id, Store $store): ?ShippingCarrier
    {
        $entry = $this->carriers[$id] ?? null;

        return $entry && $this->gate->enabled($entry['app'], $store->id) ? app($entry['class']) : null;
    }

    /** @return array<int, array{id: string, label: string}> */
    public function available(Store $store): array
    {
        $out = [];

        foreach ($this->carriers as $id => $entry) {
            if ($this->find($id, $store)?->ready($store)) {
                $out[] = ['id' => $id, 'label' => $entry['label']];
            }
        }

        return $out;
    }
}

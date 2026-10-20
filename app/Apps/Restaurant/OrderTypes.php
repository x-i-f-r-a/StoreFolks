<?php

namespace App\Apps\Restaurant;

use App\Models\Order;
use App\Models\Store;
use App\Platform\Apps\AppInstaller;
use App\Support\CurrentStore;

/**
 * How a shopper wants their food: delivered, collected (takeaway) or eaten in (dine-in, at a table). The choice lives in the
 * shopper's session, set from the menu or by scanning the QR code on a table, and decides what checkout asks for.
 */
class OrderTypes
{
    public const TYPES = ['delivery' => 'Delivery', 'takeaway' => 'Takeaway', 'dine_in' => 'Dine-in'];

    private const KEY = 'restaurant.order';

    public function __construct(private AppInstaller $settings) {}

    public function store(): Store
    {
        return Store::query()->findOrFail(app(CurrentStore::class)->id());
    }

    /** @return array<string, string> The types this restaurant takes, key => label. */
    public function enabled(Store $store): array
    {
        return array_filter(self::TYPES, fn ($label, $key) => (bool) $this->settings->setting($store, 'restaurant', 'accept_'.$key, true), ARRAY_FILTER_USE_BOTH);
    }

    /** @return array{type: string, table: ?string} */
    public function current(Store $store): array
    {
        $saved = (array) session(self::KEY, []);
        $enabled = $this->enabled($store);
        $type = isset($enabled[$saved['type'] ?? '']) ? $saved['type'] : (array_key_first($enabled) ?? 'delivery');

        return ['type' => $type, 'table' => $type === 'dine_in' ? ($saved['table'] ?? null) : null];
    }

    public function set(Store $store, string $type, ?string $table): void
    {
        if (isset($this->enabled($store)[$type])) {
            session([self::KEY => ['type' => $type, 'table' => $type === 'dine_in' ? $this->cleanTable($table) : null]]);
        }
    }

    /** A table is a short name or number: letters, digits, a dash. Anything else is dropped. */
    public function cleanTable(?string $table): ?string
    {
        $table = trim((string) preg_replace('/[^A-Za-z0-9 -]/', '', (string) $table));

        return $table === '' ? null : mb_substr($table, 0, 12);
    }

    /** What the menu shows: the types on offer, the one chosen and the usual wait. */
    public function forMenu(): array
    {
        $store = $this->store();

        return [
            'mode' => $this->current($store) + [
                'types' => collect($this->enabled($store))->map(fn ($label, $key) => ['key' => $key, 'label' => $label])->values()->all(),
                'eta' => trim((string) $this->settings->setting($store, 'restaurant', 'eta', '')),
            ],
            'active' => $this->activeOrder(),
        ];
    }

    /** The shopper's latest order while the kitchen is still on it, so the menu can say where it is. */
    private function activeOrder(): ?array
    {
        $order = Order::query()->where('public_token', (string) session('restaurant.last'))->first();
        $tracker = $order ? app(Kitchen::class)->tracker($order) : null;

        return $tracker && ! $tracker['finished'] ? ['number' => $order->number, 'label' => $tracker['label'], 'href' => '/orders/'.$order->public_token] : null;
    }

    /**
     * What checkout does for this type. Takeaway and dine-in need no address and no shipping charge.
     *
     * @return array{type: string, label: string, address: bool, note: string, tags: array<int, string>, table: ?string, help: ?string, incomplete: ?string}
     */
    public function forCheckout(): array
    {
        $now = $this->current($this->store());
        $dine = $now['type'] === 'dine_in';
        $label = $dine ? 'Dine-in'.($now['table'] ? ' · Table '.$now['table'] : '') : self::TYPES[$now['type']];

        return [
            'type' => $now['type'],
            'label' => $label,
            'address' => $now['type'] === 'delivery',
            'note' => $label,
            'tags' => [$now['type']],
            'table' => $now['table'],
            'help' => match ($now['type']) {
                'takeaway' => 'You collect your order from the restaurant. No delivery address needed.',
                'dine_in' => 'We bring your order to your table. No delivery address needed.',
                default => null,
            },
            'incomplete' => $dine && ! $now['table'] ? 'Enter your table number before you place a dine-in order.' : null,
        ];
    }
}

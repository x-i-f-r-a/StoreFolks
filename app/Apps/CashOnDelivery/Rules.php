<?php

namespace App\Apps\CashOnDelivery;

use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Payments\PaymentContext;
use App\Payments\PaymentOffer;

/**
 * When cash on delivery may be used and what it costs. A store that never opened the app's page keeps working
 * exactly as before: the on/off switch and fee it had are the starting values.
 */
class Rules
{
    public const REFUSE_GENERIC = 'Cash on delivery is not available for this order. Please pay online.';

    /** @return array<string, mixed> */
    public static function defaults(Store $store): array
    {
        $fee = (int) $store->setting('cod_fee');

        return [
            'enabled' => (bool) $store->setting('cod_enabled'),
            'label' => 'Cash on delivery',
            'note' => 'Pay in cash or UPI when your order arrives.',
            'fee_type' => $fee > 0 ? 'flat' : 'none', // none | flat | percent
            'fee_amount' => $fee, // paise when flat, a percentage (like 2 or 2.5) when percent
            'free_above' => 0, // paise; no fee on orders of at least this much
            'min_order' => 0,
            'max_order' => 0,
            'states' => [], // only these states; empty means everywhere
            'allow_pincodes' => [], // only these PIN codes; empty means no limit
            'block_pincodes' => [],
            'block_contacts' => [], // phone numbers and emails that cannot use it
            'max_open_per_phone' => 0, // cash orders from one number that may be waiting at a time; 0 means no limit
            'exclude_categories' => [], // category ids whose products cannot be bought this way
        ];
    }

    /** @return array<string, mixed> */
    public static function for(Store $store): array
    {
        return array_replace(self::defaults($store), (array) data_get($store->settings, 'cod', []));
    }

    public static function offer(Store $store, PaymentContext $c): PaymentOffer
    {
        $r = self::for($store);
        $label = (string) $r['label'];

        if (! $r['enabled']) {
            return new PaymentOffer(false);
        }

        $no = fn (string $reason) => new PaymentOffer(false, 0, $reason, null, $label);
        $money = fn (int $paise) => '₹'.number_format($paise / 100, $paise % 100 === 0 ? 0 : 2);

        // Order value, once there is something in the cart.
        if ($c->subtotal > 0) {
            if ($r['min_order'] > 0 && $c->subtotal < $r['min_order']) {
                return $no("$label is available on orders of {$money($r['min_order'])} or more.");
            }

            if ($r['max_order'] > 0 && $c->subtotal > $r['max_order']) {
                return $no("$label is available on orders up to {$money($r['max_order'])}. Please pay online for a larger order.");
            }
        }

        if ($c->state && $r['states'] !== [] && ! in_array(strtolower($c->state), array_map('strtolower', $r['states']), true)) {
            return $no("$label is not available in {$c->state}.");
        }

        if ($c->pincode) {
            if (in_array($c->pincode, $r['block_pincodes'], true) || ($r['allow_pincodes'] !== [] && ! in_array($c->pincode, $r['allow_pincodes'], true))) {
                return $no("$label is not available for PIN code {$c->pincode}. Please pay online.");
            }
        }

        $phone = self::digits($c->phone);
        $email = strtolower(trim((string) $c->email));

        if (($phone && in_array($phone, $r['block_contacts'], true)) || ($email !== '' && in_array($email, $r['block_contacts'], true))) {
            // The reason does not say why: a blocked number should not learn which list it is on.
            return $no(self::REFUSE_GENERIC);
        }

        if ($r['max_open_per_phone'] > 0 && $phone) {
            $open = Order::query()->where('payment_method', 'cod')->where('status', 'open')->where('payment_status', 'pending')
                ->where(fn ($q) => $q->where('phone', $phone)->orWhere('shipping_address->phone', $phone))->count();

            if ($open >= $r['max_open_per_phone']) {
                return $no("You already have $open cash on delivery order".($open === 1 ? '' : 's').' on the way. Please pay online for this one, or wait until they arrive.');
            }
        }

        if ($r['exclude_categories'] !== [] && $c->productIds !== []
            && Product::query()->whereIn('id', $c->productIds)->whereHas('categories', fn ($q) => $q->whereIn('categories.id', $r['exclude_categories']))->exists()) {
            return $no("$label is not available for some items in your cart.");
        }

        return new PaymentOffer(true, self::fee($r, $c->subtotal), null, (string) $r['note'], $label);
    }

    /** @param array<string, mixed> $r */
    private static function fee(array $r, int $subtotal): int
    {
        if ($r['fee_type'] === 'none' || $r['fee_amount'] <= 0 || ($r['free_above'] > 0 && $subtotal >= $r['free_above'])) {
            return 0;
        }

        return $r['fee_type'] === 'percent' ? (int) round($subtotal * ((float) $r['fee_amount']) / 100) : (int) $r['fee_amount'];
    }

    public static function digits(?string $raw): ?string
    {
        $d = preg_replace('/\D/', '', (string) $raw);
        $d = strlen($d) === 12 && str_starts_with($d, '91') ? substr($d, 2) : $d;

        return preg_match('/^[6-9]\d{9}$/', $d) ? $d : null;
    }
}

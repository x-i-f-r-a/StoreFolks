<?php

namespace App\Apps\WhatsApp;

use App\Models\Store;
use App\Platform\Apps\AppContext;
use App\Platform\Apps\AppEntry;
use App\Platform\Apps\AppInstaller;

/**
 * A floating WhatsApp chat button. The shopper's own phone opens the chat (wa.me), so nothing passes through the platform.
 * Plugs in through the widget seam only.
 */
class WhatsAppApp implements AppEntry
{
    public function register(AppContext $app): void
    {
        $app->widget(function (int $storeId) {
            $store = Store::query()->find($storeId);

            if (! $store) {
                return null;
            }

            $setting = fn (string $key, mixed $default = null) => app(AppInstaller::class)->setting($store, 'whatsapp', $key, $default);
            $number = self::number((string) $setting('phone', ''));

            if (! $number) {
                return null;
            }

            return ['type' => 'whatsapp', 'props' => [
                'number' => $number,
                'text' => mb_substr(trim((string) $setting('message', 'Hi, I have a question about your store.')), 0, 300),
                // {product} is filled in by the page when a product is open.
                'productText' => $setting('product_message', true) ? 'Hi, I am interested in {product}.' : null,
                'position' => $setting('position') === 'left' ? 'left' : 'right',
            ]];
        });
    }

    /** Digits only, as wa.me wants them. A 10-digit Indian mobile number gets 91 in front. Anything else that is not a plausible number is dropped. */
    public static function number(string $raw): ?string
    {
        $digits = preg_replace('/\D+/', '', $raw) ?? '';
        $digits = ltrim($digits, '0');

        if (preg_match('/^[6-9]\d{9}$/', $digits)) {
            return '91'.$digits;
        }

        return preg_match('/^[1-9]\d{10,14}$/', $digits) ? $digits : null;
    }
}

<?php

namespace App\Storefront;

use App\Models\Store;
use Illuminate\Http\Request;

/**
 * The languages and currencies a store offers its shoppers, and which of them this shopper picked.
 *
 * Prices are always stored and charged in rupees. A second currency is only how prices are shown: the merchant
 * sets what one unit of it is worth in rupees, and checkout says plainly that the order is charged in rupees.
 * Language covers the store's fixed wording (buttons, cart, checkout); what the merchant wrote stays as they wrote it.
 */
class Locale
{
    public const LANGUAGE_COOKIE = 'sf_lang';

    public const CURRENCY_COOKIE = 'sf_cur';

    /** @var array<string, string> Language code => its own name. */
    public const LANGUAGES = [
        'en' => 'English', 'hi' => 'हिन्दी', 'bn' => 'বাংলা', 'ta' => 'தமிழ்', 'te' => 'తెలుగు',
        'mr' => 'मराठी', 'gu' => 'ગુજરાતી', 'kn' => 'ಕನ್ನಡ', 'ml' => 'മലയാളം',
    ];

    /** @var array<string, string> Currency code => symbol. INR is the base currency. */
    public const CURRENCIES = [
        'INR' => '₹', 'USD' => '$', 'EUR' => '€', 'GBP' => '£', 'AED' => 'AED', 'SGD' => 'S$', 'AUD' => 'A$', 'CAD' => 'C$',
    ];

    /**
     * What the merchant turned on.
     *
     * @return array{languages: array<int, string>, currencies: array<string, float>}  currencies: code => rupees per one unit
     */
    public function enabled(Store $store): array
    {
        $saved = (array) $store->setting('locale', []);

        $languages = array_values(array_intersect(array_keys(self::LANGUAGES), (array) ($saved['languages'] ?? [])));
        $currencies = [];

        foreach ((array) ($saved['currencies'] ?? []) as $row) {
            $code = $row['code'] ?? null;
            $rate = (float) ($row['inr_per_unit'] ?? 0);

            if (isset(self::CURRENCIES[$code]) && $code !== 'INR' && $rate > 0) {
                $currencies[$code] = $rate;
            }
        }

        return ['languages' => array_values(array_unique(['en', ...$languages])), 'currencies' => $currencies];
    }

    /**
     * What this shopper sees: their language and currency (their choice if the store offers it), the options to
     * switch to, and the translated wording. The pickers are left out when there is nothing to choose between.
     *
     * @return array<string, mixed>
     */
    public function forRequest(Store $store, Request $request): array
    {
        $on = $this->enabled($store);
        $language = $this->language($store, $request);
        $code = isset($on['currencies'][$request->cookie(self::CURRENCY_COOKIE)]) ? $request->cookie(self::CURRENCY_COOKIE) : 'INR';

        return [
            'language' => $language,
            'currency' => ['code' => $code, 'symbol' => self::CURRENCIES[$code], 'perRupee' => $code === 'INR' ? 1 : 1 / $on['currencies'][$code]],
            'languages' => count($on['languages']) > 1 ? array_map(fn ($c) => ['code' => $c, 'name' => self::LANGUAGES[$c]], $on['languages']) : [],
            'currencies' => $on['currencies'] ? array_map(fn ($c) => ['code' => $c, 'symbol' => self::CURRENCIES[$c]], ['INR', ...array_keys($on['currencies'])]) : [],
            'strings' => $language === 'en' ? (object) [] : (object) $this->strings($language),
        ];
    }

    /** The language this shopper reads the store in: their choice if the store offers it, else English. */
    public function language(Store $store, ?Request $request = null): string
    {
        $chosen = ($request ?? request())->cookie(self::LANGUAGE_COOKIE);

        return in_array($chosen, $this->enabled($store)['languages'], true) ? $chosen : 'en';
    }

    /**
     * Wording the server writes for the shopper (an app's offer on the cart, say), in their language. `{name}` marks a value to fill in.
     * Anything without a translation stays in English.
     *
     * @param  array<string, string|int>  $values
     */
    public function t(Store $store, string $text, array $values = []): string
    {
        $language = $this->language($store);
        $text = ($language === 'en' ? [] : ($this->loaded[$language] ??= $this->strings($language)))[$text] ?? $text;

        return $values === [] ? $text : preg_replace_callback('/\{(\w+)\}/', fn ($m) => (string) ($values[$m[1]] ?? $m[0]), $text);
    }

    /** @var array<string, array<string, string>> */
    private array $loaded = [];

    /** @return array<string, string> English wording => the same in the language. */
    public function strings(string $language): array
    {
        $file = resource_path("lang/storefront/$language.json");

        return isset(self::LANGUAGES[$language]) && is_file($file) ? (array) json_decode((string) file_get_contents($file), true) : [];
    }
}

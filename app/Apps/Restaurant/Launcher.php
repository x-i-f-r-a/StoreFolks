<?php

namespace App\Apps\Restaurant;

use App\Models\Store;
use App\Models\StoreTheme;
use App\Storefront\ThemeService;
use App\Support\Media;
use Illuminate\Http\UploadedFile;

/**
 * Puts a restaurant online in one step: the Tablefresh template (a menu-first home page, no banner), the owner's name, phone, logo and
 * colour. Everything after that (menu items, prices, delivery fee) is ordinary products and shipping rates.
 */
class Launcher
{
    public function __construct(private ThemeService $themes) {}

    /** @param array{name: string, phone: ?string, color: string} $data */
    public function launch(Store $store, array $data, ?UploadedFile $logo): void
    {
        $store->fill(['name' => $data['name'], 'phone' => $data['phone'] ?? null])->save();

        // The template goes live straight away and the home page is replaced; products, orders and customers are never touched.
        $this->themes->apply($store, 'tablefresh', resetHome: true, live: true);

        $row = StoreTheme::query()->firstOrFail();
        $regions = $row->regions;
        $regions['header']['props']['logoText'] = $data['name'];
        $regions['footer']['props']['copyright'] = '© '.date('Y').' '.$data['name'];
        $regions['announcement_bar']['props']['messages'] = [['text' => $data['phone'] ? 'Order online or call '.$data['phone'] : 'Order online for delivery or pick-up']];

        if ($logo) {
            $regions['header']['props']['logo'] = ['path' => Media::store($logo, "stores/{$store->id}/branding")];
        }

        $row->update([
            'tokens' => ['brand' => $data['color'], 'brandContrast' => self::contrastOn($data['color'])] + $row->tokens,
            'regions' => $regions,
        ]);

    }

    /** Black or white, whichever reads better on this colour. */
    public static function contrastOn(string $hex): string
    {
        [$r, $g, $b] = array_map(fn ($c) => hexdec($c) / 255, str_split(ltrim($hex, '#'), 2));
        $lin = fn ($c) => $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;

        return 0.2126 * $lin($r) + 0.7152 * $lin($g) + 0.0722 * $lin($b) > 0.179 ? '#111111' : '#ffffff';
    }
}

<?php

namespace App\Storefront\Demo;

/**
 * Draws simple, flat product pictures as SVG so sample stores look finished
 * without bundling third-party photos. Pure functions: same input, same image.
 */
class DemoArt
{
    /** @return string[] Every product shape this class can draw. */
    public static function kinds(): array
    {
        return ['tee', 'dress', 'bag', 'bottle', 'jar', 'tube', 'phone', 'headphones', 'watch', 'packet', 'bowl', 'vase', 'lamp', 'candle', 'ring', 'necklace', 'earrings'];
    }

    /**
     * A product picture, portrait. $shot 0 is the front view, 1 an alternate crop for hover.
     *
     * @param  array{0: string, 1: string, 2: string}  $palette  background light, background deep, product colour
     */
    public static function product(string $kind, array $palette, int $shot = 0): string
    {
        [$bg1, $bg2, $main] = $palette;
        [$dark, $light, $accent] = [self::shade($main, -0.28), self::shade($main, 0.35), self::shade($main, -0.5)];
        $cx = $shot === 0 ? 400 : 430;
        $rot = $shot === 0 ? 0 : -8;
        $scale = $shot === 0 ? 1 : 1.12;

        $shape = self::shape($kind, $dark, $light, $accent);
        $circle = $shot === 0
            ? '<circle cx="400" cy="500" r="290" fill="#fff" fill-opacity=".38"/>'
            : '<circle cx="230" cy="330" r="240" fill="#fff" fill-opacity=".3"/><circle cx="640" cy="760" r="170" fill="#fff" fill-opacity=".25"/>';

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 1000" role="img">'
            .self::defs($bg1, $bg2, $main, $dark, $light, $accent)
            .'<rect width="800" height="1000" fill="url(#bg)"/>'.$circle
            .'<ellipse cx="'.$cx.'" cy="806" rx="190" ry="20" fill="#000" fill-opacity=".14" filter="url(#soft)"/>'
            .'<g filter="url(#soft)" transform="translate('.$cx.' 520) rotate('.$rot.') scale('.$scale.') translate(-400 -520)">'.$shape.'</g>'
            .self::finish(800, 1000).'</svg>';
    }

    private static function defs(string $bg1, string $bg2, string $main, string $dark, string $light, string $accent): string
    {
        return '<defs>'
            .'<linearGradient id="bg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="'.$bg1.'"/><stop offset="1" stop-color="'.$bg2.'"/></linearGradient>'
            .'<linearGradient id="m" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="'.$light.'"/><stop offset=".55" stop-color="'.$main.'"/><stop offset="1" stop-color="'.$dark.'"/></linearGradient>'
            .'<filter id="soft" x="-30%" y="-30%" width="160%" height="170%"><feDropShadow dx="0" dy="22" stdDeviation="18" flood-color="#000" flood-opacity=".22"/></filter>'
            .'<filter id="grain" x="0" y="0" width="100%" height="100%"><feTurbulence type="fractalNoise" baseFrequency=".9" numOctaves="2" seed="7" stitchTiles="stitch"/><feColorMatrix values="0 0 0 0 0  0 0 0 0 0  0 0 0 0 0  0 0 0 .55 0"/></filter>'
            .'<radialGradient id="vig" cx=".5" cy=".42" r=".75"><stop offset=".55" stop-color="#000" stop-opacity="0"/><stop offset="1" stop-color="#000" stop-opacity=".16"/></radialGradient>'
            .'<linearGradient id="floor" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#fff" stop-opacity="0"/><stop offset="1" stop-color="#000" stop-opacity=".1"/></linearGradient>'
            .'</defs>';
    }

    /** Studio finish drawn over the whole picture: floor shade, vignette and film grain. */
    private static function finish(int $w, int $h): string
    {
        return '<rect y="'.($h * 0.72).'" width="'.$w.'" height="'.($h * 0.28).'" fill="url(#floor)"/>'
            .'<rect width="'.$w.'" height="'.$h.'" fill="url(#vig)"/>'
            .'<rect width="'.$w.'" height="'.$h.'" filter="url(#grain)" opacity=".12"/>';
    }

    private static function shape(string $kind, string $dark, string $light, string $accent): string
    {
        return match ($kind) {
            'tee' => '<path d="M300 300 L360 268 Q400 318 440 268 L500 300 L585 385 L530 440 L490 405 L490 715 L310 715 L310 405 L270 440 L215 385 Z" fill="url(#m)"/><path d="M360 268 Q400 318 440 268 L430 262 Q400 296 370 262 Z" fill="'.$accent.'" fill-opacity=".55"/>',
            'dress' => '<path d="M352 290 H448 L466 410 L575 745 Q400 790 225 745 L334 410 Z" fill="url(#m)"/><path d="M352 290 L340 215 M448 290 L460 215" stroke="'.$dark.'" stroke-width="10" stroke-linecap="round"/><path d="M334 410 L466 410" stroke="'.$accent.'" stroke-opacity=".4" stroke-width="10"/>',
            'bag' => '<path d="M330 430 Q330 300 400 300 Q470 300 470 430" fill="none" stroke="'.$dark.'" stroke-width="16" stroke-linecap="round"/><path d="M265 430 H535 L560 740 H240 Z" fill="url(#m)"/><rect x="265" y="430" width="270" height="28" fill="'.$accent.'" fill-opacity=".35"/>',
            'bottle' => '<rect x="362" y="238" width="76" height="64" rx="10" fill="'.$accent.'"/><rect x="376" y="296" width="48" height="60" fill="'.$light.'"/><rect x="316" y="346" width="168" height="404" rx="48" fill="url(#m)"/><rect x="340" y="470" width="120" height="150" rx="8" fill="#fff" fill-opacity=".85"/><rect x="356" y="500" width="88" height="10" rx="5" fill="'.$dark.'"/><rect x="356" y="526" width="60" height="8" rx="4" fill="'.$dark.'" fill-opacity=".5"/>',
            'jar' => '<rect x="312" y="322" width="176" height="66" rx="12" fill="'.$accent.'"/><rect x="298" y="380" width="204" height="330" rx="40" fill="url(#m)"/><rect x="326" y="470" width="148" height="130" rx="8" fill="#fff" fill-opacity=".85"/><rect x="346" y="502" width="108" height="10" rx="5" fill="'.$dark.'"/><rect x="346" y="528" width="70" height="8" rx="4" fill="'.$dark.'" fill-opacity=".5"/>',
            'tube' => '<path d="M338 290 H462 L452 700 H348 Z" fill="url(#m)"/><rect x="352" y="696" width="96" height="56" rx="10" fill="'.$accent.'"/><rect x="338" y="268" width="124" height="30" rx="8" fill="'.$dark.'"/><rect x="364" y="420" width="72" height="150" rx="6" fill="#fff" fill-opacity=".8"/>',
            'phone' => '<rect x="285" y="225" width="230" height="545" rx="46" fill="'.$accent.'"/><rect x="298" y="238" width="204" height="519" rx="36" fill="url(#m)"/><rect x="298" y="238" width="204" height="519" rx="36" fill="#fff" fill-opacity=".1"/><circle cx="470" cy="278" r="14" fill="'.$accent.'"/><circle cx="436" cy="278" r="10" fill="'.$accent.'" fill-opacity=".7"/><rect x="370" y="728" width="60" height="6" rx="3" fill="#fff" fill-opacity=".7"/>',
            'headphones' => '<path d="M290 540 Q290 290 400 290 Q510 290 510 540" fill="none" stroke="'.$dark.'" stroke-width="30" stroke-linecap="round"/><rect x="250" y="500" width="90" height="190" rx="40" fill="url(#m)"/><rect x="460" y="500" width="90" height="190" rx="40" fill="url(#m)"/><rect x="266" y="530" width="30" height="130" rx="15" fill="'.$accent.'" fill-opacity=".5"/><rect x="504" y="530" width="30" height="130" rx="15" fill="'.$accent.'" fill-opacity=".5"/>',
            'watch' => '<rect x="352" y="225" width="96" height="580" rx="26" fill="'.$dark.'"/><circle cx="400" cy="515" r="125" fill="'.$accent.'"/><circle cx="400" cy="515" r="108" fill="url(#m)"/><circle cx="400" cy="515" r="108" fill="#fff" fill-opacity=".14"/><path d="M400 515 V440 M400 515 L452 540" stroke="#fff" stroke-width="9" stroke-linecap="round"/><rect x="522" y="500" width="14" height="32" rx="5" fill="'.$accent.'"/>',
            'packet' => '<path d="M295 285 H505 L525 745 H275 Z" fill="url(#m)"/><path d="M295 285 H505 L507 318 H293 Z" fill="'.$accent.'" fill-opacity=".45"/><circle cx="400" cy="520" r="82" fill="#fff" fill-opacity=".88"/><path d="M360 520 Q400 460 440 520 Q400 580 360 520 Z" fill="'.$dark.'"/>',
            'bowl' => '<path d="M245 480 H555 Q555 740 400 740 Q245 740 245 480 Z" fill="url(#m)"/><ellipse cx="400" cy="480" rx="155" ry="34" fill="'.$accent.'" fill-opacity=".6"/><ellipse cx="400" cy="480" rx="130" ry="22" fill="'.$light.'"/><circle cx="360" cy="470" r="22" fill="'.$dark.'"/><circle cx="410" cy="462" r="26" fill="'.$accent.'"/><circle cx="450" cy="475" r="20" fill="'.$dark.'"/>',
            'vase' => '<path d="M358 270 H442 L432 385 Q565 480 525 645 Q502 748 400 748 Q298 748 275 645 Q235 480 368 385 Z" fill="url(#m)"/><ellipse cx="400" cy="270" rx="42" ry="10" fill="'.$accent.'" fill-opacity=".6"/><path d="M330 560 Q400 600 470 560" stroke="#fff" stroke-opacity=".5" stroke-width="12" fill="none" stroke-linecap="round"/>',
            'lamp' => '<path d="M335 270 H465 L520 470 H280 Z" fill="url(#m)"/><rect x="391" y="470" width="18" height="240" fill="'.$dark.'"/><ellipse cx="400" cy="728" rx="92" ry="20" fill="'.$accent.'"/><path d="M335 270 H465" stroke="#fff" stroke-opacity=".4" stroke-width="8"/>',
            'candle' => '<path d="M400 290 Q440 345 400 385 Q360 345 400 290 Z" fill="#f5b942"/><rect x="396" y="378" width="8" height="40" fill="'.$accent.'"/><rect x="305" y="410" width="190" height="310" rx="30" fill="url(#m)"/><ellipse cx="400" cy="418" rx="95" ry="16" fill="#fff" fill-opacity=".5"/><rect x="335" y="520" width="130" height="110" rx="6" fill="#fff" fill-opacity=".85"/><rect x="355" y="552" width="90" height="9" rx="4" fill="'.$dark.'"/>',
            'ring' => '<circle cx="400" cy="580" r="128" fill="none" stroke="url(#m)" stroke-width="40"/><circle cx="400" cy="580" r="128" fill="none" stroke="#fff" stroke-opacity=".25" stroke-width="10"/><polygon points="400,330 452,382 400,452 348,382" fill="#fff"/><polygon points="400,330 452,382 400,382" fill="#dff3ff"/><polygon points="400,452 348,382 400,382" fill="#bfe3f7"/>',
            'necklace' => '<path d="M262 290 Q400 780 538 290" fill="none" stroke="url(#m)" stroke-width="12" stroke-linecap="round" stroke-dasharray="2 14"/><path d="M262 290 Q400 780 538 290" fill="none" stroke="'.$dark.'" stroke-width="4"/><circle cx="400" cy="625" r="44" fill="url(#m)"/><circle cx="400" cy="625" r="22" fill="#fff" fill-opacity=".8"/>',
            'earrings' => '<path d="M330 300 q0 -40 28 -40" fill="none" stroke="'.$dark.'" stroke-width="8" stroke-linecap="round"/><circle cx="330" cy="340" r="14" fill="'.$accent.'"/><path d="M330 360 Q372 450 330 540 Q288 450 330 360 Z" fill="url(#m)"/><path d="M470 300 q0 -40 28 -40" fill="none" stroke="'.$dark.'" stroke-width="8" stroke-linecap="round"/><circle cx="470" cy="340" r="14" fill="'.$accent.'"/><path d="M470 360 Q512 450 470 540 Q428 450 470 360 Z" fill="url(#m)"/>',
            default => '<rect x="290" y="330" width="220" height="360" rx="26" fill="url(#m)"/>',
        };
    }

    /** Lighten (positive) or darken (negative) a #rrggbb colour. */
    public static function shade(string $hex, float $amount): string
    {
        $n = hexdec(ltrim($hex, '#'));
        $out = array_map(function (int $c) use ($amount) {
            $c = $amount >= 0 ? $c + (255 - $c) * $amount : $c * (1 + $amount);

            return max(0, min(255, (int) round($c)));
        }, [($n >> 16) & 255, ($n >> 8) & 255, $n & 255]);

        return sprintf('#%02x%02x%02x', ...$out);
    }
}

<?php

namespace App\Http\Controllers;

use App\Support\Media;
use Symfony\Component\HttpFoundation\Response;

/** A font file of a published theme. The version is in the address, so browsers and the CDN may keep it for good. */
class ThemeAssetController extends Controller
{
    private const TYPES = ['woff2' => 'font/woff2', 'woff' => 'font/woff', 'ttf' => 'font/ttf', 'otf' => 'font/otf'];

    public function __invoke(string $publisher, string $name, string $version, string $path): Response
    {
        $file = "package-assets/$publisher/$name/$version/$path";

        abort_unless(! str_contains($path, '..') && Media::disk()->exists($file), 404);

        return response(Media::disk()->get($file), 200, [
            'Content-Type' => self::TYPES[strtolower(pathinfo($path, PATHINFO_EXTENSION))],
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}

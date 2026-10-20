<?php

namespace App\Http\Controllers;

use App\Packages\ThemeStyle;
use Illuminate\Http\Response;

/** A theme's stylesheet. The version is in the address, so it never changes and browsers may keep it for good. */
class ThemeCssController extends Controller
{
    public function __invoke(string $publisher, string $name, string $version): Response
    {
        $css = ThemeStyle::css($publisher, $name, $version);

        abort_if($css === null, 404);

        return response($css, 200, [
            'Content-Type' => 'text/css; charset=UTF-8',
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}

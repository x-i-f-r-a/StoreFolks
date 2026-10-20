<?php

namespace App\Packages;

use App\Models\Package;
use App\Models\PackageVersion;
use Illuminate\Support\Facades\Cache;

/**
 * The stylesheet a theme written in HTML brings for the whole store. It is cleaned and fenced to one scope
 * class (CssScoper), served from its own address with a version in it so browsers keep it forever, and the
 * storefront and editor put the scope class on the page root so it styles the store and nothing outside it.
 */
class ThemeStyle
{
    public static function scope(string $uid): string
    {
        return 'sft-'.substr(md5($uid), 0, 8);
    }

    public static function url(string $uid, string $version): string
    {
        return "/theme-css/$uid/$version.css";
    }

    /**
     * What a page needs to load the active theme's stylesheet, or null when the theme has none.
     *
     * @return array{href: string, scope: string}|null
     */
    public static function forSlug(?string $slug): ?array
    {
        $theme = $slug ? ThemeSource::find($slug) : null;

        return $theme && ! empty($theme['css']) ? ['href' => self::url($theme['uid'], $theme['version']), 'scope' => self::scope($theme['uid'])] : null;
    }

    /** The finished stylesheet for a published theme version, or null if there is none. */
    public static function css(string $publisher, string $name, string $version): ?string
    {
        $package = Package::query()->where(['kind' => 'theme', 'slug' => $name])
            ->whereHas('publisher', fn ($q) => $q->where('slug', $publisher)->where('status', 'active'))->first();
        $row = $package?->versions()->where('version', $version)->whereIn('status', ['published', 'withdrawn'])->first();

        if (! $row instanceof PackageVersion || empty($row->manifest['css'])) {
            return null;
        }

        return Cache::rememberForever("packages:theme-css:{$row->id}", function () use ($row, $publisher, $name, $version) {
            return CustomBlocks::resolveCss((new CssScoper)->scope($row->manifest['css'], '.'.self::scope("$publisher/$name")), "$publisher/$name/$version");
        });
    }
}

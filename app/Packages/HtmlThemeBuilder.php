<?php

namespace App\Packages;

use App\Support\Media;

/**
 * Builds a theme package from a project folder written in plain HTML and CSS:
 *
 *   theme.json            id, name, version, category, description, tokens, layout, page_layouts, home (block names in order)
 *   theme.css             optional: one stylesheet for the whole store
 *   assets/               pictures and fonts (no scripts)
 *   blocks/<name>/        block.json (name, description, category, fields, defaults, variants), block.html, block.css
 *
 * The folder becomes an ordinary theme manifest with its blocks inside, so it goes through the same
 * review and the same validation as anything else. The builder only translates; ThemeManifest::validate decides.
 */
class HtmlThemeBuilder
{
    public const ASSET_EXTENSIONS = ['png', 'jpg', 'jpeg', 'webp', 'avif', 'gif', 'svg', 'woff', 'woff2', 'ttf', 'otf', 'ico'];

    public const MAX_ASSET_BYTES = 5_000_000;

    public const MAX_TOTAL_BYTES = 40_000_000;

    /** @var array<int, string> */
    public array $warnings = [];

    /** @var array<int, string> Files the project holds under assets/, relative to it. */
    public array $assets = [];

    /**
     * @return array<string, mixed> A theme manifest, not yet validated.
     *
     * @throws InvalidPackage
     */
    public function build(string $dir): array
    {
        $this->warnings = [];
        $theme = $this->json("$dir/theme.json") ?? throw new InvalidPackage(['theme.json is missing or is not valid JSON.']);
        $id = (string) ($theme['id'] ?? '');

        if (! preg_match('#^([a-z0-9-]+)/([a-z0-9-]+)$#', $id, $m)) {
            throw new InvalidPackage(['theme.json: id must look like "publisher/theme-name".']);
        }

        [, $publisher, $slug] = $m;
        $version = (string) ($theme['version'] ?? '1.0.0');
        $assetsDir = "$publisher/$slug/$version";

        $this->assets = $this->listAssets("$dir/assets");

        $blocks = [];
        $byName = [];

        foreach (glob("$dir/blocks/*/block.json") ?: [] as $file) {
            $name = basename(dirname($file));

            if (! preg_match('/^[a-z0-9][a-z0-9-]{0,28}$/', $name)) {
                $this->warnings[] = "blocks/$name was skipped: use lower-case letters, numbers and dashes.";

                continue;
            }

            $block = $this->block(dirname($file), "$publisher/$slug-$name", $version, $assetsDir);
            $blocks[] = $block;
            $byName[$name] = $block;
        }

        $sections = [];

        foreach ((array) ($theme['home'] ?? []) as $i => $entry) {
            $entry = is_string($entry) ? ['block' => $entry] : (array) $entry;
            $block = $byName[$entry['block'] ?? ''] ?? null;

            if (! $block) {
                throw new InvalidPackage(["theme.json home.$i names a block that is not in blocks/: ".json_encode($entry['block'] ?? null)]);
            }

            $variant = $entry['variant'] ?? array_key_first($block['variants']);
            $sections[] = [
                'id' => substr(str_replace('-', '_', $entry['block']).($i + 1), 0, 40),
                'type' => $block['id'],
                'variant' => $variant,
                'props' => ($entry['props'] ?? []) + $block['defaults'],
                'style' => $entry['style'] ?? [],
                'visibility' => ['mobile' => true, 'desktop' => true],
            ];
        }

        $css = $this->stylesheet($dir, (array) ($theme['css'] ?? ['theme.css']));

        return [
            'id' => $id,
            'kind' => 'theme',
            'name' => $theme['name'] ?? $slug,
            'version' => $version,
            'category' => $theme['category'] ?? 'general',
            'description' => $theme['description'] ?? '',
            'tokens' => $theme['tokens'] ?? [],
            'layout' => $theme['layout'] ?? ['announcement' => 'static', 'announcementBg' => 'dark', 'header' => 'classic', 'footer' => 'columns'],
            'page_layouts' => $theme['page_layouts'] ?? [],
            'home_template' => ['schemaVersion' => 1, 'sections' => $sections],
            'blocks' => $blocks,
        ] + ($css !== '' ? ['css' => $css] : []);
    }

    /** Copy the project's pictures and fonts to the media disk, where the stylesheets and blocks point. */
    public function publishAssets(string $dir, string $manifestId, string $version): int
    {
        $count = 0;

        foreach ($this->listAssets("$dir/assets") as $relative) {
            Media::disk()->put("package-assets/$manifestId/$version/$relative", (string) file_get_contents("$dir/assets/$relative"));
            $count++;
        }

        return $count;
    }

    /** @return array<string, mixed> */
    private function block(string $dir, string $id, string $version, string $assetsDir): array
    {
        $meta = $this->json("$dir/block.json") ?? [];
        $variants = [];
        $feeds = (array) ($meta['data'] ?? []);
        $compiler = new HtmlBlockCompiler;

        foreach ((array) ($meta['variants'] ?? ['default' => ['label' => $meta['name'] ?? 'Default']]) as $key => $variant) {
            $html = (string) @file_get_contents("$dir/".($variant['html'] ?? 'block.html'));
            $css = $this->stylesheet($dir, [$variant['css'] ?? 'block.css'], silent: true);
            $result = $compiler->compile($html, $css);

            foreach ($compiler->warnings as $warning) {
                $this->warnings[] = basename($dir).": $warning";
            }

            array_push($feeds, ...$compiler->feeds);
            $variants[$key] = ['label' => $variant['label'] ?? ucfirst((string) $key), 'tree' => $result['tree']]
                + ($result['css'] !== '' ? ['css' => $result['css']] : [])
                + ['flush' => (bool) ($meta['flush'] ?? true)];
        }

        return [
            'id' => $id,
            'kind' => 'block',
            'name' => $meta['name'] ?? basename($dir),
            'version' => $version,
            'category' => $meta['category'] ?? 'content',
            'description' => $meta['description'] ?? '',
            'fields' => $meta['fields'] ?? [],
            'defaults' => $meta['defaults'] ?? [],
            'data' => array_values(array_unique($feeds)),
            'variants' => $variants,
            'assets' => $assetsDir,
        ];
    }

    /**
     * Stylesheet files joined, with their relative file addresses made relative to the assets folder
     * (so "../fonts/a.woff" in assets/css/site.css becomes "fonts/a.woff").
     *
     * @param  array<int, string>  $files
     */
    private function stylesheet(string $dir, array $files, bool $silent = false): string
    {
        $out = '';

        foreach ($files as $file) {
            $path = "$dir/$file";

            if (! is_file($path) || ! str_ends_with($file, '.css')) {
                if (! $silent) {
                    $this->warnings[] = "Stylesheet $file was not found.";
                }

                continue;
            }

            $from = str_starts_with($file, 'assets/') ? dirname(substr($file, 7)) : '.';
            $out .= "\n".preg_replace_callback('/url\(\s*([\'"]?)([^)\'"]+)\1\s*\)/i', function (array $m) use ($from): string {
                $target = trim($m[2]);

                if (preg_match('~^(?:[a-z][a-z0-9+.-]*:|//|#)~i', $target)) {
                    return $m[0];
                }

                return 'url('.$m[1].$this->normalise($from === '.' ? $target : "$from/$target").$m[1].')';
            }, (string) file_get_contents($path));
        }

        return trim($out);
    }

    private function normalise(string $path): string
    {
        $parts = [];

        foreach (explode('/', $path) as $part) {
            if ($part === '..') {
                array_pop($parts);
            } elseif ($part !== '.' && $part !== '') {
                $parts[] = $part;
            }
        }

        return implode('/', $parts);
    }

    /** @return array<int, string> */
    private function listAssets(string $root): array
    {
        if (! is_dir($root)) {
            return [];
        }

        $out = [];
        $total = 0;
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));

        foreach ($files as $file) {
            $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
            $extension = strtolower($file->getExtension());

            if (! $file->isFile() || is_link($file->getPathname())) {
                continue;
            }

            // Stylesheets are read from the theme's css list; scripts are never used.
            if ($extension === 'css' || $extension === 'map') {
                continue;
            }

            if (in_array($extension, ['js', 'mjs', 'php', 'html', 'htm'], true)) {
                $this->warnings[] = "assets/$relative was ignored: themes cannot run scripts or pages.";

                continue;
            }

            if (! in_array($extension, self::ASSET_EXTENSIONS, true) || ! preg_match('~^[A-Za-z0-9][A-Za-z0-9._/-]{0,120}$~', $relative) || str_contains($relative, '..')) {
                $this->warnings[] = "assets/$relative was left out: only pictures and fonts with plain names are kept.";

                continue;
            }

            if ($file->getSize() > self::MAX_ASSET_BYTES || ($total += $file->getSize()) > self::MAX_TOTAL_BYTES) {
                $this->warnings[] = "assets/$relative was left out: too large.";

                continue;
            }

            if ($extension === 'svg' && preg_match('#<\s*script|\son[a-z]+\s*=|javascript:|<\s*foreignObject#i', (string) file_get_contents($file->getPathname()))) {
                $this->warnings[] = "assets/$relative was left out: SVG files may not contain scripts.";

                continue;
            }

            $out[] = $relative;
        }

        sort($out);

        return $out;
    }

    /** @return array<string, mixed>|null */
    private function json(string $file): ?array
    {
        $data = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;

        return is_array($data) ? $data : null;
    }
}

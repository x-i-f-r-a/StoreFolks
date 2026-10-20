<?php

namespace App\Packages;

/**
 * Makes a developer's stylesheet safe to put on a merchant's store. Every rule is fenced inside one
 * scope class, so it can style its own block or theme and nothing else (not the editor, not the
 * checkout, not another block). What cannot be made safe is dropped, and the drops are reported.
 *
 *   dropped   @import and other at-rules we do not support, position: fixed, anything that loads from an
 *             outside address, old IE script hooks (expression, behavior, -moz-binding)
 *   rewritten html / body / :root become the scope itself; keyframe names are prefixed so two
 *             blocks cannot collide; files are written as @asset/<path> and resolved when served
 *   limited   z-index above 100 is lowered to 100, so a block cannot cover the rest of the page
 *
 * Pure string work, no PHP or browser features trusted: the output is only ever served as CSS.
 */
class CssScoper
{
    public const MAX_BYTES = 400_000;

    /** @var array<int, string> */
    public array $dropped = [];

    private string $scope = '';

    private string $prefix = '';

    /** @var array<string, string> Keyframe name => scoped name. */
    private array $frames = [];

    /** @return string The scoped stylesheet. */
    public function scope(string $css, string $scope): string
    {
        $this->dropped = [];
        $this->scope = $scope;
        $this->prefix = trim($scope, '.').'-';
        $this->frames = [];

        $css = preg_replace('#/\*.*?\*/#s', '', substr($css, 0, self::MAX_BYTES)) ?? '';
        // Remember keyframe names first so animation declarations anywhere can be renamed to match.
        preg_match_all('/@(?:-webkit-)?keyframes\s+([A-Za-z0-9_-]+)/', $css, $found);
        foreach ($found[1] as $name) {
            $this->frames[$name] = $this->prefix.$name;
        }

        return trim($this->block($css, 0));
    }

    /** Rules and at-rules at one level. */
    private function block(string $css, int $depth): string
    {
        $out = '';
        $i = 0;
        $n = strlen($css);

        while ($i < $n) {
            $head = $this->until($css, $i, ['{', ';']);
            $i = $head['end'];
            $text = trim($head['text']);

            if ($text === '') {
                $i++;

                continue;
            }

            // A statement with no body (@import, @charset, @namespace).
            if (($css[$i] ?? '') !== '{') {
                $this->dropped[] = $text;
                $i++;

                continue;
            }

            $body = $this->braced($css, $i);
            $i = $body['end'] + 1;

            $out .= str_starts_with($text, '@') ? $this->atRule($text, $body['text'], $depth) : $this->rule($text, $body['text']);
        }

        return $out;
    }

    private function atRule(string $head, string $body, int $depth): string
    {
        $name = strtolower(preg_replace('/^@(?:-[a-z]+-)?([a-z-]+).*$/s', '$1', $head) ?? '');

        if (in_array($name, ['media', 'supports'], true) && $depth < 3) {
            $inner = $this->block($body, $depth + 1);

            return $inner === '' ? '' : $head.'{'.$inner.'}';
        }

        if ($name === 'keyframes') {
            $frame = trim(preg_replace('/^@[a-z-]+\s*/i', '', $head) ?? '');

            return isset($this->frames[$frame]) ? '@keyframes '.$this->frames[$frame].'{'.$this->keyframes($body).'}' : '';
        }

        if ($name === 'font-face') {
            $declarations = $this->declarations($body);

            return str_contains($declarations, 'src:') ? '@font-face{'.$declarations.'}' : '';
        }

        $this->dropped[] = strtok($head, "\n") ?: $head;

        return '';
    }

    private function keyframes(string $body): string
    {
        $out = '';
        $i = 0;
        $n = strlen($body);

        while ($i < $n) {
            $head = $this->until($body, $i, ['{']);
            $i = $head['end'];

            if (($body[$i] ?? '') !== '{') {
                break;
            }

            $inner = $this->braced($body, $i);
            $i = $inner['end'] + 1;
            $step = trim($head['text']);

            if (preg_match('/^(?:from|to|\d+(?:\.\d+)?%)(?:\s*,\s*(?:from|to|\d+(?:\.\d+)?%))*$/i', $step)) {
                $out .= $step.'{'.$this->declarations($inner['text']).'}';
            }
        }

        return $out;
    }

    private function rule(string $selectors, string $body): string
    {
        $declarations = $this->declarations($body);

        if ($declarations === '') {
            return '';
        }

        $scoped = [];

        foreach ($this->split($selectors) as $selector) {
            $selector = trim($selector);

            if ($selector === '' || preg_match('/[{}<@\\\\]/', $selector)) {
                continue;
            }

            $self = preg_replace('/^(?:html|body|:root)(?=$|[\s>+~.:#\[])/i', "\0", $selector, 1, $replaced);
            $scoped[] = $replaced ? str_replace("\0", $this->scope, (string) $self) : $this->scope.' '.$selector;
        }

        return $scoped === [] ? '' : implode(',', $scoped).'{'.$declarations.'}';
    }

    /** Safe "property:value;" pairs. */
    private function declarations(string $body): string
    {
        $out = '';

        foreach ($this->split($body, ';') as $pair) {
            $pair = trim($pair);

            if ($pair === '' || ! str_contains($pair, ':')) {
                continue;
            }

            [$property, $value] = array_map('trim', explode(':', $pair, 2));
            $property = strtolower($property);

            if (! preg_match('/^(?:--[A-Za-z0-9_-]+|-?[a-z][a-z0-9-]*)$/', $property) || $value === '') {
                continue;
            }

            $clean = $this->value($property, $value);

            if ($clean === null) {
                $this->dropped[] = "$property: ".mb_substr($value, 0, 60);

                continue;
            }

            $out .= $property.':'.$clean.';';
        }

        return $out;
    }

    private function value(string $property, string $value): ?string
    {
        $important = '';

        if (preg_match('/\s*!\s*important\s*$/i', $value)) {
            $important = '!important';
            $value = trim(preg_replace('/\s*!\s*important\s*$/i', '', $value) ?? '');
        }

        if (in_array($property, ['behavior', '-moz-binding'], true) || preg_match('/expression\s*\(|javascript\s*:|vbscript\s*:|progid\s*:|@import|image-set\s*\(|(?<![a-z-])src\s*\(|cross-fade\s*\(|element\s*\(/i', $value)) {
            return null;
        }

        if ($property === 'position' && strtolower($value) === 'fixed') {
            return null;
        }

        if ($property === 'z-index' && preg_match('/^-?\d+$/', $value)) {
            $value = (string) max(-10, min(100, (int) $value));
        }

        // Every url() must be one of our own files or a small inline image.
        $ok = true;
        $value = preg_replace_callback('/url\(\s*([\'"]?)(.*?)\1\s*\)/i', function (array $m) use (&$ok): string {
            $target = trim($m[2]);

            // An escape could spell an address the checks below would not recognise.
            if (str_contains($target, '\\')) {
                $ok = false;

                return '';
            }

            if (preg_match('#^data:image/(?:png|jpe?g|gif|webp|svg\+xml|avif)[;,]#i', $target)) {
                return 'url("'.str_replace('"', '%22', $target).'")';
            }

            if (preg_match('#^(?:[a-z][a-z0-9+.-]*:|//)#i', $target) || str_contains($target, '..') || $target === '' || $target[0] === '#') {
                $ok = false;

                return '';
            }

            $path = ltrim(preg_replace('#^(?:\./)+#', '', ltrim($target, '/')) ?? '', '/');
            $path = preg_replace('#^@asset/#', '', $path) ?? '';
            $path = preg_replace('#^assets/#', '', $path) ?? '';

            if (! preg_match('#^[A-Za-z0-9][A-Za-z0-9._/-]{0,120}(?:\?[A-Za-z0-9=&._-]*)?(?:\#[A-Za-z0-9_-]*)?$#', $path)) {
                $ok = false;

                return '';
            }

            return 'url(@asset/'.$path.')';
        }, $value);

        if (! $ok || $value === null) {
            return null;
        }

        if (in_array($property, ['animation', 'animation-name'], true) && $this->frames !== []) {
            $value = preg_replace_callback('/(?<![A-Za-z0-9_-])([A-Za-z_][A-Za-z0-9_-]*)(?![A-Za-z0-9_(-])/', fn (array $m) => $this->frames[$m[1]] ?? $m[1], $value) ?? $value;
        }

        return $value.$important;
    }

    /**
     * Text up to the first of $stops that is not inside quotes, brackets or parentheses.
     *
     * @param  array<int, string>  $stops
     * @return array{text: string, end: int}
     */
    private function until(string $css, int $from, array $stops): array
    {
        $n = strlen($css);
        $depth = 0;
        $quote = null;

        for ($i = $from; $i < $n; $i++) {
            $c = $css[$i];

            if ($quote !== null) {
                if ($c === '\\') {
                    $i++;
                } elseif ($c === $quote) {
                    $quote = null;
                }

                continue;
            }

            if ($c === '"' || $c === "'") {
                $quote = $c;
            } elseif ($c === '(' || $c === '[') {
                $depth++;
            } elseif ($c === ')' || $c === ']') {
                $depth = max(0, $depth - 1);
            } elseif ($depth === 0 && in_array($c, $stops, true)) {
                return ['text' => substr($css, $from, $i - $from), 'end' => $i];
            }
        }

        return ['text' => substr($css, $from), 'end' => $n];
    }

    /** The text between the brace at $open and its match. @return array{text: string, end: int} */
    private function braced(string $css, int $open): array
    {
        $n = strlen($css);
        $depth = 0;
        $quote = null;

        for ($i = $open; $i < $n; $i++) {
            $c = $css[$i];

            if ($quote !== null) {
                if ($c === '\\') {
                    $i++;
                } elseif ($c === $quote) {
                    $quote = null;
                }

                continue;
            }

            if ($c === '"' || $c === "'") {
                $quote = $c;
            } elseif ($c === '{') {
                $depth++;
            } elseif ($c === '}' && --$depth === 0) {
                return ['text' => substr($css, $open + 1, $i - $open - 1), 'end' => $i];
            }
        }

        return ['text' => substr($css, $open + 1), 'end' => $n];
    }

    /** @return array<int, string> */
    private function split(string $text, string $on = ','): array
    {
        $parts = [];
        $from = 0;
        $n = strlen($text);

        while ($from <= $n) {
            $found = $this->until($text, $from, [$on]);
            $parts[] = $found['text'];
            $from = $found['end'] + 1;
        }

        return $parts;
    }
}

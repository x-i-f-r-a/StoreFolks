<?php

namespace App\Packages;

use Dom\Element;
use Dom\HTMLDocument;
use Dom\Node;

/**
 * Turns a designer's HTML into the safe element tree a block stores (see BlockManifest "el" and "txt").
 * It is a translator, not the gatekeeper: it quietly drops what cannot be allowed (scripts, forms, outside
 * addresses, inline handlers) and reports it, and BlockManifest::validate then checks the result strictly.
 *
 * Markup the author can add to wire a layout to the form and the store:
 *   {{field}} {{item.field}}   text from the form (in text or in title / alt / aria-label)
 *   data-sf-src="field"        the image comes from this image field; the img's own src is the picture shown until one is chosen
 *   data-sf-href="field"       the link comes from this link field
 *   data-sf-if="field"         only shown when the field has something in it
 *   data-sf-each="list"        this element is repeated for every item of the list (or of a store feed: products, categories)
 */
class HtmlBlockCompiler
{
    /** Never kept, with everything inside them. */
    private const DROP = ['script', 'style', 'link', 'meta', 'iframe', 'frame', 'frameset', 'object', 'embed', 'applet', 'base', 'form', 'input', 'select', 'textarea', 'option', 'noscript', 'template', 'video', 'audio', 'source', 'track', 'canvas', 'map', 'area', 'head', 'title', 'dialog', 'slot', 'math'];

    private const INLINE = ['a', 'span', 'b', 'i', 'strong', 'em', 'small', 'button', 'img', 'svg', 'time', 'u', 's', 'mark', 'sub', 'sup', 'q', 'cite'];

    /** @var array<int, string> */
    public array $warnings = [];

    /** @var array<int, string> Files the layout refers to, relative to the theme's assets folder. */
    public array $assets = [];

    /** @var array<int, string> Store feeds the layout repeats over. */
    public array $feeds = [];

    private string $css = '';

    private int $inlineStyles = 0;

    /**
     * @return array{tree: array<string, mixed>, css: string}
     */
    public function compile(string $html, string $css = ''): array
    {
        $this->warnings = $this->assets = $this->feeds = [];
        $this->css = $css;
        $this->inlineStyles = 0;

        $doc = HTMLDocument::createFromString('<body>'.$html.'</body>', LIBXML_NOERROR);
        $nodes = $this->children($doc->body);

        $tree = count($nodes) === 1 && ($nodes[0]['t'] ?? '') === 'el'
            ? $nodes[0]
            : ['t' => 'el', 'tag' => 'div', 'children' => $nodes];

        $this->feeds = array_values(array_unique($this->feeds));

        return ['tree' => $tree, 'css' => $this->css];
    }

    /** @return array<int, array<string, mixed>> */
    private function children(Node $parent): array
    {
        $out = [];
        $kids = iterator_to_array($parent->childNodes, false);

        foreach ($kids as $i => $node) {
            if ($node instanceof Element) {
                array_push($out, ...$this->element($node));

                continue;
            }

            if ($node->nodeType !== XML_TEXT_NODE) {
                continue;
            }

            $text = preg_replace('/\s+/u', ' ', (string) $node->nodeValue) ?? '';

            if (trim($text) === '') {
                $prev = $kids[$i - 1] ?? null;
                $next = $kids[$i + 1] ?? null;

                if (($prev && $next) && (($prev instanceof Element && in_array($prev->localName, self::INLINE, true)) || ($next instanceof Element && in_array($next->localName, self::INLINE, true)) || $prev->nodeType === XML_TEXT_NODE || $next->nodeType === XML_TEXT_NODE)) {
                    $out[] = ['t' => 'txt', 'text' => ' '];
                }

                continue;
            }

            $out[] = ['t' => 'txt', 'text' => mb_substr($text, 0, 2000)];
        }

        return $out;
    }

    /** @return array<int, array<string, mixed>> A list, because an unknown tag is replaced by what is inside it. */
    private function element(Element $el): array
    {
        $tag = strtolower($el->localName);

        if (in_array($tag, self::DROP, true)) {
            $this->warnings[] = "Removed <$tag>.";

            return [];
        }

        if (! in_array($tag, BlockManifest::TAGS, true)) {
            $this->warnings[] = "Replaced <$tag> by its contents.";

            return $this->children($el);
        }

        $attrs = [];
        $node = ['t' => 'el', 'tag' => $tag];
        $classes = $this->classes($el->getAttribute('class'));

        foreach ($el->attributes as $attribute) {
            $name = $attribute->name;
            $value = trim($attribute->value);
            $lower = strtolower($name);

            if (in_array($tag, ['svg', 'g', 'path', 'circle', 'rect', 'line', 'polyline', 'polygon', 'ellipse'], true)) {
                if (in_array($name, ['viewBox', 'd', 'fill', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin', 'cx', 'cy', 'r', 'rx', 'ry', 'x', 'y', 'x1', 'y1', 'x2', 'y2', 'width', 'height', 'points', 'transform', 'opacity', 'fill-rule', 'clip-rule', 'focusable', 'preserveAspectRatio'], true)) {
                    $attrs[$name] = $value;
                }

                continue;
            }

            switch (true) {
                case $lower === 'style':
                    if ($value !== '') {
                        $class = 'sfi'.(++$this->inlineStyles);
                        $classes[] = $class;
                        $this->css .= "\n.$class{".$value.'}';
                    }
                    break;
                case in_array($lower, ['id', 'role', 'tabindex', 'width', 'height', 'colspan', 'rowspan', 'loading', 'datetime', 'title', 'alt', 'lang', 'dir', 'open'], true) || str_starts_with($lower, 'aria-'):
                    $attrs[$lower] = $value;
                    break;
                case $lower === 'href' && $tag === 'a':
                    if (($href = $this->href($value)) !== null) {
                        $attrs['href'] = $href;
                    }
                    break;
                case $lower === 'src' && $tag === 'img':
                    if (($src = $this->asset($value)) !== null) {
                        $attrs['src'] = $src;
                    }
                    break;
            }
        }

        if ($classes !== []) {
            $node['class'] = implode(' ', array_unique($classes));
        }

        if ($tag === 'img' && ! isset($attrs['alt'])) {
            $attrs['alt'] = '';
        }

        // Wiring to the form and the store.
        $each = $el->getAttribute('data-sf-each');
        $show = $el->getAttribute('data-sf-if');

        if (($field = $el->getAttribute('data-sf-src')) !== null && $field !== '' && $tag === 'img') {
            if (isset($attrs['src'])) {
                $attrs['data-sf-fallback'] = $attrs['src'];
            }

            $attrs['src'] = '{{'.$field.'}}';
        }

        if (($field = $el->getAttribute('data-sf-href')) !== null && $field !== '' && $tag === 'a') {
            $attrs['href'] = '{{'.$field.'}}';
        }

        if ($attrs !== []) {
            $node['attrs'] = $attrs;
        }

        if ($show !== null && $show !== '') {
            $node['show'] = $show;
        }

        if (! in_array($tag, ['img', 'br', 'hr', 'col', 'path', 'circle', 'rect', 'line', 'polyline', 'polygon', 'ellipse'], true)) {
            $kids = $this->children($el);

            if ($kids !== []) {
                $node['children'] = $kids;
            }
        }

        if ($each !== null && $each !== '') {
            if (isset(BlockManifest::FEEDS[$each])) {
                $this->feeds[] = $each;
            }

            return [['t' => 'repeat', 'of' => $each, 'children' => [$node]]];
        }

        // An image with nothing to show is left out rather than drawn broken.
        if ($tag === 'img' && ! isset($attrs['src'])) {
            return [];
        }

        return [$node];
    }

    /** @return array<int, string> */
    private function classes(?string $value): array
    {
        $out = [];

        foreach (preg_split('/\s+/', trim((string) $value)) ?: [] as $class) {
            if ($class !== '' && preg_match('#^[A-Za-z0-9_:/.-]{1,60}$#', $class)) {
                $out[] = $class;
            }
        }

        return $out;
    }

    /** Our own pages and anchors stay; everything pointing elsewhere becomes "#", to be wired to a link field by the author. */
    private function href(string $value): ?string
    {
        if ($value === '' || preg_match('/^\s*(?:javascript|vbscript|data):/i', $value)) {
            return null;
        }

        if (preg_match('~^(?:#[A-Za-z0-9_-]{0,40}|tel:\+?[0-9 -]{3,20}|mailto:[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+)$~', $value)) {
            return $value;
        }

        return '#';
    }

    /** A picture that ships with the theme becomes @asset/<path>; one hosted elsewhere is dropped. */
    private function asset(string $value): ?string
    {
        if ($value === '' || preg_match('~^(?:[a-z][a-z0-9+.-]*:|//)~i', $value) || str_contains($value, '..')) {
            $this->warnings[] = 'Removed an image from an outside address.';

            return null;
        }

        $path = preg_replace('~^(?:\./)+~', '', ltrim($value, '/')) ?? '';
        $path = preg_replace('~^(?:@asset/|assets/)~', '', $path) ?? '';
        $path = explode('?', explode('#', $path)[0])[0];

        if (! preg_match('~^[A-Za-z0-9][A-Za-z0-9._/-]{0,120}$~', $path)) {
            $this->warnings[] = "Removed an image with an unusual name: $value";

            return null;
        }

        $this->assets[] = $path;

        return '@asset/'.$path;
    }
}

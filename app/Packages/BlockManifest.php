<?php

namespace App\Packages;

/**
 * The contract for a declarative block: a form (what the merchant edits) and one or more layouts
 * built from a closed set of safe pieces. No code, no URLs, no styles of its own: it can only
 * arrange what the vocabulary offers, in the store's own design tokens.
 *
 *   id          "publisher/name"
 *   name, description, version, category
 *   fields      the form: text, textarea, number, toggle, select, image, link, list
 *   defaults    starting values for the form
 *   variants    layout name => {label, tree}; a tree node is {t: piece, ...options, children?}
 *
 * Text may contain {{field}} (and {{item.field}} inside a repeat). Images and links are bound to
 * fields with "bind", so a block can never point at an address of its own.
 */
class BlockManifest
{
    public const MAX_BYTES = 120_000;

    public const MAX_NODES = 150;

    public const MAX_DEPTH = 8;

    public const CATEGORIES = ['hero', 'products', 'content', 'trust', 'social-proof', 'support'];

    public const FIELD_TYPES = ['text', 'textarea', 'number', 'toggle', 'select', 'image', 'link', 'list', 'category', 'products'];

    /** Layouts written as HTML are bigger than the simple pieces, so they get their own ceilings. */
    public const MAX_NODES_HTML = 900;

    public const MAX_DEPTH_HTML = 24;

    public const MAX_CSS_BYTES = 200_000;

    /** Live store data a block may ask for. Each becomes a list the layout can repeat over. */
    public const FEEDS = [
        'products' => ['title' => 'text', 'price' => 'text', 'compare' => 'text', 'badge' => 'text', 'tag' => 'text', 'excerpt' => 'text', 'alt' => 'text', 'href' => 'link', 'image' => 'image', 'image2' => 'image'],
        'categories' => ['title' => 'text', 'count' => 'text', 'href' => 'link', 'image' => 'image'],
    ];

    public const TAGS = [
        'div', 'span', 'p', 'a', 'img', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'ul', 'ol', 'li', 'dl', 'dt', 'dd', 'section', 'article', 'header', 'footer', 'nav', 'main', 'aside',
        'figure', 'figcaption', 'blockquote', 'cite', 'q', 'strong', 'em', 'b', 'i', 'u', 's', 'small', 'mark', 'sub', 'sup', 'br', 'hr', 'address', 'time', 'button', 'details', 'summary',
        'table', 'thead', 'tbody', 'tfoot', 'tr', 'td', 'th', 'caption', 'colgroup', 'col', 'svg', 'g', 'path', 'circle', 'rect', 'line', 'polyline', 'polygon', 'ellipse',
    ];

    private const VOID = ['img', 'br', 'hr', 'col', 'path', 'circle', 'rect', 'line', 'polyline', 'polygon', 'ellipse'];

    private const SVG = ['svg', 'g', 'path', 'circle', 'rect', 'line', 'polyline', 'polygon', 'ellipse'];

    private const SVG_ATTRS = ['viewBox', 'd', 'fill', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin', 'cx', 'cy', 'r', 'rx', 'ry', 'x', 'y', 'x1', 'y1', 'x2', 'y2', 'width', 'height', 'points', 'transform', 'opacity', 'fill-rule', 'clip-rule', 'focusable', 'preserveAspectRatio'];

    private const ROLES = ['button', 'list', 'listitem', 'img', 'presentation', 'navigation', 'banner', 'contentinfo', 'region', 'group', 'heading', 'separator', 'tablist', 'tab', 'tabpanel', 'article', 'complementary', 'note', 'figure'];

    /** Set while one layout is being checked: the ceilings that apply to it. @var array{nodes: int, depth: int} */
    private static array $limits = ['nodes' => self::MAX_NODES, 'depth' => self::MAX_DEPTH];

    public const ICONS = ['truck', 'shield', 'heart', 'star', 'gift', 'clock', 'check', 'mail', 'phone', 'map-pin', 'sparkles', 'leaf'];

    private const GAPS = ['none', 'sm', 'md', 'lg'];

    private const ALIGNS = ['start', 'center', 'end'];

    private const TONES = ['surface', 'subtle', 'brand', 'dark'];

    /**
     * The vocabulary: each piece, the options it accepts and their allowed values
     * (a list of allowed strings, "text" for text with placeholders, "bool", "bind:<field type>", or "int:a-b").
     * Anything not listed here is refused.
     */
    public const PIECES = [
        'stack' => ['container' => true, 'opts' => ['gap' => self::GAPS, 'align' => self::ALIGNS]],
        'row' => ['container' => true, 'opts' => ['gap' => self::GAPS, 'align' => self::ALIGNS, 'justify' => ['start', 'center', 'between', 'end'], 'wrap' => 'bool']],
        'grid' => ['container' => true, 'opts' => ['cols' => 'int:1-4', 'gap' => self::GAPS]],
        'card' => ['container' => true, 'opts' => ['tone' => self::TONES, 'padded' => 'bool']],
        'repeat' => ['container' => true, 'opts' => ['of' => 'listfield']],
        'heading' => ['opts' => ['text' => 'text', 'level' => [2, 3], 'size' => ['sm', 'md', 'lg', 'xl'], 'align' => ['left', 'center']]],
        'text' => ['opts' => ['text' => 'text', 'size' => ['sm', 'md', 'lg'], 'muted' => 'bool', 'align' => ['left', 'center']]],
        'image' => ['opts' => ['src' => 'bind:image', 'ratio' => ['square', 'portrait', 'landscape', 'wide'], 'rounded' => 'bool', 'alt' => 'text']],
        'button' => ['opts' => ['label' => 'text', 'link' => 'bind:link', 'variant' => ['primary', 'secondary']]],
        'icon' => ['opts' => ['name' => 'iconname', 'size' => ['sm', 'md', 'lg']]],
        'badge' => ['opts' => ['text' => 'text', 'tone' => self::TONES]],
        'divider' => ['opts' => []],
        // HTML layouts: an element (limited tags, class, safe attributes) and text between elements.
        'el' => ['container' => true, 'opts' => []],
        'txt' => ['opts' => []],
    ];

    /**
     * @param  array<string, mixed>  $m
     * @return array<string, mixed>
     *
     * @throws InvalidPackage
     */
    public static function validate(array $m): array
    {
        $errors = [];
        // Stylesheets are cleaned by CssScoper when served (outside addresses are dropped there), so they are not scanned here.
        $json = json_encode(array_replace($m, ['variants' => array_map(fn ($v) => is_array($v) ? array_diff_key($v, ['css' => 1]) : $v, is_array($m['variants'] ?? null) ? $m['variants'] : [])]), JSON_UNESCAPED_SLASHES) ?: '';

        if (strlen($json) > self::MAX_BYTES) {
            $errors[] = 'The manifest is larger than '.(self::MAX_BYTES / 1000).' KB.';
        }

        if (preg_match('/<\s*script|javascript:|on\w+\s*=\s*["\']|<\s*iframe|data:text\/html|https?:\/\//i', $json)) {
            $errors[] = 'The manifest contains something that looks like code or a web address. Blocks may only contain data; images and links come from the fields.';
        }

        if (($m['kind'] ?? null) !== 'block') {
            $errors[] = 'kind must be "block".';
        }

        if (! is_string($m['id'] ?? null) || ! preg_match('#^[a-z0-9][a-z0-9-]{1,38}/[a-z0-9][a-z0-9-]{1,38}$#', $m['id'])) {
            $errors[] = 'id must look like "publisher/block-name" (lowercase letters, numbers, dashes).';
        }

        if (! is_string($m['version'] ?? null) || ! preg_match('/^\d+\.\d+\.\d+$/', $m['version'])) {
            $errors[] = 'version must be like 1.0.0.';
        }

        if (! is_string($m['name'] ?? null) || mb_strlen(trim($m['name'])) < 2 || mb_strlen($m['name']) > 40) {
            $errors[] = 'name must be 2 to 40 characters.';
        }

        if (isset($m['description']) && (! is_string($m['description']) || mb_strlen($m['description']) > 200)) {
            $errors[] = 'description must be text up to 200 characters.';
        }

        if (! in_array($m['category'] ?? null, self::CATEGORIES, true)) {
            $errors[] = 'category must be one of: '.implode(', ', self::CATEGORIES).'.';
        }

        $fields = is_array($m['fields'] ?? null) ? $m['fields'] : [];
        $listKeys = [];
        $fieldTypes = [];

        if ($fields === [] || count($fields) > 30) {
            $errors[] = 'fields must list between 1 and 30 form fields.';
        }

        foreach ($fields as $key => $field) {
            self::field((string) $key, $field, $errors, $fieldTypes, $listKeys, 0);
        }

        // Pictures and fonts the layout refers to as @asset/..., kept with the theme that brought the block.
        if (isset($m['assets']) && (! is_string($m['assets']) || ! preg_match('#^[a-z0-9-]+/[a-z0-9-]+/\d+\.\d+\.\d+$#', $m['assets']))) {
            $errors[] = 'assets must look like "publisher/theme/1.0.0".';
        }

        $data = $m['data'] ?? [];

        if (! is_array($data) || ! array_is_list($data) || array_diff($data, array_keys(self::FEEDS))) {
            $errors[] = 'data may only list: '.implode(', ', array_keys(self::FEEDS)).'.';
            $data = [];
        }

        foreach ($data as $feed) {
            $listKeys[$feed] = self::FEEDS[$feed];
        }

        $defaults = is_array($m['defaults'] ?? null) ? $m['defaults'] : [];

        foreach ($defaults as $key => $value) {
            if (! isset($fieldTypes[$key])) {
                $errors[] = "defaults.$key is not one of the fields.";
            } elseif ($fieldTypes[$key] === 'image' || $fieldTypes[$key] === 'link') {
                $errors[] = "defaults.$key: images and links cannot have a default.";
            }
        }

        $variants = is_array($m['variants'] ?? null) ? $m['variants'] : [];

        if ($variants === [] || count($variants) > 8) {
            $errors[] = 'variants must contain between 1 and 8 layouts.';
        }

        foreach ($variants as $name => $variant) {
            if (! preg_match('/^[a-z][a-z0-9_]{0,30}$/', (string) $name) || ! is_string($variant['label'] ?? null) || ! is_array($variant['tree'] ?? null)) {
                $errors[] = "variants.$name needs a snake_case name, a label and a tree.";

                continue;
            }

            $encoded = (string) json_encode($variant['tree']);
            self::$limits = str_contains($encoded, '"t":"el"') ? ['nodes' => self::MAX_NODES_HTML, 'depth' => self::MAX_DEPTH_HTML] : ['nodes' => self::MAX_NODES, 'depth' => self::MAX_DEPTH];

            if (isset($variant['css']) && (! is_string($variant['css']) || strlen($variant['css']) > self::MAX_CSS_BYTES)) {
                $errors[] = "variants.$name: css must be text up to ".(self::MAX_CSS_BYTES / 1000).' KB.';
            }

            if (isset($variant['flush']) && ! is_bool($variant['flush'])) {
                $errors[] = "variants.$name: flush must be true or false.";
            }

            $count = 0;
            self::node($variant['tree'], "variants.$name", $fieldTypes, $listKeys, null, 1, $count, $errors);
        }

        if ($errors !== []) {
            throw new InvalidPackage(array_values(array_unique($errors)));
        }

        return [
            'id' => $m['id'],
            'kind' => 'block',
            'name' => trim($m['name']),
            'version' => $m['version'],
            'category' => $m['category'],
            'description' => $m['description'] ?? '',
            'core' => is_string($m['core'] ?? null) ? $m['core'] : '>=1.0',
            'fields' => $fields,
            'defaults' => $defaults,
            'variants' => $variants,
            // Only present when used, so blocks written before these existed keep exactly the contents (and checksum) they had.
        ] + ($data !== [] ? ['data' => $data] : []) + (isset($m['assets']) ? ['assets' => $m['assets']] : []);
    }

    /**
     * @param  array<int, string>  $errors
     * @param  array<string, string>  $types  Top-level field key => type.
     * @param  array<string, array<string, string>>  $lists  List key => its item fields' types.
     */
    private static function field(string $key, mixed $field, array &$errors, array &$types, array &$lists, int $depth): void
    {
        if (! preg_match('/^[a-z][a-z0-9_]{0,30}$/', $key) || ! is_array($field) || ! is_string($field['label'] ?? null) || mb_strlen($field['label']) > 60) {
            $errors[] = "fields.$key needs a snake_case key and a label up to 60 characters.";

            return;
        }

        $type = $field['type'] ?? null;

        if (! in_array($type, self::FIELD_TYPES, true)) {
            $errors[] = "fields.$key has an unknown type.";

            return;
        }

        if (in_array($type, ['category', 'products'], true) && $depth > 0) {
            $errors[] = "fields.$key: $type pickers cannot be inside a list.";
        }

        if ($type === 'select' && (! is_array($field['options'] ?? null) || count($field['options']) < 1 || count($field['options']) > 20)) {
            $errors[] = "fields.$key needs between 1 and 20 options.";
        }

        if ($type === 'list') {
            if ($depth > 0) {
                $errors[] = "fields.$key: lists cannot be nested.";

                return;
            }

            $itemTypes = [];
            $items = is_array($field['fields'] ?? null) ? $field['fields'] : [];

            if ($items === []) {
                $errors[] = "fields.$key needs item fields.";
            }

            foreach ($items as $itemKey => $itemField) {
                $ignored = [];
                self::field((string) $itemKey, $itemField, $errors, $itemTypes, $ignored, 1);
            }

            $lists[$key] = $itemTypes;
        }

        // A select whose options are all icon names can drive an icon piece ("@field").
        if ($type === 'select' && is_array($field['options'] ?? null) && $field['options'] !== [] && ! array_diff(array_column($field['options'], 'value'), self::ICONS)) {
            $type = 'iconselect';
        }

        $types[$key] = $type;
    }

    /**
     * @param  array<string, string>  $types
     * @param  array<string, array<string, string>>  $lists
     * @param  array<string, string>|null  $itemTypes  Item field types while inside a repeat.
     * @param  array<int, string>  $errors
     */
    private static function node(mixed $node, string $path, array $types, array $lists, ?array $itemTypes, int $depth, int &$count, array &$errors): void
    {
        if (++$count > self::$limits['nodes']) {
            $errors[] = 'A layout may have at most '.self::$limits['nodes'].' pieces.';

            return;
        }

        if ($depth > self::$limits['depth']) {
            $errors[] = "$path is nested more than ".self::$limits['depth'].' levels deep.';

            return;
        }

        $piece = is_array($node) ? ($node['t'] ?? null) : null;

        if (! is_string($piece) || ! isset(self::PIECES[$piece])) {
            $errors[] = "$path uses a piece that does not exist. Allowed: ".implode(', ', array_keys(self::PIECES)).'.';

            return;
        }

        $spec = self::PIECES[$piece];
        $path .= ".$piece";

        if ($piece === 'el' || $piece === 'txt') {
            self::htmlPiece($piece, $node, $path, $types, $lists, $itemTypes, $depth, $count, $errors);

            return;
        }
        $known = array_merge(['t', 'show'], array_keys($spec['opts']), ! empty($spec['container']) ? ['children'] : []);

        foreach ($node as $opt => $value) {
            if (! in_array($opt, $known, true)) {
                $errors[] = "$path has an unknown option \"$opt\".";

                continue;
            }

            if ($opt === 't' || $opt === 'children') {
                continue;
            }

            if ($opt === 'show') {
                if (! is_string($value) || ! (isset($types[$value]) || isset($itemTypes[$value]))) {
                    $errors[] = "$path: show must name one of the fields.";
                }

                continue;
            }

            $rule = $spec['opts'][$opt];
            $ok = match (true) {
                is_array($rule) => in_array($value, $rule, true),
                $rule === 'bool' => is_bool($value),
                $rule === 'text' => is_string($value) && mb_strlen($value) <= 300 && self::placeholdersOk($value, $types, $itemTypes, $path, $errors),
                // A fixed icon, or "@field" for an icon the merchant picks from a select field of icon names.
                $rule === 'iconname' => is_string($value) && (in_array($value, self::ICONS, true) || (str_starts_with($value, '@') && (($itemTypes[substr($value, 1)] ?? $types[substr($value, 1)] ?? null) === 'iconselect'))),
                $rule === 'listfield' => is_string($value) && isset($lists[$value]) && $itemTypes === null,
                str_starts_with($rule, 'int:') => is_int($value) && $value >= (int) explode('-', substr($rule, 4))[0] && $value <= (int) explode('-', substr($rule, 4))[1],
                str_starts_with($rule, 'bind:') => is_string($value) && (($itemTypes[$value] ?? $types[$value] ?? null) === substr($rule, 5)),
                default => false,
            };

            if (! $ok) {
                $errors[] = "$path option \"$opt\" has an invalid value.";
            }
        }

        if ($piece === 'repeat') {
            $inner = $lists[$node['of'] ?? ''] ?? null;

            foreach (self::children($node, $path, $errors) as $i => $child) {
                self::node($child, "$path.$i", $types, $lists, $inner ?? [], $depth + 1, $count, $errors);
            }

            return;
        }

        if (! empty($spec['container'])) {
            foreach (self::children($node, $path, $errors) as $i => $child) {
                self::node($child, "$path.$i", $types, $lists, $itemTypes, $depth + 1, $count, $errors);
            }
        }
    }

    /**
     * @param  array<int, string>  $errors
     * @return array<int, mixed>
     */
    private static function children(array $node, string $path, array &$errors): array
    {
        $children = $node['children'] ?? [];

        if (! is_array($children) || ! array_is_list($children)) {
            $errors[] = "$path children must be a list.";

            return [];
        }

        return $children;
    }

    /**
     * An HTML element or a piece of text. Elements use a short list of tags and attributes; anything else is refused.
     *
     * @param  array<string, string>  $types
     * @param  array<string, array<string, string>>  $lists
     * @param  array<string, string>|null  $itemTypes
     * @param  array<int, string>  $errors
     */
    private static function htmlPiece(string $piece, array $node, string $path, array $types, array $lists, ?array $itemTypes, int $depth, int &$count, array &$errors): void
    {
        if ($piece === 'txt') {
            foreach (array_keys($node) as $key) {
                if (! in_array($key, ['t', 'text', 'show'], true)) {
                    $errors[] = "$path has an unknown option \"$key\".";
                }
            }

            if (! is_string($node['text'] ?? null) || mb_strlen($node['text']) > 2000 || ! self::placeholdersOk($node['text'], $types, $itemTypes, $path, $errors)) {
                $errors[] = "$path text must be up to 2000 characters.";
            }

            self::showOk($node, $path, $types, $itemTypes, $errors);

            return;
        }

        $tag = $node['tag'] ?? null;

        if (! is_string($tag) || ! in_array($tag, self::TAGS, true)) {
            $errors[] = "$path uses a tag that is not allowed. Allowed: ".implode(', ', self::TAGS).'.';

            return;
        }

        $path .= ".$tag";

        foreach (array_keys($node) as $key) {
            if (! in_array($key, ['t', 'tag', 'class', 'attrs', 'show', 'children'], true)) {
                $errors[] = "$path has an unknown option \"$key\".";
            }
        }

        if (isset($node['class']) && (! is_string($node['class']) || ! preg_match('#^[A-Za-z0-9_:/. -]{0,300}$#', $node['class']))) {
            $errors[] = "$path class may only hold letters, numbers and - _ : / . (up to 300).";
        }

        $attrs = $node['attrs'] ?? [];

        if (! is_array($attrs) || count($attrs) > 20) {
            $errors[] = "$path attrs must be a list of at most 20 attributes.";
            $attrs = [];
        }

        foreach ($attrs as $name => $value) {
            if (! self::attributeOk($tag, (string) $name, $value, $types, $itemTypes, $path, $errors)) {
                $errors[] = "$path attribute \"$name\" is not allowed or has an invalid value.";
            }
        }

        self::showOk($node, $path, $types, $itemTypes, $errors);

        $children = self::children($node, $path, $errors);

        if ($children !== [] && in_array($tag, self::VOID, true)) {
            $errors[] = "$path cannot have anything inside it.";

            return;
        }

        foreach ($children as $i => $child) {
            self::node($child, "$path.$i", $types, $lists, $itemTypes, $depth + 1, $count, $errors);
        }
    }

    /**
     * @param  array<string, string>  $types
     * @param  array<string, string>|null  $itemTypes
     * @param  array<int, string>  $errors
     */
    private static function showOk(array $node, string $path, array $types, ?array $itemTypes, array &$errors): void
    {
        if (isset($node['show']) && (! is_string($node['show']) || ! (isset($types[$node['show']]) || isset($itemTypes[$node['show']])))) {
            $errors[] = "$path: show must name one of the fields.";
        }
    }

    /**
     * @param  array<string, string>  $types
     * @param  array<string, string>|null  $itemTypes
     * @param  array<int, string>  $errors
     */
    private static function attributeOk(string $tag, string $name, mixed $value, array $types, ?array $itemTypes, string $path, array &$errors): bool
    {
        if (is_int($value)) {
            $value = (string) $value;
        }

        if (! is_string($value) || strlen($value) > 2000) {
            return false;
        }

        $type = fn (string $ref) => preg_match('/^\{\{\s*([a-z][a-z0-9_.]*)\s*\}\}$/', $ref, $m) ? ($itemTypes[preg_replace('/^item\./', '', $m[1])] ?? $types[$m[1]] ?? null) : null;

        if (in_array($tag, self::SVG, true)) {
            return in_array($name, self::SVG_ATTRS, true) && preg_match('#^[A-Za-z0-9 .,\#%()+:/-]*$#', $value) === 1;
        }

        return match (true) {
            $name === 'id' => preg_match('/^[A-Za-z][A-Za-z0-9_-]{0,40}$/', $value) === 1,
            $name === 'role' => in_array($value, self::ROLES, true),
            $name === 'tabindex' => in_array($value, ['0', '-1'], true),
            in_array($name, ['width', 'height'], true) => preg_match('/^\d{1,4}%?$/', $value) === 1,
            in_array($name, ['colspan', 'rowspan'], true) => preg_match('/^[1-9]\d?$/', $value) === 1,
            $name === 'loading' => in_array($value, ['lazy', 'eager'], true),
            $name === 'open' => in_array($value, ['', 'open'], true),
            $name === 'datetime' => preg_match('/^[0-9TZ:+. -]{1,40}$/', $value) === 1,
            in_array($name, ['title', 'alt', 'aria-label', 'lang', 'dir'], true) || preg_match('/^aria-[a-z]{3,20}$/', $name) === 1 => self::placeholdersOk($value, $types, $itemTypes, $path, $errors),
            preg_match('/^data-(?!sf)[a-z0-9-]{1,30}$/', $name) === 1 => ! str_contains($value, '{{'),
            $tag === 'a' && $name === 'href' => $type($value) === 'link' || preg_match('~^(?:#[A-Za-z0-9_-]{0,40}|/(?!/)[A-Za-z0-9/_.?=&%#-]{0,200}|tel:\+?[0-9 -]{3,20}|mailto:[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+)$~', $value) === 1,
            $tag === 'img' && $name === 'src' => $type($value) === 'image' || preg_match('~^@asset/[A-Za-z0-9][A-Za-z0-9._/-]{0,120}$~', $value) === 1,
            $tag === 'img' && $name === 'data-sf-fallback' => preg_match('~^@asset/[A-Za-z0-9][A-Za-z0-9._/-]{0,120}$~', $value) === 1,
            default => false,
        };
    }

    /**
     * @param  array<string, string>  $types
     * @param  array<string, string>|null  $itemTypes
     * @param  array<int, string>  $errors
     */
    private static function placeholdersOk(string $text, array $types, ?array $itemTypes, string $path, array &$errors): bool
    {
        if (! preg_match_all('/\{\{\s*([^}]*?)\s*\}\}/', $text, $found)) {
            return true;
        }

        foreach ($found[1] as $ref) {
            $item = str_starts_with($ref, 'item.');
            $key = $item ? substr($ref, 5) : $ref;
            $type = $item ? ($itemTypes[$key] ?? null) : ($types[$key] ?? null);

            if ($type === null || in_array($type, ['image', 'link', 'list', 'category', 'products'], true)) {
                $errors[] = "$path text refers to {{{$ref}}}, which is not a text field.";

                return false;
            }
        }

        return true;
    }
}

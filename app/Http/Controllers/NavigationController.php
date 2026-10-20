<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Models\StoreTheme;
use App\Storefront\StarterContent;
use App\Storefront\SystemPages;
use App\Storefront\StorefrontProvisioner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The store's menus in one place, like Shopify's Navigation: the header menu (with dropdown links) and the footer's link
 * columns. They live in the theme's header and footer, so the page editor and this page always show the same menus.
 */
class NavigationController extends Controller
{
    private const KINDS = ['home', 'category', 'product', 'page', 'route', 'url'];

    /** Rows the link picker loads at a time. */
    private const PER_PAGE = 20;

    public function show(Request $request, StorefrontProvisioner $provisioner): Response
    {
        $store = $request->attributes->get('store');
        $provisioner->ensure($store);
        $theme = StoreTheme::query()->firstOrFail();
        $regions = ($theme->draft_regions ?? $theme->regions ?? []) + StarterContent::regions($store);

        return Inertia::render('online-store/navigation', [
            'header' => array_map(fn ($item) => $this->withTargets($item), array_values($regions['header']['props']['links'] ?? [])),
            'footer' => array_map(fn ($col) => ['links' => array_map(fn ($l) => $this->withTargets($l), $col['links'] ?? [])] + $col, array_values($regions['footer']['props']['columns'] ?? [])),
            // Pages every store has by itself; the rest of what a link can go to is loaded as the picker needs it (targets()).
            'system' => collect(SystemPages::for($store))->map(fn ($p, $key) => ['key' => $key, 'title' => $p['title']])->values()->all(),
        ]);
    }

    /**
     * What a menu link can go to, one kind at a time with search and paging, so a store with thousands of products works as well
     * as one with ten.
     */
    public function targets(Request $request): JsonResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['products', 'categories', 'pages'])],
            'q' => ['nullable', 'string', 'max:80'],
            'page' => ['nullable', 'integer', 'min:1', 'max:1000'],
        ]);
        $like = '%'.addcslashes((string) ($data['q'] ?? ''), '%_\\').'%';
        $page = (int) ($data['page'] ?? 1);

        $query = match ($data['type']) {
            'products' => Product::query()->where('status', 'active')->when(filled($data['q'] ?? null), fn ($q) => $q->where('title', 'like', $like))->orderBy('title'),
            'categories' => Category::query()->when(filled($data['q'] ?? null), fn ($q) => $q->where('title', 'like', $like))->orderBy('title'),
            'pages' => Page::query()->where('type', 'page')->whereNotNull('published_version_id')->when(filled($data['q'] ?? null), fn ($q) => $q->where('title', 'like', $like))->orderBy('title'),
        };

        // One extra row tells whether there is a next page without counting everything.
        $rows = $query->offset(($page - 1) * self::PER_PAGE)->limit(self::PER_PAGE + 1)->get();

        return response()->json([
            'items' => $rows->take(self::PER_PAGE)->map(fn ($r) => $data['type'] === 'pages'
                ? ['kind' => 'page', 'slug' => $r->slug, 'title' => $r->title]
                : ['kind' => $data['type'] === 'products' ? 'product' : 'category', 'id' => $r->id, 'title' => $r->title])->values()->all(),
            'more' => $rows->count() > self::PER_PAGE,
        ]);
    }

    /**
     * A menu entry with the name of what it links to, so the picker can say "Product: Linen Shirt" instead of a number.
     *
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function withTargets(array $item): array
    {
        $item['target'] = $this->describe($item['link'] ?? []);

        if (is_array($item['children'] ?? null)) {
            $item['children'] = array_map(fn ($child) => $this->withTargets($child), $item['children']);
        }

        return $item;
    }

    /** @param array<string, mixed> $link */
    private function describe(array $link): string
    {
        return match ($link['kind'] ?? '') {
            'home' => 'Home page',
            'category' => 'Category: '.(Category::query()->whereKey((int) ($link['id'] ?? 0))->value('title') ?? 'removed'),
            'product' => 'Product: '.(Product::query()->whereKey((int) ($link['id'] ?? 0))->value('title') ?? 'removed'),
            'page' => 'Page: '.(Page::query()->where('slug', (string) ($link['slug'] ?? ''))->value('title') ?? 'removed'),
            'route' => 'Store page: '.(SystemPages::title((string) ($link['value'] ?? '')) ?? 'removed'),
            'url' => 'Web address: '.($link['value'] ?? ''),
            default => 'Choose where it goes',
        };
    }

    public function update(Request $request): RedirectResponse
    {
        $link = fn (string $at) => [
            "$at.label" => ['required', 'string', 'max:40'],
            "$at.link" => ['required', 'array'],
            "$at.link.kind" => ['required', Rule::in(self::KINDS)],
            "$at.link.id" => ['nullable', 'integer', 'min:1', 'max:4294967295'],
            "$at.link.slug" => ['nullable', 'string', 'max:120'],
            "$at.link.value" => ['nullable', 'string', 'max:500'],
        ];

        $data = $request->validate([
            'header' => ['present', 'array', 'max:8'],
            ...$link('header.*'),
            'header.*.children' => ['nullable', 'array', 'max:12'],
            ...$link('header.*.children.*'),
            'header.*.feature' => ['nullable', 'array'],
            'footer' => ['present', 'array', 'max:4'],
            'footer.*.title' => ['required', 'string', 'max:40'],
            'footer.*.links' => ['present', 'array', 'max:10'],
            ...$link('footer.*.links.*'),
        ], ['*.label.required' => 'Every menu item needs a name.']);

        // What each kind of link needs, checked here so a menu can never hold a link that goes nowhere or somewhere unsafe.
        $problem = function (array $l): ?string {
            $link = $l['link'];

            return match ($link['kind']) {
                'url' => preg_match('#^https?://#i', (string) ($link['value'] ?? '')) && filter_var($link['value'], FILTER_VALIDATE_URL) ? null : 'A web address must start with http:// or https://.',
                'category', 'product' => empty($link['id']) ? 'Choose what this link goes to.' : null,
                'page' => empty($link['slug']) ? 'Choose a page.' : null,
                'route' => in_array($link['value'] ?? null, SystemPages::keys(), true) ? null : 'Choose a store page.',
                default => null,
            };
        };
        $errors = [];

        foreach ($data['header'] as $i => $item) {
            ($m = $problem($item)) && $errors["header.$i.link"] = $m;

            foreach ($item['children'] ?? [] as $j => $child) {
                ($m = $problem($child)) && $errors["header.$i.children.$j.link"] = $m;
            }
        }

        foreach ($data['footer'] as $i => $column) {
            foreach ($column['links'] as $j => $link) {
                ($m = $problem($link)) && $errors["footer.$i.links.$j.link"] = $m;
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $clean = fn (array $l) => ['label' => trim($l['label']), 'link' => array_filter(collect($l['link'])->only(['kind', 'id', 'slug', 'value'])->all(), fn ($v) => $v !== null && $v !== '')];

        $header = array_map(fn ($item) => $clean($item) + ['children' => array_map($clean, $item['children'] ?? [])] + (empty($item['feature']) ? [] : ['feature' => $item['feature']]), $data['header']);
        $footer = array_map(fn ($c) => ['title' => trim($c['title']), 'links' => array_map($clean, $c['links'])], $data['footer']);

        // The live store and any unpublished editor draft both get the new menus, so publishing a draft later never brings old menus back.
        $theme = StoreTheme::query()->firstOrFail();

        foreach (['regions', 'draft_regions'] as $column) {
            if ($theme->{$column} === null) {
                continue;
            }

            $regions = $theme->{$column};
            $regions['header']['props']['links'] = $header;
            $regions['footer']['props']['columns'] = $footer;
            $theme->{$column} = $regions;
        }

        $theme->save();

        return back()->toast('Menus saved. They are live on your store.');
    }
}

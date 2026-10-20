<?php

namespace App\Http\Controllers;

use App\Domains\StoreResolver;
use App\Models\Category;
use App\Models\MediaFile;
use App\Models\Page;
use App\Models\PageVersion;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreTheme;
use App\Packages\CustomBlocks;
use App\Packages\ThemeCards;
use App\Packages\ThemeSource;
use App\Packages\ThemeStyle;
use App\Platform\Apps\AppRegistry;
use App\Storefront\ContextBuilder;
use App\Storefront\Demo\DemoData;
use App\Storefront\PagePublisher;
use App\Storefront\PageTemplates;
use App\Storefront\SectionDataLoader;
use App\Storefront\StarterContent;
use App\Storefront\StorefrontProvisioner;
use App\Storefront\SystemPages;
use App\Storefront\ThemeService;
use App\Storefront\ThemeTokens;
use App\Support\Media;
use App\Support\Slug;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** The merchant's "Online store" area: list pages, edit them, publish. */
class OnlineStoreController extends Controller
{
    private const SYSTEM_LABELS = [
        'home' => 'Home page',
        'product' => 'Product page',
        'category' => 'Category and search page',
        'cart' => 'Cart',
        'checkout' => 'Checkout',
        'order_status' => 'Order confirmation',
        'login' => 'Customer login and sign up',
        'account' => 'Customer account',
    ];

    public function __construct(private PagePublisher $publisher, private StorefrontProvisioner $provisioner, private ThemeService $themes, private DemoData $demo) {}

    public function index(Request $request, StoreResolver $resolver): Response
    {
        $store = $this->store($request);
        $this->provisioner->ensure($store);
        $base = $request->getScheme().'://'.$resolver->canonicalHost($store);

        $row = fn (Page $p) => [
            'id' => $p->id,
            'type' => $p->type,
            'title' => $p->type === 'page' ? $p->title : (self::SYSTEM_LABELS[$p->type] ?? $p->title),
            'slug' => $p->slug,
            'live' => $p->published_version_id !== null,
            'dirty' => $p->published_version_id !== null && $this->publisher->hasUnpublishedChanges($p),
            'url' => $p->published_version_id ? match ($p->type) {
                'home' => $base.'/',
                'cart' => $base.'/cart',
                'checkout' => $base.'/checkout',
                'page' => $base.'/pages/'.$p->slug,
                default => null,
            } : null,
        ];

        // The built-in pages are a fixed handful; the merchant's own pages can grow, so they are paged.
        $pages = Page::query()->with('publishedVersion')->where('type', '!=', 'page')
            ->orderByRaw("case type when 'home' then 0 else 1 end")->orderBy('title')->get()->map($row);
        $customPages = Page::query()->with('publishedVersion')->where('type', 'page')->orderBy('title')->paginate(10)->through($row);

        return Inertia::render('online-store/index', [
            'pages' => $pages,
            'customPages' => $customPages,
            'storeUrl' => $base,
            'templates' => PageTemplates::options(),
            'themes' => ThemeCards::for($store),
            'currentTheme' => StoreTheme::query()->value('theme_slug'),
            'sampleInstalled' => $this->demo->installed(),
            'homeUntouched' => $this->homeUntouched(),
        ]);
    }

    /** True while the home page is still starter or theme-made content, so replacing it loses nothing the merchant wrote. */
    private function homeUntouched(): bool
    {
        $home = Page::query()->where('type', 'home')->first();

        if (! $home || $this->publisher->hasUnpublishedChanges($home)) {
            return false;
        }

        return $this->themes->pageUntouched($home);
    }

    public function installSample(Request $request): RedirectResponse
    {
        $this->demo->install($this->store($request));

        return back()->toast('Sample products added. Remove them any time before you go live.');
    }

    public function removeSample(Request $request): RedirectResponse
    {
        $this->demo->remove($this->store($request));

        return back()->toast('Sample products removed.');
    }

    public function applyTheme(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'slug' => ['required', 'string', Rule::in(array_keys(ThemeSource::all()))],
            'reset_home' => ['boolean'],
        ]);

        // One choice restyles the whole store and goes live straight away: colours, fonts, header, footer,
        // the home page and every commerce page. Nothing needs publishing page by page.
        $this->themes->apply($this->store($request), $data['slug'], (bool) ($data['reset_home'] ?? true), live: true);

        $name = ThemeSource::find($data['slug'])['name'];

        return to_route('online-store.index')->toast("$name is now live on every page of your store.");
    }

    public function createPage(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'min:2', 'max:80'],
            'template' => ['required', Rule::in(array_keys(PageTemplates::options()))],
        ]);

        $store = $this->store($request);
        $slug = Slug::unique(Page::class, $data['title']);

        // Keep content slugs clear of the built-in system and home slugs.
        if (str_starts_with($slug, 'system-') || $slug === 'home') {
            $slug .= '-page';
        }

        $page = Page::create([
            'store_id' => $store->id, 'type' => 'page', 'slug' => $slug, 'title' => $data['title'],
            'draft' => PageTemplates::build($data['template'], $store),
        ]);

        // The editor is its own page bundle, so a normal in-app visit cannot show it: send the browser there directly.
        return Inertia::location(route('online-store.editor', $page));
    }

    public function destroyPage(Page $page): RedirectResponse
    {
        abort_unless($page->type === 'page', 403, 'Built-in pages cannot be deleted.');

        $page->delete();

        return to_route('online-store.index')->toast('Page deleted.');
    }

    public function editor(Request $request, Page $page, ContextBuilder $context): Response
    {
        $store = $this->store($request);
        $this->provisioner->ensure($store);
        $theme = StoreTheme::query()->firstOrFail();
        $page->load('publishedVersion');

        Inertia::setRootView('editor');

        $previewProduct = $request->integer('product') ? Product::query()->find($request->integer('product')) : null;
        $previewCategory = $request->integer('category') ? Category::query()->find($request->integer('category')) : null;

        return Inertia::render('page-editor', [
            'page' => ['id' => $page->id, 'type' => $page->type, 'title' => $page->title, 'slug' => $page->slug, 'live' => $page->published_version_id !== null],
            'document' => [
                'sections' => ($page->draft ?? $page->publishedVersion?->schema ?? StarterContent::home($store))['sections'],
                // Stores made before the announcement bar existed get an empty one to edit.
                'regions' => ($theme->draft_regions ?? $theme->regions ?? []) + StarterContent::regions($store),
                'tokens' => ThemeTokens::resolve($theme->draft_tokens ?? $theme->tokens),
            ],
            'hasUnpublished' => $page->published_version_id === null || $this->publisher->hasUnpublishedChanges($page),
            'revision' => $this->publisher->revision($page),
            'customBlocks' => CustomBlocks::definitions(),
            'themeStyle' => ThemeStyle::forSlug($theme->theme_slug),
            'hiddenBlocks' => app(AppRegistry::class)->hiddenBlocks($store->id),
            // The product or category the canvas shows while editing the product and category pages.
            'samples' => $context->samples($store, $previewProduct, $previewCategory),
            'preview' => ['product' => $previewProduct?->id, 'category' => $previewCategory?->id],
            'switcher' => $this->switcher(),
            'placeholders' => array_filter(array_map(fn ($key) => DemoData::placeholderUrl($store, $key), array_combine($keys = ['hero', 'story', ...array_map(fn ($n) => "product$n", range(1, 12)), ...array_map(fn ($n) => "extra$n", range(1, 4))], $keys))),
            'options' => [
                'categories' => Category::query()->orderBy('title')->get(['id', 'title']),
                'products' => Product::query()->where('status', 'active')->orderBy('title')->limit(300)->get(['id', 'title']),
                'pages' => Page::query()->where('type', 'page')->whereNotNull('published_version_id')->orderBy('title')->get(['slug', 'title']),
                // Cart, account, search and the like, for the link picker.
                'system' => collect(SystemPages::for($store))->map(fn ($p, $key) => ['key' => $key, 'title' => $p['title']])->values()->all(),
            ],
            'backUrl' => route('online-store.index'),
        ]);
    }

    /**
     * Every page, for the editor's page switcher.
     *
     * @return array<int, array{id: int, type: string, title: string}>
     */
    private function switcher(): array
    {
        return Page::query()->orderByRaw("case type when 'home' then 0 when 'page' then 2 else 1 end")->orderBy('title')->get()
            ->map(fn (Page $p) => [
                'id' => $p->id, 'type' => $p->type,
                'title' => $p->type === 'page' ? $p->title : (self::SYSTEM_LABELS[$p->type] ?? $p->title),
            ])->all();
    }

    public function saveDraft(Request $request, Page $page): JsonResponse
    {
        $data = $request->validate([
            'schema' => ['required', 'array'],
            'regions' => ['nullable', 'array'],
            'tokens' => ['nullable', 'array'],
            'revision' => ['nullable', 'string', 'size:40'],
        ]);

        if ($conflict = $this->conflict($page, $data['revision'] ?? null)) {
            return $conflict;
        }

        $this->publisher->saveDraft($page, $data['schema'], $data['regions'] ?? null, $data['tokens'] ?? null);

        return response()->json([
            'saved' => true,
            'dirty' => $this->publisher->hasUnpublishedChanges($page->refresh()->load('publishedVersion')) || $page->published_version_id === null,
            'revision' => $this->publisher->revision($page),
        ]);
    }

    public function publish(Request $request, Page $page): JsonResponse
    {
        if ($conflict = $this->conflict($page, $request->validate(['revision' => ['nullable', 'string', 'size:40']])['revision'] ?? null)) {
            return $conflict;
        }

        $version = $this->publisher->publish($page, $request->user()->id, 'Published');

        return response()->json(['published' => true, 'versionId' => $version->id, 'revision' => $this->publisher->revision($page)]);
    }

    /** A 409 when the editor's copy is older than what is saved (changed in another tab, or a theme was applied). */
    private function conflict(Page $page, ?string $revision): ?JsonResponse
    {
        if ($revision === null || hash_equals($this->publisher->revision($page), $revision)) {
            return null;
        }

        return response()->json([
            'conflict' => true,
            'message' => 'This page was changed somewhere else, in another tab or by applying a theme. Reload to get the latest version.',
        ], 409);
    }

    public function versions(Page $page): JsonResponse
    {
        return response()->json($page->versions()->with([])->limit(30)->get()->map(fn (PageVersion $v) => [
            'id' => $v->id,
            'label' => $v->label,
            'createdAt' => $v->created_at?->toIso8601String(),
            'live' => $v->id === $page->published_version_id,
        ]));
    }

    public function restore(Page $page, PageVersion $version): JsonResponse
    {
        abort_unless($version->page_id === $page->id, 404);

        $this->publisher->restore($page, $version);

        return response()->json(['restored' => true]);
    }

    public function media(): JsonResponse
    {
        $page = MediaFile::query()->latest('id')->paginate(24, ['id', 'path', 'name']);

        return response()->json(['data' => $page->items(), 'page' => $page->currentPage(), 'lastPage' => $page->lastPage(), 'total' => $page->total()]);
    }

    public function upload(Request $request): JsonResponse
    {
        $request->validate(['file' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120']], [
            'file.image' => 'Only image files can be uploaded.',
            'file.max' => 'The image must be smaller than 5 MB.',
        ]);

        $file = $request->file('file');

        $media = MediaFile::create([
            'path' => Media::store($file, 'stores/'.$this->store($request)->id.'/media'),
            'name' => mb_substr($file->getClientOriginalName(), 0, 150),
            'mime' => (string) $file->getMimeType(),
            'size' => (int) $file->getSize(),
        ]);

        return response()->json($media->only(['id', 'path', 'name', 'url']), 201);
    }

    /** Product cards for a product section's current settings, shown live in the editor. */
    public function previewProducts(Request $request, SectionDataLoader $loader): JsonResponse
    {
        $props = $request->validate([
            'source' => ['nullable', Rule::in(['newest', 'category', 'selected', 'related'])],
            'category_id' => ['nullable', 'integer', 'min:1', 'max:4294967295'],
            'product_ids' => ['nullable', 'array', 'max:50'],
            'product_ids.*' => ['integer', 'min:1', 'max:4294967295'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:24'],
        ]);

        return response()->json($loader->products($props));
    }

    /** The store data a section would show on the live page, so the editor canvas matches it. */
    public function previewSection(Request $request, SectionDataLoader $loader): JsonResponse
    {
        $data = $request->validate([
            // The catalogue sections, and blocks from packages that ask for store data (checked by the loader, which only feeds what the block declared).
            'type' => ['required', 'string', 'max:80', fn ($a, $v, $fail) => in_array($v, ['product_grid', 'deal_countdown', 'product_spotlight', 'collection_list'], true) || CustomBlocks::feeds($v) !== [] ?: $fail('Unknown section.')],
            'variant' => ['nullable', 'string', 'max:40'],
            'props' => ['nullable', 'array'],
        ]);

        $section = ['id' => 'preview', 'type' => $data['type'], 'variant' => $data['variant'] ?? '', 'props' => $data['props'] ?? []];

        return response()->json($loader->load([$section])['preview'] ?? (object) []);
    }

    private function store(Request $request): Store
    {
        return $request->attributes->get('store');
    }
}

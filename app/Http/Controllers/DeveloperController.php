<?php

namespace App\Http\Controllers;

use App\Mail\Platform\PlatformNotice;
use App\Models\Package;
use App\Models\PackageVersion;
use App\Models\Publisher;
use App\Packages\BlockManifest;
use App\Packages\HtmlThemeBuilder;
use App\Packages\InvalidPackage;
use App\Packages\ThemeZip;
use App\Packages\PackageRegistry;
use App\Packages\ThemeManifest;
use App\Packages\ThemeSource;
use App\Storefront\BlockCatalog;
use App\Storefront\FontCatalog;
use App\Storefront\PageSchema;
use App\Storefront\ThemeCatalog;
use App\Storefront\ThemeTokens;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** The developer portal: ask for access, send in themes and blocks, follow their review. */
class DeveloperController extends Controller
{
    public function __construct(private PackageRegistry $registry) {}

    public function index(Request $request): Response
    {
        $publisher = $request->user()->publisher;

        return Inertia::render('developers/index', [
            'publisher' => $publisher ? $publisher->only(['name', 'slug', 'status', 'website', 'about']) : null,
            // What the server will accept in one upload, so the page can say so before sending a big file.
            'maxUploadMb' => round(min(self::bytes(ini_get('upload_max_filesize')), self::bytes(ini_get('post_max_size'))) / 1_048_576, 1),
            'import' => $request->session()->get('import'),
            // Blocks that came inside an HTML theme travel with it, so they are not listed on their own.
            'packages' => $publisher ? Package::query()->where('publisher_id', $publisher->id)->with('versions')->orderBy('name')->get()
                ->reject(fn (Package $p) => $p->kind === 'block' && $p->versions->contains(fn (PackageVersion $v) => ! empty($v->manifest['assets'])))->values()->map(fn (Package $p) => [
                'id' => $p->id,
                'uid' => $p->uid(),
                'kind' => $p->kind,
                'name' => $p->name,
                'status' => $p->status,
                'latest' => $p->latest_version,
                'versions' => $p->versions->sortByDesc('id')->values()->map(fn (PackageVersion $v) => [
                    'id' => $v->id, 'version' => $v->version, 'status' => $v->status, 'notes' => $v->review_notes, 'date' => $v->updated_at?->toIso8601String(),
                ])->all(),
            ])->all() : [],
            'isAdmin' => $request->user()->isPlatformAdmin(),
        ]);
    }

    public function requestAccess(Request $request): RedirectResponse
    {
        abort_if($request->user()->publisher, 422, 'You already have a developer profile.');

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:40'],
            'slug' => ['required', 'string', 'regex:/^[a-z0-9][a-z0-9-]{2,28}[a-z0-9]$/', 'unique:publishers,slug', 'not_in:'.implode(',', ['storefolks', 'admin', 'platform', 'official', 'support'])],
            'website' => ['nullable', 'url', 'max:200'],
            'about' => ['required', 'string', 'min:10', 'max:500'],
        ], [
            'slug.regex' => 'Use 4 to 30 lowercase letters, numbers or dashes.',
            'slug.unique' => 'That short name is taken.',
            'slug.not_in' => 'That short name is reserved.',
        ]);

        $publisher = Publisher::query()->create($data + ['user_id' => $request->user()->id, 'status' => 'pending']);

        $this->tell(config('storefolks.admin_emails'), new PlatformNotice('New developer request: '.$publisher->name, [
            "{$request->user()->name} ({$request->user()->email}) wants to publish as \"{$publisher->slug}\".", $publisher->about, $publisher->website ?: 'No website given.',
        ], 'Review the request', route('platform.packages.index')));

        return back()->toast('Thanks. We will look at your request and email you.');
    }

    public function submit(Request $request): RedirectResponse
    {
        $publisher = $request->user()->publisher;
        abort_unless($publisher, 403);

        $upload = $request->file('file');

        // PHP drops a file larger than its upload limit before Laravel sees it; say so in plain words.
        if ($upload && ! $upload->isValid()) {
            throw ValidationException::withMessages(['file' => [$upload->getError() === UPLOAD_ERR_INI_SIZE || $upload->getError() === UPLOAD_ERR_FORM_SIZE
                ? 'That file is larger than this server accepts ('.round(min(self::bytes(ini_get('upload_max_filesize')), self::bytes(ini_get('post_max_size'))) / 1_048_576, 1).' MB). Make the zip smaller, or raise upload_max_filesize and post_max_size in PHP.'
                : 'The file did not finish uploading. Please try again.']]);
        }

        $request->validate(['manifest' => ['nullable', 'string', 'max:400000'], 'file' => ['nullable', 'file', 'mimes:json,txt,zip', 'max:40000']]);
        $work = null;
        $project = null;
        $builder = null;

        try {
            if ($upload && strtolower($upload->getClientOriginalExtension()) === 'zip') {
                // A theme project: HTML and CSS blocks, pictures and fonts. Built into an ordinary manifest and checked like any other.
                $work = ThemeZip::workspace();
                $project = ThemeZip::extract($upload->getRealPath(), $work);
                $manifest = ($builder = new HtmlThemeBuilder)->build($project);
            } else {
                $raw = $upload ? (string) file_get_contents($upload->getRealPath()) : (string) $request->input('manifest');
                $manifest = json_decode($raw, true);

                if (! is_array($manifest)) {
                    throw ValidationException::withMessages(['manifest' => ['That is not valid JSON. Paste the whole manifest or upload the .json file.']]);
                }
            }

            $version = $this->registry->submit($publisher, $manifest);

            // The pictures and fonts only go to storage once the theme has passed every check.
            $copied = 0;

            if ($builder && $project) {
                $copied = $builder->publishAssets($project, $version->manifest['id'], $version->manifest['version']);
            }
        } catch (InvalidPackage $e) {
            throw ValidationException::withMessages(['manifest' => $e->errors]);
        } finally {
            $work && ThemeZip::cleanup($work);
        }

        $this->tell(config('storefolks.admin_emails'), new PlatformNotice("Submission to review: {$version->manifest['name']} {$version->version}", [
            "{$publisher->name} ({$publisher->slug}) sent in a {$version->manifest['kind']}.",
        ], 'Open the review queue', route('platform.packages.index')));

        // A short report the page shows after the upload: what was read, what was dropped, and what happens next.
        $request->session()->flash('import', [
            'name' => $version->manifest['name'],
            'version' => $version->version,
            'kind' => $version->manifest['kind'],
            'zip' => (bool) $builder,
            'blocks' => count($version->manifest['blocks'] ?? []),
            'files' => $copied,
            'warnings' => $builder ? array_slice(array_values(array_unique($builder->warnings)), 0, 40) : [],
        ]);

        return back()->toast("{$version->manifest['name']} {$version->version} was sent for review. It passed the automatic checks.");
    }

    /** Delete a package that nobody uses, so a developer can clear a test upload and start again. */
    public function destroy(Request $request, Package $package): RedirectResponse
    {
        $publisher = $request->user()->publisher;
        abort_unless($publisher && $package->publisher_id === $publisher->id, 404);

        try {
            $this->registry->delete($package);
        } catch (InvalidPackage $e) {
            return back()->toast($e->errors[0], 'error');
        }

        return back()->toast("{$package->name} was deleted.");
    }

    private static function bytes(string|false $value): int
    {
        $value = trim((string) $value);
        $n = (int) $value;

        return match (strtolower(substr($value, -1))) {
            'g' => $n * 1_073_741_824,
            'm' => $n * 1_048_576,
            'k' => $n * 1024,
            default => $n,
        };
    }

    public function withdraw(Request $request, PackageVersion $version): RedirectResponse
    {
        $publisher = $request->user()->publisher;
        abort_unless($publisher && $version->package->publisher_id === $publisher->id, 404);
        abort_if(in_array($version->status, ['withdrawn', 'rejected'], true), 422);

        $this->registry->withdraw($version);

        return back()->toast('Withdrawn. Stores that already use it keep it; no one new can add it.');
    }

    /** The reference for writing a package, built from the same lists the validators use so it cannot drift. */
    public function docs(): Response
    {
        $sample = ThemeSource::find('simple');

        return Inertia::render('developers/docs', [
            'pieces' => collect(BlockManifest::PIECES)->except(['el', 'txt'])->map(fn ($p, $name) => [
                'name' => $name,
                'container' => ! empty($p['container']),
                'options' => collect($p['opts'])->map(fn ($rule, $opt) => [
                    'name' => $opt,
                    'values' => is_array($rule) ? implode(', ', $rule) : match (true) {
                        $rule === 'text' => 'text, may use {{field}}',
                        $rule === 'bool' => 'true or false',
                        $rule === 'listfield' => 'name of a list field',
                        $rule === 'iconname' => 'an icon name, or @field',
                        str_starts_with($rule, 'bind:') => 'name of a '.substr($rule, 5).' field',
                        str_starts_with($rule, 'int:') => 'a whole number '.str_replace('-', ' to ', substr($rule, 4)),
                        default => $rule,
                    },
                ])->values()->all(),
            ])->values()->all(),
            'fieldTypes' => BlockManifest::FIELD_TYPES,
            'blockCategories' => BlockManifest::CATEGORIES,
            'icons' => BlockManifest::ICONS,
            'tokens' => collect(ThemeTokens::defaults())->map(fn ($default, $name) => [
                'name' => $name,
                'default' => $default,
                'values' => isset(ThemeTokens::CHOICES[$name]) ? implode(', ', ThemeTokens::CHOICES[$name]) : (in_array($name, ['headingFont', 'bodyFont'], true) ? 'a font from the font list' : 'a colour like #1b1a22'),
            ])->values()->all(),
            'fonts' => array_keys(FontCatalog::FONTS),
            'themeCategories' => ThemeCatalog::CATEGORIES,
            'layouts' => [
                'announcement' => BlockCatalog::REGIONS['announcement_bar'],
                'header' => BlockCatalog::REGIONS['header'],
                'footer' => BlockCatalog::REGIONS['footer'],
                'background' => PageSchema::STYLE['background'],
                'pages' => collect(BlockCatalog::SYSTEM)->map(fn ($d) => $d['variants'])->all(),
            ],
            // The HTML and CSS theme format, with a real working block as the example so the docs cannot drift from it.
            'html' => [
                'tags' => BlockManifest::TAGS,
                'feeds' => collect(BlockManifest::FEEDS)->map(fn ($fields) => array_keys($fields))->all(),
                'cssKb' => BlockManifest::MAX_CSS_BYTES / 1000,
                'nodes' => BlockManifest::MAX_NODES_HTML,
                'depth' => BlockManifest::MAX_DEPTH_HTML,
                'assetTypes' => HtmlThemeBuilder::ASSET_EXTENSIONS,
                'assetMb' => HtmlThemeBuilder::MAX_ASSET_BYTES / 1_000_000,
                'totalMb' => HtmlThemeBuilder::MAX_TOTAL_BYTES / 1_000_000,
                'zipFiles' => ThemeZip::MAX_FILES,
                'example' => collect(['theme.json', 'blocks/products/block.json', 'blocks/products/block.html', 'blocks/products/block.css', 'assets/css/brand.css'])
                    ->mapWithKeys(fn ($file) => [$file => trim((string) @file_get_contents(app_path('Packages/Bundled/html-themes/freshcery/'.$file)))])->all(),
            ],
            'limits' => ['themeKb' => ThemeManifest::MAX_BYTES / 1000, 'blockKb' => BlockManifest::MAX_BYTES / 1000, 'nodes' => BlockManifest::MAX_NODES, 'depth' => BlockManifest::MAX_DEPTH],
            'examples' => [
                'block' => json_decode((string) file_get_contents(app_path('Packages/Bundled/blocks/feature-banner.json')), true),
                'theme' => $sample ? [
                    'id' => 'your-name/your-theme', 'kind' => 'theme', 'name' => 'Your theme', 'version' => '1.0.0', 'category' => 'general', 'description' => 'One sentence about the look.',
                    'tokens' => ['brand' => '#2f5d50', 'headingFont' => 'lora', 'bodyFont' => 'inter', 'radius' => 'md'],
                    'layout' => $sample['layout'], 'page_layouts' => $sample['page_layouts'], 'home_template' => ['schemaVersion' => 1, 'sections' => array_slice($sample['home_template']['sections'], 0, 2)],
                ] : null,
            ],
        ]);
    }

    /** @param array<int, string> $to */
    private function tell(array $to, PlatformNotice $notice): void
    {
        if ($to === []) {
            return;
        }

        try {
            Mail::to($to)->queue($notice);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}

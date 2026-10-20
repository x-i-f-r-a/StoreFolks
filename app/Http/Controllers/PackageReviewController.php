<?php

namespace App\Http\Controllers;

use App\Mail\Platform\PlatformNotice;
use App\Models\Package;
use App\Models\PackageVersion;
use App\Models\Publisher;
use App\Packages\PackageRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;

/** The platform team's queue: who may publish, and what waits for approval. */
class PackageReviewController extends Controller
{
    public function __construct(private PackageRegistry $registry) {}

    public function index(): Response
    {
        return Inertia::render('platform/packages', [
            'queue' => PackageVersion::query()->where('status', 'in_review')->with('package.publisher')->oldest('id')->get()->map(function (PackageVersion $v) {
                // Show what the version changes: the first review of a package, or what differs from the one live now.
                $live = $v->package->versions()->where('status', 'published')->latest('id')->first();

                return [
                    'id' => $v->id,
                    'uid' => $v->package->uid(),
                    'kind' => $v->package->kind,
                    'name' => $v->manifest['name'],
                    'version' => $v->version,
                    'previous' => $live?->version,
                    'description' => $v->manifest['description'] ?? '',
                    'publisher' => $v->package->publisher->only(['name', 'slug', 'website']),
                    'summary' => $this->summary($v->manifest),
                    'manifest' => json_encode($v->manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                    'date' => $v->created_at?->toIso8601String(),
                ];
            })->all(),
            'publishers' => Publisher::query()->where('slug', '!=', Publisher::FIRST_PARTY)->with('user:id,name,email')->withCount('packages')->latest('id')->get()->map(fn (Publisher $p) => [
                'id' => $p->id, 'name' => $p->name, 'slug' => $p->slug, 'status' => $p->status, 'website' => $p->website, 'about' => $p->about,
                'packages' => $p->packages_count, 'person' => $p->user ? "{$p->user->name} ({$p->user->email})" : null,
            ])->all(),
        ]);
    }

    public function approve(PackageVersion $version): RedirectResponse
    {
        $this->registry->approve($version);
        $this->tellPublisher($version->package->publisher, "{$version->manifest['name']} {$version->version} is live", ['Your submission was approved and is now in the Store for every merchant.']);

        return back()->toast("{$version->manifest['name']} {$version->version} is now live.");
    }

    public function reject(Request $request, PackageVersion $version): RedirectResponse
    {
        $notes = $request->validate(['notes' => ['required', 'string', 'min:5', 'max:1000']], ['notes.required' => 'Tell the developer what to fix.'])['notes'];

        $this->registry->reject($version, $notes);
        $this->tellPublisher($version->package->publisher, "{$version->manifest['name']} {$version->version} needs changes", ['We could not approve this version yet:', $notes, 'Fix it and send the same version again.']);

        return back()->toast('Sent back to the developer.');
    }

    /** Approve a request, or suspend or restore a developer. Suspending hides everything they published, at once. */
    public function publisher(Request $request, Publisher $publisher): RedirectResponse
    {
        abort_if($publisher->slug === Publisher::FIRST_PARTY, 404);
        $action = $request->validate(['status' => ['required', 'in:active,suspended']])['status'];

        $publisher->update(['status' => $action, 'approved_at' => $action === 'active' ? ($publisher->approved_at ?? now()) : $publisher->approved_at]);
        $this->registry->flush();

        if ($action === 'active') {
            $this->tellPublisher($publisher, 'You can publish to the Store now', ['Your developer request was approved. Open the developer page to send in your first theme or block.']);
        }

        return back()->toast($action === 'active' ? "{$publisher->name} can publish." : "{$publisher->name} is suspended and their packages are hidden.");
    }

    /** @param array<string, mixed> $m @return array<int, string> */
    private function summary(array $m): array
    {
        return match ($m['kind']) {
            'theme' => [
                "Category: {$m['category']}",
                "Header {$m['layout']['header']}, footer {$m['layout']['footer']}, announcement {$m['layout']['announcement']}",
                'Home page: '.count($m['home_template']['sections']).' sections',
                'Brand colour '.$m['tokens']['brand'].', fonts '.$m['tokens']['headingFont'].' / '.$m['tokens']['bodyFont'],
            ],
            'block' => [
                "Category: {$m['category']}",
                count($m['fields']).' form fields: '.implode(', ', array_keys($m['fields'])),
                count($m['variants']).' layouts: '.implode(', ', array_map(fn ($v) => $v['label'], $m['variants'])),
            ],
            default => [],
        };
    }

    private function tellPublisher(Publisher $publisher, string $subject, array $lines): void
    {
        $email = $publisher->user?->email;

        if (! $email) {
            return;
        }

        try {
            Mail::to($email)->queue(new PlatformNotice($subject, $lines, 'Open the developer page', route('developers.index')));
        } catch (\Throwable $e) {
            report($e);
        }
    }
}

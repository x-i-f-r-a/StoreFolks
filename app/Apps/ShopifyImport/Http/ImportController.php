<?php

namespace App\Apps\ShopifyImport\Http;

use App\Apps\ShopifyImport\Jobs\RunImport;
use App\Apps\ShopifyImport\Models\ImportRun;
use App\Apps\ShopifyImport\ShopifyClient;
use App\Apps\ShopifyImport\ShopifyFailed;
use App\Platform\Apps\AppInstaller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** The merchant's side of moving from Shopify: check the connection, choose what to bring over, watch it run. */
class ImportController
{
    public function __construct(private AppInstaller $settings) {}

    public function show(Request $request): Response
    {
        $store = $request->attributes->get('store');

        return Inertia::render('apps/shopify-import/index', [
            'connected' => $this->configured($store),
            'domain' => ShopifyClient::cleanDomain((string) $this->settings->setting($store, 'shopify-import', 'store_domain')),
            'run' => $this->present(ImportRun::query()->latest('id')->first()),
        ]);
    }

    /** The newest run, for the page to poll while it works. */
    public function status(): JsonResponse
    {
        return response()->json($this->present(ImportRun::query()->latest('id')->first()));
    }

    public function start(Request $request): RedirectResponse
    {
        $store = $request->attributes->get('store');
        $data = $request->validate([
            'steps' => ['required', 'array', 'min:1'],
            'steps.*' => ['in:products,customers,orders'],
            'update_existing' => ['boolean'],
        ], ['steps.required' => 'Choose what to bring over.']);

        if (ImportRun::query()->whereIn('status', ['queued', 'running'])->where('created_at', '>', now()->subHours(3))->exists()) {
            throw ValidationException::withMessages(['steps' => 'An import is already running. Wait for it to finish.']);
        }

        // Check the connection now, so a wrong token is explained here and not after waiting in a queue.
        try {
            $client = new ShopifyClient(
                ShopifyClient::cleanDomain((string) $this->settings->setting($store, 'shopify-import', 'store_domain')),
                $this->settings->setting($store, 'shopify-import', 'access_token'),
                $this->settings->setting($store, 'shopify-import', 'client_id'),
                $this->settings->setting($store, 'shopify-import', 'client_secret'),
            );
            $client->shop();
        } catch (ShopifyFailed $e) {
            throw ValidationException::withMessages(['steps' => $e->getMessage()]);
        }

        $run = ImportRun::query()->create(['steps' => array_values(array_unique($data['steps'])), 'update_existing' => $request->boolean('update_existing')]);
        RunImport::dispatch($store->id, $run->id);

        return back()->toast('The import has started. You can leave this page; it keeps going.');
    }

    private function configured($store): bool
    {
        $s = fn (string $k) => $this->settings->setting($store, 'shopify-import', $k);

        return ShopifyClient::validDomain(ShopifyClient::cleanDomain((string) $s('store_domain'))) && (filled($s('access_token')) || (filled($s('client_id')) && filled($s('client_secret'))));
    }

    /** @return array<string, mixed>|null */
    private function present(?ImportRun $run): ?array
    {
        return $run ? [
            'id' => $run->id,
            'status' => $run->status,
            'steps' => $run->steps,
            'current' => $run->current,
            'progress' => (object) ($run->progress ?? []),
            'warnings' => $run->warnings ?? [],
            'error' => $run->error,
            'startedAt' => $run->started_at?->toIso8601String(),
            'finishedAt' => $run->finished_at?->toIso8601String(),
            'createdAt' => $run->created_at?->toIso8601String(),
        ] : null;
    }
}

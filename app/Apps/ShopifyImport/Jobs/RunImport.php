<?php

namespace App\Apps\ShopifyImport\Jobs;

use App\Apps\ShopifyImport\Mapper;
use App\Apps\ShopifyImport\Models\ImportRun;
use App\Apps\ShopifyImport\OrderImporter;
use App\Apps\ShopifyImport\ShopifyClient;
use App\Apps\ShopifyImport\ShopifyFailed;
use App\Models\Store;
use App\Platform\Apps\AppInstaller;
use App\Services\Imports\CustomerImporter;
use App\Services\Imports\ImportResult;
use App\Services\Imports\ProductImporter;
use App\Support\CurrentStore;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Pulls a Shopify store across, one kind of record at a time: products (with their collections as categories),
 * customers, then orders. Progress is saved as it goes, a step that fails is reported without stopping the others,
 * and running it again only adds what is missing.
 */
class RunImport implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 3000;

    /** Per run, so one large store cannot tie up a worker for hours. */
    public const MAX = ['products' => 2000, 'customers' => 5000, 'orders' => 5000];

    public function __construct(public int $storeId, public int $runId) {}

    public function handle(AppInstaller $settings, ProductImporter $products, CustomerImporter $customers, OrderImporter $orders): void
    {
        $store = Store::query()->findOrFail($this->storeId);
        app(CurrentStore::class)->set($store);
        $run = ImportRun::query()->findOrFail($this->runId);
        $run->update(['status' => 'running', 'started_at' => now(), 'progress' => [], 'warnings' => []]);

        try {
            $domain = ShopifyClient::cleanDomain((string) $settings->setting($store, 'shopify-import', 'store_domain'));
            $client = new ShopifyClient($domain, $settings->setting($store, 'shopify-import', 'access_token'), $settings->setting($store, 'shopify-import', 'client_id'), $settings->setting($store, 'shopify-import', 'client_secret'));
            $client->shop();
        } catch (ShopifyFailed $e) {
            $run->update(['status' => 'failed', 'error' => $e->getMessage(), 'finished_at' => now()]);

            return;
        }

        $failed = [];

        foreach (['products', 'customers', 'orders'] as $step) {
            if (! in_array($step, $run->steps, true)) {
                continue;
            }

            $run->update(['current' => $step]);

            try {
                $result = match ($step) {
                    'products' => $this->products($client, $products, $run),
                    'customers' => $this->customers($client, $customers, $run),
                    'orders' => $this->orders($client, $orders, $run, $store, $domain),
                };
                $this->record($run, $step, $result);
            } catch (ShopifyFailed $e) {
                $failed[] = ucfirst($step).': '.$e->getMessage();
            } catch (\Throwable $e) {
                report($e);
                $failed[] = ucfirst($step).' stopped unexpectedly. What was imported so far is kept.';
            }
        }

        $run->update(['status' => $failed && ! array_filter((array) $run->fresh()->progress) ? 'failed' : 'done', 'current' => null, 'error' => $failed ? implode("\n", $failed) : null, 'finished_at' => now()]);
    }

    private function products(ShopifyClient $client, ProductImporter $importer, ImportRun $run): ImportResult
    {
        // Which collections each product belongs to, so they arrive as categories.
        $titles = [];
        $byProduct = [];

        foreach (['custom_collections', 'smart_collections'] as $kind) {
            foreach ($client->each("/$kind.json", $kind, ['fields' => 'id,title'], 250) as $c) {
                $titles[$c['id']] = (string) $c['title'];
            }
        }

        foreach ($client->each('/collects.json', 'collects', ['fields' => 'product_id,collection_id'], 20000) as $c) {
            $byProduct[$c['product_id']][] = $titles[$c['collection_id']] ?? null;
        }

        // A smart collection's members are worked out by Shopify, so ask for them.
        foreach (collect($titles)->take(60) as $id => $title) {
            if (collect($byProduct)->flatten()->contains($title)) {
                continue;
            }

            foreach ($client->each("/collections/$id/products.json", 'products', ['fields' => 'id'], 2000) as $p) {
                $byProduct[$p['id']][] = $title;
            }
        }

        $total = new ImportResult;
        $batch = [];
        $seen = 0;

        $flush = function () use (&$batch, $importer, $total, $run, &$seen) {
            if ($batch === []) {
                return;
            }

            $part = $importer->import(app(CurrentStore::class)->get(), array_combine(range(1, count($batch)), $batch), $run->update_existing);
            $this->merge($total, $part);
            $batch = [];
            $run->update(['progress' => ['products' => ['created' => $total->created, 'updated' => $total->updated, 'skipped' => $total->skipped, 'seen' => $seen]] + (array) $run->progress]);
        };

        foreach ($client->each('/products.json', 'products', [], self::MAX['products']) as $p) {
            $seen++;
            array_push($batch, ...Mapper::productRows($p, array_values(array_filter(array_unique($byProduct[$p['id']] ?? [])))));

            if ($seen % 50 === 0) {
                $flush();
            }
        }

        $flush();

        if ($seen >= self::MAX['products']) {
            $total->warn('Stopped at '.self::MAX['products'].' products. Run the import again for the rest.');
        }

        return $total;
    }

    private function customers(ShopifyClient $client, CustomerImporter $importer, ImportRun $run): ImportResult
    {
        $total = new ImportResult;
        $batch = [];
        $seen = 0;

        $flush = function () use (&$batch, $importer, $total, $run, &$seen) {
            if ($batch === []) {
                return;
            }

            $this->merge($total, $importer->import(array_combine(range(1, count($batch)), $batch), $run->update_existing));
            $batch = [];
            $run->update(['progress' => ['customers' => ['created' => $total->created, 'updated' => $total->updated, 'skipped' => $total->skipped, 'seen' => $seen]] + (array) $run->progress]);
        };

        foreach ($client->each('/customers.json', 'customers', [], self::MAX['customers']) as $c) {
            $seen++;
            $batch[] = Mapper::customerRow($c);

            if ($seen % 200 === 0) {
                $flush();
            }
        }

        $flush();

        return $total;
    }

    private function orders(ShopifyClient $client, OrderImporter $importer, ImportRun $run, Store $store, string $domain): ImportResult
    {
        $total = new ImportResult;
        $seen = 0;
        $all = [];

        foreach ($client->each('/orders.json', 'orders', ['status' => 'any'], self::MAX['orders']) as $o) {
            $all[] = $o;
        }

        // Oldest first, so our order numbers follow the order they were placed in.
        usort($all, fn ($a, $b) => strcmp((string) ($a['created_at'] ?? ''), (string) ($b['created_at'] ?? '')));

        foreach ($all as $o) {
            $seen++;

            try {
                $importer->import($store, $o, $domain, $total);
            } catch (\Throwable $e) {
                report($e);
                $total->error('Order '.($o['name'] ?? '?').' could not be imported.');
            }

            if ($seen % 50 === 0) {
                $run->update(['progress' => ['orders' => ['created' => $total->created, 'updated' => 0, 'skipped' => $total->skipped, 'seen' => $seen]] + (array) $run->progress]);
            }
        }

        if ($seen >= self::MAX['orders']) {
            $total->warn('Stopped at '.self::MAX['orders'].' orders. Run the import again for the rest.');
        }

        return $total;
    }

    private function merge(ImportResult $into, ImportResult $part): void
    {
        $into->created += $part->created;
        $into->updated += $part->updated;
        $into->skipped += $part->skipped;
        array_push($into->errors, ...$part->errors);
    }

    private function record(ImportRun $run, string $step, ImportResult $r): void
    {
        $run = $run->fresh();
        $progress = (array) $run->progress;
        $progress[$step] = ['created' => $r->created, 'updated' => $r->updated, 'skipped' => $r->skipped, 'seen' => ($progress[$step]['seen'] ?? 0)];

        $notes = array_slice(array_map(fn ($e) => ucfirst($step).': '.$e, $r->errors), 0, 60);
        $run->update(['progress' => $progress, 'warnings' => array_slice([...(array) $run->warnings, ...$notes], 0, 100)]);
    }
}

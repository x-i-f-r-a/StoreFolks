<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Laravel\Fortify\Features;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Feature tests do not need compiled assets.
        $this->withoutVite();

        // route() otherwise follows the host of the last request, which would turn
        // admin URLs into merchant-domain URLs after a storefront request in one test.
        URL::forceRootUrl(config('app.url'));

        // Uploads in tests never touch the real media disk.
        Storage::fake(config('storefolks.media_disk'));
    }

    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }
}

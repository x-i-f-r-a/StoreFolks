<?php

test('the help centre is public and the developer samples are real zips', function () {
    $this->get('http://localhost/docs')->assertOk()->assertInertia(fn ($p) => $p->component('docs'));

    foreach (['sample-theme.zip', 'sample-block.zip', 'sample-app.zip'] as $file) {
        $zip = new ZipArchive;
        expect($zip->open(public_path('developer-samples/'.$file)))->toBeTrue();
        expect($zip->numFiles)->toBeGreaterThanOrEqual(2);
        $zip->close();
    }
});

test('the sample theme passes the same checker an upload goes through', function () {
    $work = App\Packages\ThemeZip::workspace();

    try {
        $project = App\Packages\ThemeZip::extract(public_path('developer-samples/sample-theme.zip'), $work);

        expect(Illuminate\Support\Facades\Artisan::call('themes:build-html', ['dir' => $project]))->toBe(0);
    } finally {
        App\Packages\ThemeZip::cleanup($work);
    }
});

test('the sample block and the sample app manifest are valid', function () {
    $zip = new ZipArchive;
    $zip->open(public_path('developer-samples/sample-block.zip'));
    $block = json_decode($zip->getFromName('sample-block/offer-banner.json'), true);
    $zip->close();

    expect(fn () => App\Packages\BlockManifest::validate($block))->not->toThrow(App\Packages\InvalidPackage::class);

    $zip->open(public_path('developer-samples/sample-app.zip'));
    $app = json_decode($zip->getFromName('sample-app/app.json'), true);
    $zip->close();

    expect(fn () => App\Platform\Apps\AppManifest::validate($app))->not->toThrow(App\Packages\InvalidPackage::class);
});

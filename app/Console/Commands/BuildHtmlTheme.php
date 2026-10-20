<?php

namespace App\Console\Commands;

use App\Models\Publisher;
use App\Packages\HtmlThemeBuilder;
use App\Packages\InvalidPackage;
use App\Packages\PackageRegistry;
use App\Packages\ThemeManifest;
use Illuminate\Console\Command;

class BuildHtmlTheme extends Command
{
    protected $signature = 'themes:build-html {dir : A theme project folder (theme.json, blocks/, assets/)} {--publish : Publish it as a first-party theme}';

    protected $description = 'Check a theme written in HTML and CSS and, with --publish, add it to the platform';

    public function handle(HtmlThemeBuilder $builder, PackageRegistry $registry): int
    {
        $dir = rtrim((string) $this->argument('dir'), '/\\');

        try {
            $manifest = $builder->build($dir);
            $clean = ThemeManifest::validate($manifest);
        } catch (InvalidPackage $e) {
            $this->error('Not valid:');
            array_map(fn ($line) => $this->line("  - $line"), $e->errors);

            return self::FAILURE;
        }

        foreach (array_unique($builder->warnings) as $warning) {
            $this->warn($warning);
        }

        $bytes = strlen((string) json_encode($clean));
        $this->info(sprintf('%s %s is valid: %d blocks, %d files, %s KB.', $clean['id'], $clean['version'], count($clean['blocks'] ?? []), count($builder->assets), number_format($bytes / 1000)));

        if (! $this->option('publish')) {
            return self::SUCCESS;
        }

        $copied = $builder->publishAssets($dir, $clean['id'], $clean['version']);
        $registry->publish(Publisher::firstParty(), $manifest, ['source' => 'html']);
        $this->info("Published with $copied asset(s). Run php artisan packages:sync is not needed for this theme.");

        return self::SUCCESS;
    }
}

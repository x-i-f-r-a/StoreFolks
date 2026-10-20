<?php

namespace App\Console\Commands;

use App\Packages\FirstPartyBlocks;
use App\Packages\FirstPartyHtmlThemes;
use App\Packages\FirstPartyThemes;
use App\Platform\Apps\FirstPartyApps;
use Illuminate\Console\Command;

class SyncPackages extends Command
{
    protected $signature = 'packages:sync';

    protected $description = 'Publish the platform themes and apps as packages. Run after changing a theme design or an app.json; unchanged ones are left alone.';

    public function handle(FirstPartyThemes $themes, FirstPartyBlocks $blocks, FirstPartyHtmlThemes $htmlThemes, FirstPartyApps $apps): int
    {
        $changed = [...$themes->sync(), ...$blocks->sync(), ...$htmlThemes->sync(), ...$apps->sync()];

        $this->info($changed === [] ? 'Everything is up to date.' : 'Published: '.implode(', ', $changed));

        return self::SUCCESS;
    }
}

<?php

namespace App\Console\Commands;

use App\Models\Domain;
use App\Models\Store;
use App\Support\Hosts;
use Illuminate\Console\Command;

/**
 * Local development helper. Herd (nginx and its certificate) already serves
 * every *.your-app.test address, but Windows has no wildcard DNS, so each store
 * address must be listed in the hosts file once. This command does that.
 */
class LocalHosts extends Command
{
    protected $signature = 'storefolks:hosts {--print : Only print the lines instead of changing the hosts file}';

    protected $description = 'Make every store address (slug.test-domain and custom domains) resolve on this computer';

    public function handle(): int
    {
        if (app()->isProduction()) {
            $this->error('This is a local development helper and does nothing in production.');

            return self::FAILURE;
        }

        $wanted = $this->wantedHosts();
        $file = PHP_OS_FAMILY === 'Windows' ? getenv('SystemRoot').'\\System32\\drivers\\etc\\hosts' : '/etc/hosts';
        $present = $this->presentHosts($file);
        $missing = array_values(array_diff($wanted, $present));

        if ($missing === []) {
            $this->info('Every store address already resolves. Nothing to do.');

            return self::SUCCESS;
        }

        $lines = array_map(fn ($h) => "127.0.0.1 {$h}", $missing);

        if ($this->option('print')) {
            $this->line(implode(PHP_EOL, $lines));

            return self::SUCCESS;
        }

        $this->line('Adding to the hosts file:');
        array_map(fn ($l) => $this->line("  {$l}"), $lines);

        if ($this->append($file, $lines)) {
            $this->info('Done. Open your store address in the browser.');

            return self::SUCCESS;
        }

        return PHP_OS_FAMILY === 'Windows' ? $this->elevate($file, $lines) : $this->manual($lines);
    }

    /** @return array<int, string> */
    private function wantedHosts(): array
    {
        $hosts = Store::query()->whereNotNull('onboarded_at')->pluck('slug')
            ->map(fn ($slug) => $slug.'.'.Hosts::storeDomain())->all();

        // Custom domains are resolved by real DNS in production; locally they need an entry too.
        return array_values(array_unique(array_merge($hosts, Domain::query()->pluck('hostname')->all())));
    }

    /** @return array<int, string> */
    private function presentHosts(string $file): array
    {
        $present = [];

        foreach (@file($file, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
            $line = trim(preg_replace('/#.*/', '', $line));

            if ($line !== '') {
                $parts = preg_split('/\s+/', $line);
                array_shift($parts);
                $present = array_merge($present, array_map('strtolower', $parts));
            }
        }

        return $present;
    }

    /** @param array<int, string> $lines */
    private function append(string $file, array $lines): bool
    {
        if (! is_writable($file)) {
            return false;
        }

        return @file_put_contents($file, PHP_EOL.implode(PHP_EOL, $lines).PHP_EOL, FILE_APPEND) !== false;
    }

    /**
     * Windows: relaunch PowerShell as administrator (one UAC prompt) to append the lines.
     *
     * @param  array<int, string>  $lines
     */
    private function elevate(string $file, array $lines): int
    {
        $this->warn('Windows needs administrator rights for this. Approve the prompt that appears.');

        $script = sys_get_temp_dir().DIRECTORY_SEPARATOR.'storefolks-hosts.ps1';
        $quoted = implode(',', array_map(fn ($l) => "'".$l."'", $lines));
        file_put_contents($script, "Add-Content -Path '{$file}' -Value @({$quoted}) -Encoding ASCII\nipconfig /flushdns | Out-Null\n");

        $cmd = 'powershell -NoProfile -Command "Start-Process powershell -Verb RunAs -Wait -ArgumentList \'-NoProfile -ExecutionPolicy Bypass -File \"'.$script.'\"\'"';
        exec($cmd, $output, $code);
        @unlink($script);

        $remaining = array_diff($this->wantedHosts(), $this->presentHosts($file));

        if ($remaining === []) {
            $this->info('Done. Open your store address in the browser.');

            return self::SUCCESS;
        }

        $this->error('The hosts file was not changed. Run this in a terminal opened as administrator, or add these lines yourself:');

        return $this->manual($lines);
    }

    /** @param array<int, string> $lines */
    private function manual(array $lines): int
    {
        $this->line(implode(PHP_EOL, $lines));
        $this->line(PHP_OS_FAMILY === 'Windows' ? 'File: C:\\Windows\\System32\\drivers\\etc\\hosts' : 'File: /etc/hosts (use sudo)');

        return self::FAILURE;
    }
}

<?php

namespace App\Packages;

use Illuminate\Support\Facades\File;

/**
 * Unpacks a developer's theme zip into a fresh temporary folder, refusing anything that could escape it or
 * blow up in size. What is inside is judged later by HtmlThemeBuilder and the manifest validators; this only
 * makes sure that opening the zip is itself harmless: no paths outside the folder, no links, no zip bombs.
 */
class ThemeZip
{
    public const MAX_FILES = 1500;

    public const MAX_UNPACKED_BYTES = 60_000_000;

    public const MAX_RATIO = 100;

    /** A folder name to unpack into, under the system temp folder. */
    public static function workspace(): string
    {
        $dir = sys_get_temp_dir().'/sf-theme-'.bin2hex(random_bytes(8));
        mkdir($dir, 0700, true);

        return $dir;
    }

    /**
     * @return string The project folder (the one holding theme.json), inside $into.
     *
     * @throws InvalidPackage
     */
    public static function extract(string $zipPath, string $into): string
    {
        $zip = new \ZipArchive;

        if ($zip->open($zipPath) !== true) {
            throw new InvalidPackage(['That file is not a readable zip.']);
        }

        try {
            if ($zip->numFiles < 1 || $zip->numFiles > self::MAX_FILES) {
                throw new InvalidPackage(['The zip must hold between 1 and '.self::MAX_FILES.' files.']);
            }

            $total = 0;
            $names = [];

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                $name = str_replace('\\', '/', (string) $stat['name']);

                // Symbolic links carry a unix mode of 0120000 in the upper half of the external attributes.
                $zip->getExternalAttributesIndex($i, $opsys, $attr);

                if ($opsys === \ZipArchive::OPSYS_UNIX && (($attr >> 16) & 0170000) === 0120000) {
                    throw new InvalidPackage(["$name is a link. Links are not allowed in a theme zip."]);
                }

                if (str_starts_with($name, '/') || preg_match('~(^|/)\.\.(/|$)~', $name) || preg_match('~^[A-Za-z]:~', $name) || str_contains($name, "\0")) {
                    throw new InvalidPackage(["$name is not an allowed path."]);
                }

                if (str_ends_with($name, '/') || str_starts_with(basename($name), '.') || str_starts_with($name, '__MACOSX/')) {
                    continue;
                }

                $total += (int) $stat['size'];

                if ($total > self::MAX_UNPACKED_BYTES || ($stat['comp_size'] > 0 && $stat['size'] / $stat['comp_size'] > self::MAX_RATIO && $stat['size'] > 1_000_000)) {
                    throw new InvalidPackage(['The zip unpacks to more than '.(self::MAX_UNPACKED_BYTES / 1_000_000).' MB, or is packed suspiciously tight.']);
                }

                $names[$i] = $name;
            }

            foreach ($names as $i => $name) {
                $target = "$into/$name";
                File::ensureDirectoryExists(dirname($target), 0700);
                $in = $zip->getStream($zip->getNameIndex($i));

                if (! $in) {
                    continue;
                }

                $out = fopen($target, 'wb');
                $written = 0;

                // Count what is really written, whatever the zip claims.
                while (! feof($in)) {
                    $chunk = (string) fread($in, 65536);
                    $written += strlen($chunk);

                    if ($written > self::MAX_UNPACKED_BYTES) {
                        fclose($out);
                        throw new InvalidPackage(['The zip unpacks to more than '.(self::MAX_UNPACKED_BYTES / 1_000_000).' MB.']);
                    }

                    fwrite($out, $chunk);
                }

                fclose($in);
                fclose($out);
            }
        } finally {
            $zip->close();
        }

        // The project is either at the top or inside one folder (how most zip tools pack a folder).
        if (is_file("$into/theme.json")) {
            return $into;
        }

        foreach (glob("$into/*", GLOB_ONLYDIR) ?: [] as $dir) {
            if (is_file("$dir/theme.json")) {
                return $dir;
            }
        }

        throw new InvalidPackage(['theme.json was not found in the zip. Put it at the top, next to the blocks and assets folders.']);
    }

    public static function cleanup(string $dir): void
    {
        File::deleteDirectory($dir);
    }
}

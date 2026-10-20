<?php

namespace App\Services\Csv;

use Illuminate\Support\Str;
use RuntimeException;

/**
 * Minimal, dependency-free CSV reader. Header names are normalised so
 * "Variant Price", "variant_price" and "VARIANT PRICE" all become "variantprice".
 */
class CsvReader
{
    public const MAX_ROWS = 5000;

    /**
     * @return array<int, array<string, string>> Rows keyed by normalised header, 1-based line numbers as keys.
     */
    public static function read(string $path): array
    {
        $handle = fopen($path, 'r');

        if ($handle === false) {
            throw new RuntimeException('The file could not be opened.');
        }

        $firstLine = fgets($handle);
        $delimiter = static::detectDelimiter((string) $firstLine);
        rewind($handle);

        // Drop a UTF-8 byte order mark, which Excel adds.
        if (fread($handle, 3) !== "\xEF\xBB\xBF") {
            rewind($handle);
        }

        $header = fgetcsv($handle, 0, $delimiter);

        if (! $header || count(array_filter($header, fn ($h) => trim((string) $h) !== '')) === 0) {
            fclose($handle);
            throw new RuntimeException('The file has no header row.');
        }

        $keys = array_map(fn ($h) => static::normalise((string) $h), $header);
        $rows = [];
        $line = 1;

        while (($cells = fgetcsv($handle, 0, $delimiter)) !== false) {
            $line++;

            if ($cells === [null] || count(array_filter($cells, fn ($c) => trim((string) $c) !== '')) === 0) {
                continue;
            }

            if (count($rows) >= static::MAX_ROWS) {
                fclose($handle);
                throw new RuntimeException('The file has more than '.static::MAX_ROWS.' rows. Split it into smaller files.');
            }

            $row = [];

            foreach ($keys as $i => $key) {
                if ($key !== '' && ! isset($row[$key])) {
                    $row[$key] = trim((string) ($cells[$i] ?? ''));
                }
            }

            $rows[$line] = $row;
        }

        fclose($handle);

        return $rows;
    }

    public static function normalise(string $header): string
    {
        return Str::of($header)->lower()->replaceMatches('/[^a-z0-9]+/', '')->toString();
    }

    private static function detectDelimiter(string $line): string
    {
        $best = ',';
        $max = 0;

        foreach ([',', ';', "\t"] as $d) {
            $count = substr_count($line, $d);

            if ($count > $max) {
                $max = $count;
                $best = $d;
            }
        }

        return $best;
    }

    /**
     * First non-empty value among the given header keys.
     *
     * @param  array<string, string>  $row
     */
    public static function pick(array $row, string ...$keys): string
    {
        foreach ($keys as $key) {
            if (($row[$key] ?? '') !== '') {
                return $row[$key];
            }
        }

        return '';
    }
}

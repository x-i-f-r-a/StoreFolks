<?php

namespace App\Services\Csv;

use Symfony\Component\HttpFoundation\StreamedResponse;

class CsvWriter
{
    /**
     * Stream a CSV download. Rows come from a generator so large stores do not
     * load everything into memory.
     *
     * @param  array<int, string>  $headers
     * @param  iterable<int, array<int, scalar|null>>  $rows
     */
    public static function download(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM so Excel reads UTF-8 (₹, regional names) correctly
            fputcsv($out, $headers);

            foreach ($rows as $row) {
                fputcsv($out, array_map([static::class, 'cell'], $row));
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Neutralise spreadsheet formula injection: a text cell that starts with
     * = + - @ is prefixed with an apostrophe.
     */
    public static function cell(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_bool($value)) {
            return $value ? 'TRUE' : 'FALSE';
        }

        $text = (string) $value;

        if ($text !== '' && ! is_numeric($text) && preg_match('/^[=+\-@\t\r]/', $text)) {
            return "'".$text;
        }

        return $text;
    }

    /** Paise to a plain decimal string for spreadsheets: 12050 -> "120.50". */
    public static function money(?int $paise): string
    {
        return $paise === null ? '' : number_format($paise / 100, 2, '.', '');
    }
}

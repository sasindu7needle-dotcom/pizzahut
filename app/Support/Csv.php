<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Streams a CSV that opens cleanly in Excel (UTF-8 BOM) without loading
 * everything into memory.
 */
class Csv
{
    /**
     * @param  array<int, string>  $headers
     * @param  callable(callable(array): void): void  $rows  receives a writer for each row
     */
    public static function download(string $filename, array $headers, callable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers, escape: '');

            $rows(function (array $row) use ($out) {
                fputcsv($out, array_map([self::class, 'cell'], $row), escape: '');
            });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Player names/cities are typed by the public: neutralise anything a
     * spreadsheet would run as a formula (CSV injection).
     */
    public static function cell(mixed $value): string
    {
        $value = is_bool($value) ? ($value ? 'yes' : 'no') : (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}

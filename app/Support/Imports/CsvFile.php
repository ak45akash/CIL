<?php

namespace App\Support\Imports;

use RuntimeException;

/**
 * Reads a CSV exported from Excel / Google Sheets: handles a UTF-8 BOM,
 * Windows-1252 text, comma or semicolon delimiters and blank lines.
 */
final class CsvFile
{
    /** @return array{headers: list<string>, rows: list<array<string, string>>} rows keyed by header; row numbers start at 2 */
    public static function read(string $path, int $maxRows): array
    {
        $raw = (string) file_get_contents($path);
        $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw);

        if (! mb_check_encoding($raw, 'UTF-8')) {
            $raw = mb_convert_encoding($raw, 'UTF-8', 'Windows-1252');
        }

        $firstLine = strtok($raw, "\r\n") ?: '';
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $raw);
        rewind($handle);

        $headers = fgetcsv($handle, null, $delimiter, '"', '');
        if (! $headers || count(array_filter($headers, fn ($h) => trim((string) $h) !== '')) === 0) {
            throw new RuntimeException('The file is empty or has no header row.');
        }

        $headers = array_map(fn ($h) => strtolower(trim((string) $h)), $headers);

        if (count($headers) !== count(array_unique(array_filter($headers)))) {
            throw new RuntimeException('Some column headings appear more than once. Each column name must be unique.');
        }

        $rows = [];
        $line = 1;
        while (($values = fgetcsv($handle, null, $delimiter, '"', '')) !== false) {
            $line++;
            if ($values === [null] || count(array_filter($values, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }
            if (count($rows) >= $maxRows) {
                throw new RuntimeException("The file has more than {$maxRows} rows. Split it into smaller files.");
            }

            $values = array_pad(array_slice($values, 0, count($headers)), count($headers), '');
            $rows[$line] = array_map(fn ($v) => trim((string) $v), array_combine($headers, $values));
        }

        fclose($handle);

        return ['headers' => $headers, 'rows' => $rows];
    }

    /** Build a CSV string. Cells that a spreadsheet could run as a formula are neutralised. */
    public static function write(array $headers, iterable $rows): string
    {
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, "\xEF\xBB\xBF"); // so Excel opens it as UTF-8
        fputcsv($handle, $headers, ',', '"', '');

        foreach ($rows as $row) {
            fputcsv($handle, array_map(fn ($cell) => self::safeCell((string) $cell), array_values($row)), ',', '"', '');
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return (string) $csv;
    }

    public static function safeCell(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) && ! is_numeric($value) ? "'".$value : $value;
    }
}

<?php

namespace App\Support\Crm;

use App\Models\Crm\Lead;
use App\Models\User;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use RuntimeException;

/**
 * Imports leads from an Excel (.xlsx) or CSV sheet.
 *
 * Expected columns (header row, any order, common spellings accepted):
 * Firm name | Phone | Email (optional) | City | State
 *
 * A row whose phone number already exists (in the sheet or in the system)
 * is skipped as a duplicate; a row without a firm name or a usable phone
 * number is skipped as invalid. Nothing is overwritten.
 */
class LeadImporter
{
    /** Header spellings => lead field. */
    private const HEADERS = [
        'firm_name' => ['firm name', 'firm', 'company name', 'company', 'business name', 'business', 'name', 'shop name', 'shop'],
        'phone' => ['phone', 'phone number', 'mobile', 'mobile number', 'contact', 'contact number', 'number', 'whatsapp', 'whatsapp number'],
        'email' => ['email', 'e-mail', 'email id', 'mail'],
        'city' => ['city', 'town'],
        'state' => ['state'],
    ];

    /**
     * @return array{imported: int, duplicates: int, invalid: int, messages: list<string>}
     */
    public function import(string $path, string $extension, User $actor): array
    {
        $rows = $this->readRows($path, strtolower($extension));

        if ($rows === []) {
            throw new RuntimeException('The sheet is empty.');
        }

        $columns = $this->mapHeaders($rows[0]);

        if (! isset($columns['phone'])) {
            throw new RuntimeException('No phone column found. The sheet needs a header row with: Firm name, Phone, Email, City, State.');
        }

        $result = ['imported' => 0, 'duplicates' => 0, 'invalid' => 0, 'messages' => []];
        $seenInSheet = [];

        foreach (array_slice($rows, 1) as $index => $row) {
            $rowNumber = $index + 2;
            $value = fn (string $field): string => isset($columns[$field])
                ? trim((string) ($row[$columns[$field]] ?? ''))
                : '';

            $firm = $value('firm_name');
            $phone = $value('phone');
            $normalized = Lead::normalizePhone($phone);

            if ($firm === '' && $phone === '') {
                continue; // blank row at the end of the sheet
            }

            if ($firm === '' || strlen($normalized) < 7) {
                $result['invalid']++;
                $result['messages'][] = "Row {$rowNumber}: skipped — firm name and a valid phone number are required.";

                continue;
            }

            if (isset($seenInSheet[$normalized])
                || Lead::withTrashed()->where('phone_normalized', $normalized)->exists()) {
                $result['duplicates']++;
                $result['messages'][] = "Row {$rowNumber}: {$firm} ({$phone}) skipped — this phone number is already in the leads.";

                continue;
            }

            $email = $value('email');

            Lead::create([
                'firm_name' => $firm,
                'phone' => $phone,
                'email' => filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null,
                'city' => $value('city') ?: null,
                'state' => $value('state') ?: null,
                'source' => 'excel_list',
                'assigned_to' => $actor->id,
                'created_by' => $actor->id,
            ]);

            $seenInSheet[$normalized] = true;
            $result['imported']++;
        }

        return $result;
    }

    /** @return list<list<string>> */
    private function readRows(string $path, string $extension): array
    {
        $reader = match ($extension) {
            'xlsx' => new XlsxReader,
            'csv', 'txt' => new CsvReader,
            default => throw new RuntimeException('Please upload an Excel (.xlsx) or CSV file.'),
        };

        $reader->open($path);

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                $rows = [];
                foreach ($sheet->getRowIterator() as $row) {
                    $rows[] = array_map(
                        fn ($cell) => $cell === null ? '' : (is_float($cell) && floor($cell) === $cell ? (string) (int) $cell : (string) $cell),
                        $row->toArray(),
                    );
                }

                return $rows;
            }
        } finally {
            $reader->close();
        }

        return [];
    }

    /**
     * @param  list<string>  $headerRow
     * @return array<string, int> field => column index
     */
    private function mapHeaders(array $headerRow): array
    {
        $columns = [];

        foreach ($headerRow as $index => $header) {
            $normalized = trim(preg_replace('/[^a-z ]+/', ' ', strtolower((string) $header)) ?? '');
            $normalized = trim(preg_replace('/\s+/', ' ', $normalized) ?? '');

            foreach (self::HEADERS as $field => $spellings) {
                if (! isset($columns[$field]) && in_array($normalized, $spellings, true)) {
                    $columns[$field] = $index;
                }
            }
        }

        return $columns;
    }
}

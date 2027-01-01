<?php

namespace App\Support\Certificates;

use App\Actions\Certificates\CertificateManager;
use App\Enums\CertificateStatus;
use App\Enums\MediaKind;
use App\Exceptions\CertificateCodeException;
use App\Models\Certificates\Certificate;
use App\Models\Certificates\CertificateField;
use App\Models\Imports\ImportRun;
use App\Models\Media\MediaFile;
use App\Models\User;
use App\Support\Imports\CsvFile;
use App\Support\Imports\RowException;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

/**
 * Bulk certificate import: check (preview) first, then commit.
 *
 * - Rows are matched to existing certificates by code or reference.
 * - Create mode (default) skips rows that already exist, so re-running a
 *   partly imported file never creates duplicates.
 * - Update mode changes existing records; empty cells leave values unchanged.
 * - Files are never in the CSV: report_file / image_file name a media-library
 *   file by its exact file name or media ID.
 */
class CertificateImporter
{
    public const CORE_COLUMNS = ['code', 'reference', 'issue_date', 'status', 'report_file', 'image_file', 'report_public', 'internal_notes'];

    public function __construct(private CertificateManager $manager) {}

    /* Template & guide */

    public function templateHeaders(): array
    {
        return [...self::CORE_COLUMNS, ...CertificateField::activeFields()->pluck('key')->all()];
    }

    public function templateCsv(): string
    {
        $sample = [
            'code' => now()->format('Ymd').'01',
            'reference' => 'JOB-1001',
            'issue_date' => now()->format('Y-m-d'),
            'status' => 'draft',
            'report_file' => 'JOB-1001.pdf',
            'image_file' => '',
            'report_public' => 'yes',
            'internal_notes' => 'Sample row: delete before importing',
        ];
        $examples = ['article' => 'Ring', 'metal' => 'Gold', 'karat' => '18', 'gross_weight' => '4.300', 'carat_weight' => '0.85', 'shape' => 'Round', 'color' => 'I - J', 'clarity' => 'SI'];

        foreach (CertificateField::activeFields() as $field) {
            $sample[$field->key] = $examples[$field->key] ?? '';
        }

        return CsvFile::write($this->templateHeaders(), [array_map(fn ($h) => $sample[$h] ?? '', $this->templateHeaders())]);
    }

    /** @return list<array{column: string, required: string, description: string}> */
    public function guide(): array
    {
        $guide = [
            ['code', 'For new certificates', 'The ID exactly as in the file name, in any format (usually YYYYMMDDNN, e.g. 2026082219). Codes are never generated or renamed by the website; a new certificate without a code is refused.'],
            ['reference', 'One of code / reference', 'Your own job or reference number. Lets a later import find and update the same record.'],
            ['issue_date', 'No', 'YYYY-MM-DD or DD/MM/YYYY. For a YYYYMMDDNN code it must match the date in the code; for any other ID it is kept as the issue date.'],
            ['status', 'No', '“draft” (default) or “published”. Publishing needs publish permission.'],
            ['report_file', 'No', 'Exact file name (e.g. JOB-1001.pdf) or media ID of a PDF/image already in the media library. Upload files first with “Upload report files”.'],
            ['image_file', 'No', 'Exact file name or media ID of an item photo in the media library.'],
            ['report_public', 'No', '“yes” (default) or “no”: whether visitors may open the report file once published.'],
            ['internal_notes', 'No', 'Staff-only notes.'],
        ];

        foreach (CertificateField::activeFields() as $field) {
            $guide[] = [
                $field->key,
                'No',
                $field->label.' ('.strtolower(CertificateField::TYPES[$field->type]).($field->unit ? ", in {$field->unit}" : '').'). '.($field->is_public ? 'Shown to the public.' : 'Staff only.'),
            ];
        }

        return array_map(fn ($g) => ['column' => $g[0], 'required' => $g[1], 'description' => $g[2]], $guide);
    }

    /* Check & import */

    public function check(ImportRun $run): ImportRun
    {
        return $this->process($run, commit: false);
    }

    public function import(ImportRun $run): ImportRun
    {
        if ($run->status !== 'previewed') {
            throw new RuntimeException('This import has already been run.');
        }

        return $this->process($run, commit: true);
    }

    private function process(ImportRun $run, bool $commit): ImportRun
    {
        $user = $run->user;
        $results = [];
        $counts = ['create' => 0, 'update' => 0, 'skip' => 0, 'error' => 0];

        try {
            $csv = CsvFile::read(Storage::disk('local')->path($run->stored_path), config('certificates.import_max_rows'));
        } catch (RuntimeException $e) {
            $run->forceFill(['status' => 'failed', 'row_results' => [['row' => 1, 'outcome' => 'error', 'label' => 'File', 'messages' => [$e->getMessage()]]], 'failed_count' => 1, 'finished_at' => now()])->save();

            return $run;
        }

        $fieldKeys = CertificateField::all()->pluck('key')->all();
        $known = [...self::CORE_COLUMNS, ...$fieldKeys];
        $unknown = array_values(array_diff(array_filter($csv['headers']), $known));

        if (! in_array('code', $csv['headers'], true) && ! in_array('reference', $csv['headers'], true)) {
            $run->forceFill(['status' => 'failed', 'row_results' => [['row' => 1, 'outcome' => 'error', 'label' => 'Header', 'messages' => ['The file needs a “code” or “reference” column. Download the template to see the expected columns.']]], 'failed_count' => 1, 'finished_at' => now()])->save();

            return $run;
        }

        $seen = [];

        foreach ($csv['rows'] as $line => $row) {
            $label = ($row['code'] ?? '') !== '' ? $row['code'] : (($row['reference'] ?? '') !== '' ? $row['reference'] : '—');
            $messages = [];

            // Duplicates inside the same file.
            foreach (['code', 'reference'] as $key) {
                $value = $row[$key] ?? '';
                if ($value !== '') {
                    if (isset($seen[$key][$value])) {
                        $messages[] = "The same {$key} appears on row {$seen[$key][$value]}.";
                    }
                    $seen[$key][$value] ??= $line;
                }
            }

            $outcome = 'error';

            if ($messages === []) {
                try {
                    [$outcome, $detail] = $this->handleRow($row, $run, $user, $commit);
                    $messages = $detail ? [$detail] : [];
                    if ($outcome === 'create' && $commit) {
                        $label = $detail ?: $label;
                    }
                } catch (ValidationException $e) {
                    $messages = $e->validator->errors()->all();
                } catch (CertificateCodeException|AuthorizationException|RowException $e) {
                    $messages = [$e->getMessage() ?: 'You do not have permission for this change.'];
                } catch (Throwable $e) {
                    report($e);
                    $messages = ['Unexpected error on this row. It was not imported.'];
                }
            }

            $counts[$outcome]++;
            $results[] = ['row' => $line, 'outcome' => $outcome, 'label' => $label, 'messages' => $messages];
        }

        if ($unknown) {
            array_unshift($results, ['row' => 1, 'outcome' => 'note', 'label' => 'Header', 'messages' => ['Ignored unknown column(s): '.implode(', ', $unknown).'.']]);
        }

        $run->forceFill([
            'status' => $commit ? 'completed' : 'previewed',
            'total_rows' => count($csv['rows']),
            'created_count' => $counts['create'],
            'updated_count' => $counts['update'],
            'skipped_count' => $counts['skip'],
            'failed_count' => $counts['error'],
            'row_results' => $results,
            'finished_at' => $commit ? now() : null,
        ])->save();

        if ($commit) {
            activity('certificates')->causedBy($user)->event('imported')
                ->withProperties(['import_run' => $run->id, 'file' => $run->original_filename] + $counts)
                ->log("CSV import #{$run->id}: {$counts['create']} created, {$counts['update']} updated, {$counts['skip']} skipped, {$counts['error']} failed");
        }

        return $run;
    }

    /** @return array{0: string, 1: ?string} outcome (create|update|skip|error) and a note */
    private function handleRow(array $row, ImportRun $run, User $user, bool $commit): array
    {
        $code = $row['code'] ?? '';
        $reference = $row['reference'] ?? '';

        if ($code === '' && $reference === '') {
            throw new RowException('Add a code or a reference, so that importing the file again cannot create duplicates.');
        }

        if ($code !== '') {
            CertificateCode::validateName($code);
        }

        $issueDate = $this->parseDate($row['issue_date'] ?? '');

        $byCode = $code !== '' ? Certificate::withTrashed()->where('code', $code)->first() : null;
        $byReference = $reference !== '' ? Certificate::withTrashed()->where('reference', $reference)->first() : null;

        if ($byCode && $byReference && ! $byCode->is($byReference)) {
            throw new RowException("Code {$code} and reference {$reference} belong to two different certificates.");
        }

        $existing = $byCode ?? $byReference;
        $data = $this->rowData($row);
        $status = strtolower($row['status'] ?? '') ?: null;

        if ($status !== null && ! in_array($status, ['draft', 'published'], true)) {
            throw new RowException('Status must be “draft” or “published”.');
        }

        if ($existing) {
            if ($existing->trashed()) {
                throw new RowException("Certificate {$existing->code} was deleted. Restore it in the admin first.");
            }

            if ($run->mode !== 'update') {
                return ['skip', "Already exists as {$existing->code}; skipped (choose “update existing” to change it)."];
            }

            if ($code !== '' && $existing->code !== $code) {
                throw new RowException("Reference {$reference} belongs to {$existing->code}, not {$code}. Codes are changed in the admin, not by import.");
            }

            if ($issueDate && ! $issueDate->isSameDay($existing->issue_date)) {
                throw new RowException('issue_date does not match the existing certificate.');
            }

            $this->authorizeStatus($user, $existing, $status);

            if (! $user->can('update', $existing)) {
                throw new RowException("You cannot change certificate {$existing->code}.");
            }

            $this->manager->clean($data, $existing); // validate before committing

            if ($commit) {
                DB::transaction(function () use ($user, $existing, $data, $status) {
                    $this->manager->update($user, $existing, $data);
                    $this->applyStatus($user, $existing->fresh(), $status);
                });
            }

            return ['update', null];
        }

        if ($code === '') {
            throw new RowException('New certificates need their code (the file name is the ID, in any format). Codes are never generated or renamed by the website.');
        }

        if ($code !== '' && CertificateCode::isTaken($code)) {
            throw new RowException("The code {$code} is already used (possibly as an old code of another certificate).");
        }

        if ($code !== '' && $issueDate && CertificateCode::isValid($code) && ! $issueDate->isSameDay(CertificateCode::parse($code)['date'])) {
            throw new RowException("issue_date {$issueDate->format('Y-m-d')} does not match the date in code {$code}.");
        }

        if (! $user->can('create', Certificate::class)) {
            throw new RowException('You do not have permission to create certificates.');
        }

        $this->authorizeStatus($user, null, $status);
        $this->manager->clean($data); // validate

        if (! $commit) {
            return ['create', null];
        }

        $certificate = DB::transaction(function () use ($user, $data, $issueDate, $code, $run, $status) {
            $certificate = $this->manager->create($user, $data, $issueDate, $code, $run->id);
            $this->applyStatus($user, $certificate, $status);

            return $certificate;
        });

        return ['create', $certificate->code];
    }

    private function rowData(array $row): array
    {
        $data = ['details' => []];

        foreach (CertificateField::all() as $field) {
            if (($row[$field->key] ?? '') !== '') {
                $data['details'][$field->key] = $row[$field->key];
            }
        }

        foreach (['reference', 'internal_notes'] as $key) {
            if (($row[$key] ?? '') !== '') {
                $data[$key] = $row[$key];
            }
        }

        if (($row['report_public'] ?? '') !== '') {
            $value = strtolower($row['report_public']);
            if (! in_array($value, ['yes', 'no', 'y', 'n', 'true', 'false', '1', '0'], true)) {
                throw new RowException('report_public must be “yes” or “no”.');
            }
            $data['report_public'] = in_array($value, ['yes', 'y', 'true', '1'], true);
        }

        foreach (['report_file' => ['report_media_id', [MediaKind::Pdf, MediaKind::Image]], 'image_file' => ['image_media_id', [MediaKind::Image]]] as $column => [$attribute, $kinds]) {
            if (($row[$column] ?? '') !== '') {
                $data[$attribute] = $this->findMedia($row[$column], $kinds, $column)->id;
            }
        }

        return $data;
    }

    /** @param list<MediaKind> $kinds */
    private function findMedia(string $value, array $kinds, string $column): MediaFile
    {
        $query = MediaFile::query()->whereIn('kind', array_map(fn ($k) => $k->value, $kinds));
        $matches = preg_match('/^[0-9a-f-]{36}$/i', $value)
            ? $query->where('uuid', $value)->get()
            : $query->where('original_filename', $value)->get();

        return match ($matches->count()) {
            1 => $matches->first(),
            0 => throw new RowException("{$column}: no ".implode('/', array_map(fn ($k) => $k->label(), $kinds))." called “{$value}” in the media library. Upload it first (file names must match exactly)."),
            default => throw new RowException("{$column}: {$matches->count()} files are called “{$value}”. Use the media ID from the media library instead."),
        };
    }

    private function parseDate(string $value): ?CarbonImmutable
    {
        if ($value === '') {
            return null;
        }

        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'd.m.Y'] as $format) {
            try {
                $date = CarbonImmutable::createFromFormat('!'.$format, $value);
            } catch (\Throwable) {
                continue;
            }
            if ($date && $date->format($format) === $value) {
                return $date;
            }
        }

        throw new RowException("issue_date “{$value}” is not a valid date. Use YYYY-MM-DD or DD/MM/YYYY.");
    }

    private function authorizeStatus(User $user, ?Certificate $certificate, ?string $status): void
    {
        if ($status === 'published' && ! $user->can('certificates.publish')) {
            throw new RowException('You do not have permission to publish certificates; use status “draft”.');
        }
    }

    private function applyStatus(User $user, Certificate $certificate, ?string $status): void
    {
        if ($status === 'published' && $certificate->status !== CertificateStatus::Published) {
            $this->manager->publish($user, $certificate);
        } elseif ($status === 'draft' && $certificate->status === CertificateStatus::Published) {
            $this->manager->unpublish($user, $certificate);
        }
    }

    /** CSV of rows that failed, with the reason, for fixing and re-importing. */
    public function errorCsv(ImportRun $run): string
    {
        $failed = collect($run->row_results ?? [])->where('outcome', 'error')->keyBy('row');

        try {
            $csv = CsvFile::read(Storage::disk('local')->path($run->stored_path), PHP_INT_MAX);
        } catch (RuntimeException) {
            return CsvFile::write(['row', 'error'], $failed->map(fn ($r) => [$r['row'], implode(' ', $r['messages'])])->all());
        }

        $rows = [];
        foreach ($csv['rows'] as $line => $row) {
            if ($failed->has($line)) {
                $rows[] = [...array_values($row), implode(' ', $failed[$line]['messages'])];
            }
        }

        return CsvFile::write([...$csv['headers'], 'import_error'], $rows);
    }
}

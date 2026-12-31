<?php

namespace App\Support\Videography;

use App\Actions\Videography\VideographyManager;
use App\Enums\MediaKind;
use App\Enums\VideographyStatus;
use App\Exceptions\VideoCodeException;
use App\Models\Imports\ImportRun;
use App\Models\Media\MediaFile;
use App\Models\User;
use App\Models\Videography\VideographyField;
use App\Models\Videography\VideographyItem;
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
 * Bulk videography import (spec section 7): check first, then import.
 * Rows match existing videos by video_code or video_id. Create mode skips
 * existing rows (re-runs are safe); update mode changes them and leaves
 * blank cells untouched. Video files are never in the CSV: video_file /
 * poster_file name a media-library file by exact file name or media ID.
 */
class VideographyImporter
{
    public const CORE_COLUMNS = ['video_code', 'video_id', 'code_date', 'status', 'video_file', 'poster_file', 'title', 'description', 'terms', 'hide_fields', 'internal_notes'];

    public function __construct(private VideographyManager $manager) {}

    public function templateHeaders(): array
    {
        return [...self::CORE_COLUMNS, ...VideographyField::activeFields()->pluck('key')->all()];
    }

    public function templateCsv(): string
    {
        $sample = [
            'video_code' => config('videography.code_prefix').now()->format('Ymd').'01', 'video_id' => 'VID-0001', 'code_date' => now()->format('Y-m-d'), 'status' => 'draft',
            'video_file' => 'VID-0001.mp4', 'poster_file' => '', 'title' => '', 'description' => '',
            'terms' => '', 'hide_fields' => 'firm_name', 'internal_notes' => 'Sample row: delete before importing',
            'article' => 'Ring', 'certification_id' => '2022072501', 'certification_lab' => 'CIL INDIA', 'metal' => 'Gold',
            'gross_weight' => '4.300', 'carat_weight' => '0.85', 'karat' => '14', 'color' => 'I - J', 'clarity' => 'SI', 'shape' => 'Round',
        ];

        return CsvFile::write($this->templateHeaders(), [array_map(fn ($h) => $sample[$h] ?? '', $this->templateHeaders())]);
    }

    /** @return list<array{column: string, required: string, description: string}> */
    public function guide(): array
    {
        $prefix = config('videography.code_prefix');
        $guide = [
            ['video_code', 'For new videos', "Public code visitors search for — the same ID as the file name ({$prefix}YYYYMMDDNN). Codes are never generated or renamed by the website; a new video without a code is refused. Letters, digits and hyphens; not 10 digits (that is a certificate code)."],
            ['video_id', 'One of video_code / video_id', 'CIL’s own Video ID. Separate from the Certification ID. Lets a later import update the same video.'],
            ['code_date', 'No', 'Kept for old files; not used. The code itself carries the date.'],
            ['status', 'No', '“draft” (default) or “published”. Publishing needs publish permission and a video file.'],
            ['video_file', 'No (needed to publish)', 'Exact file name (e.g. VID-0001.mp4) or media ID of a video already in the media library. Upload files first with “Upload video files”.'],
            ['poster_file', 'No', 'Exact file name or media ID of a poster image. If empty, the frame captured from the video is used.'],
            ['title', 'No', 'Optional title. Defaults to the Article.'],
            ['description', 'No', 'Optional description.'],
            ['terms', 'No', 'Disclaimer for this video only. Empty = the default disclaimer from Site settings.'],
            ['hide_fields', 'No', 'Product detail columns to hide on this video, separated by commas, e.g. “firm_name, certification_lab”.'],
            ['internal_notes', 'No', 'Staff-only notes.'],
        ];

        foreach (VideographyField::activeFields() as $field) {
            $guide[] = [$field->key, 'No', $field->label.' ('.strtolower(VideographyField::TYPES[$field->type]).($field->unit ? ", in {$field->unit}" : '').'). '.($field->is_public ? 'Public unless hidden.' : 'Staff only.')];
        }

        return array_map(fn ($g) => ['column' => $g[0], 'required' => $g[1], 'description' => $g[2]], $guide);
    }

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
            $csv = CsvFile::read(Storage::disk('local')->path($run->stored_path), config('videography.import_max_rows'));
        } catch (RuntimeException $e) {
            return $this->fail($run, 'File', $e->getMessage());
        }

        if (! array_intersect(['video_code', 'video_id'], $csv['headers'])) {
            return $this->fail($run, 'Header', 'The file needs a “video_code” or “video_id” column. Download the template to see the expected columns.');
        }

        $known = [...self::CORE_COLUMNS, ...VideographyField::all()->pluck('key')->all()];
        $unknown = array_values(array_diff(array_filter($csv['headers']), $known));
        $seen = [];

        foreach ($csv['rows'] as $line => $row) {
            $row['video_code'] = isset($row['video_code']) ? VideoCode::normalise($row['video_code']) : '';
            $label = $row['video_code'] !== '' ? $row['video_code'] : (($row['video_id'] ?? '') !== '' ? $row['video_id'] : '—');
            $messages = [];
            $outcome = 'error';

            foreach (['video_code', 'video_id'] as $key) {
                $value = $row[$key] ?? '';
                if ($value !== '') {
                    if (isset($seen[$key][$value])) {
                        $messages[] = "The same {$key} appears on row {$seen[$key][$value]}.";
                    }
                    $seen[$key][$value] ??= $line;
                }
            }

            if ($messages === []) {
                try {
                    [$outcome, $note] = $this->handleRow($row, $run, $user, $commit);
                    $messages = $note ? [$note] : [];
                    if ($outcome === 'create' && $commit) {
                        $label = $note ?: $label;
                        $messages = [];
                    }
                } catch (ValidationException $e) {
                    $messages = $e->validator->errors()->all();
                } catch (VideoCodeException|AuthorizationException|RowException $e) {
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
            'created_count' => $counts['create'], 'updated_count' => $counts['update'],
            'skipped_count' => $counts['skip'], 'failed_count' => $counts['error'],
            'row_results' => $results,
            'finished_at' => $commit ? now() : null,
        ])->save();

        if ($commit) {
            activity('videography')->causedBy($user)->event('imported')
                ->withProperties(['import_run' => $run->id, 'file' => $run->original_filename] + $counts)
                ->log("CSV import #{$run->id}: {$counts['create']} created, {$counts['update']} updated, {$counts['skip']} skipped, {$counts['error']} failed");
        }

        return $run;
    }

    /** @return array{0: string, 1: ?string} */
    private function handleRow(array $row, ImportRun $run, User $user, bool $commit): array
    {
        $code = $row['video_code'];
        $videoId = $row['video_id'] ?? '';

        if ($code === '' && $videoId === '') {
            throw new RowException('Add a video_code or a video_id, so that importing the file again cannot create duplicates.');
        }

        if ($code !== '') {
            VideoCode::validateManual($code);
        }

        $status = strtolower($row['status'] ?? '') ?: null;
        if ($status !== null && ! in_array($status, ['draft', 'published'], true)) {
            throw new RowException('Status must be “draft” or “published”.');
        }
        if ($status === 'published' && ! $user->can('videography.publish')) {
            throw new RowException('You do not have permission to publish videos; use status “draft”.');
        }

        $byCode = $code !== '' ? VideographyItem::withTrashed()->where('video_code', $code)->first() : null;
        $byId = $videoId !== '' ? VideographyItem::withTrashed()->where('video_id', $videoId)->first() : null;

        if ($byCode && $byId && ! $byCode->is($byId)) {
            throw new RowException("Video code {$code} and Video ID {$videoId} belong to two different videos.");
        }

        $existing = $byCode ?? $byId;
        $data = $this->rowData($row);

        if ($existing) {
            if ($existing->trashed()) {
                throw new RowException("Video {$existing->video_code} was deleted. Restore it in the admin first.");
            }
            if ($run->mode !== 'update') {
                return ['skip', "Already exists as {$existing->video_code}; skipped (choose “update existing” to change it)."];
            }
            if ($code !== '' && $existing->video_code !== $code) {
                throw new RowException("Video ID {$videoId} belongs to {$existing->video_code}, not {$code}. Codes are changed in the admin, not by import.");
            }
            if (! $user->can('update', $existing)) {
                throw new RowException("You cannot change video {$existing->video_code}.");
            }

            $this->manager->clean($data, $existing);
            $this->assertPublishable($status, $data['video_media_id'] ?? $existing->video_media_id);

            if ($commit) {
                DB::transaction(function () use ($user, $existing, $data, $status) {
                    $this->manager->update($user, $existing, $data);
                    $this->applyStatus($user, $existing->fresh(), $status);
                });
            }

            return ['update', null];
        }

        if ($code === '') {
            throw new RowException('New videos need their video_code (the file name is the ID, for example V2027010101). Codes are never generated or renamed by the website.');
        }
        if (VideoCode::isTaken($code)) {
            throw new RowException("The video code {$code} is already used.");
        }
        if (! $user->can('create', VideographyItem::class)) {
            throw new RowException('You do not have permission to create videos.');
        }

        $this->manager->clean($data);
        $this->assertPublishable($status, $data['video_media_id'] ?? null);
        if (! $commit) {
            return ['create', null];
        }

        $item = DB::transaction(function () use ($user, $data, $code, $run, $status) {
            $item = $this->manager->create($user, $data, null, $code, $run->id);
            $this->applyStatus($user, $item, $status);

            return $item;
        });

        return ['create', $item->video_code];
    }

    private function rowData(array $row): array
    {
        $data = ['details' => []];

        foreach (VideographyField::all() as $field) {
            if (($row[$field->key] ?? '') !== '') {
                $data['details'][$field->key] = $row[$field->key];
            }
        }

        foreach (['video_id', 'title', 'description', 'terms', 'internal_notes'] as $key) {
            if (($row[$key] ?? '') !== '') {
                $data[$key] = $row[$key];
            }
        }

        if (($row['hide_fields'] ?? '') !== '') {
            $keys = array_filter(array_map('trim', explode(',', strtolower($row['hide_fields']))));
            $unknown = array_diff($keys, VideographyField::pluck('key')->all());
            if ($unknown) {
                throw new RowException('hide_fields: unknown field(s) '.implode(', ', $unknown).'.');
            }
            $data['hidden_fields'] = array_values($keys);
        }

        foreach (['video_file' => ['video_media_id', MediaKind::Video], 'poster_file' => ['poster_media_id', MediaKind::Image]] as $column => [$attribute, $kind]) {
            if (($row[$column] ?? '') !== '') {
                $data[$attribute] = $this->findMedia($row[$column], $kind, $column)->id;
            }
        }

        return $data;
    }

    private function findMedia(string $value, MediaKind $kind, string $column): MediaFile
    {
        $query = MediaFile::query()->where('kind', $kind);
        $matches = preg_match('/^[0-9a-f-]{36}$/i', $value)
            ? $query->where('uuid', $value)->get()
            : $query->where('original_filename', $value)->get();

        return match ($matches->count()) {
            1 => $matches->first(),
            0 => throw new RowException("{$column}: no {$kind->label()} called “{$value}” in the media library. Upload it first (file names must match exactly)."),
            default => throw new RowException("{$column}: {$matches->count()} files are called “{$value}”. Use the media ID instead."),
        };
    }

    private function assertPublishable(?string $status, ?int $videoMediaId): void
    {
        if ($status === 'published' && ! $videoMediaId) {
            throw new RowException('A video file is needed to publish. Add video_file or use status “draft”.');
        }
    }

    private function parseDate(string $value): ?CarbonImmutable
    {
        if ($value === '') {
            return null;
        }

        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'd.m.Y'] as $format) {
            try {
                $date = CarbonImmutable::createFromFormat('!'.$format, $value);
            } catch (Throwable) {
                continue;
            }
            if ($date && $date->format($format) === $value) {
                return $date;
            }
        }

        throw new RowException("code_date “{$value}” is not a valid date. Use YYYY-MM-DD or DD/MM/YYYY.");
    }

    private function applyStatus(User $user, VideographyItem $item, ?string $status): void
    {
        if ($status === 'published' && $item->status !== VideographyStatus::Published) {
            $this->manager->publish($user, $item);
        } elseif ($status === 'draft' && $item->status === VideographyStatus::Published) {
            $this->manager->unpublish($user, $item);
        }
    }

    private function fail(ImportRun $run, string $label, string $message): ImportRun
    {
        $run->forceFill(['status' => 'failed', 'row_results' => [['row' => 1, 'outcome' => 'error', 'label' => $label, 'messages' => [$message]]], 'failed_count' => 1, 'finished_at' => now()])->save();

        return $run;
    }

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

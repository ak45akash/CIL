<?php

namespace App\Console\Commands;

use App\Actions\Media\StoreMediaFile;
use App\Models\Certificates\Certificate;
use App\Models\User;
use App\Models\Videography\VideographyItem;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use ZipArchive;

/**
 * One-off legacy import (cilindia.in WordPress -> Laravel).
 * Reads certificates.json / videos.json produced from the old DB dump
 * (cil-repo-audit/build-import-dataset.py) and pulls each file straight
 * out of the media zip into the media library.
 *
 * Dataset format:
 *   certificates.json: [{code, type: photo|pdf|photo+pdf, zip_path,
 *     image_zip_path, report_zip_path, issue_date, sequence, uploaded_at,
 *     original_name, aliases: [], notes, details}] — paths are inside the
 *     zip; null path = file already missing on the old site, the record is
 *     still created without media. A code may carry both a photo and a PDF.
 *   videos.json: [{video_code, code_date, sequence, video_id, title,
 *     zip_path, uploaded_at, original_name, details: {15 canonical keys},
 *     notes, legacy_id}] — zip_path null = missing file, record kept.
 *
 * Idempotent: existing codes are skipped once their media is attached
 * (missing media is filled in, existing media is never overwritten) and
 * aliases are synced on every run.
 */
class ImportLegacyRecords extends Command
{
    protected $signature = 'cil:import-legacy
        {--zip= : Path to media zip}
        {--data= : Directory with certificates.json and videos.json}
        {--limit=0 : Max certificates this run (0 = all)}
        {--video-limit=0 : Max videos this run (0 = all)}
        {--offset=0 : Skip first N certificates}';

    protected $description = 'Import legacy CIL certificate/video records from media zip + JSON dataset';

    public function handle(StoreMediaFile $store): int
    {
        $zipPath = $this->option('zip');
        $dataDir = rtrim((string) $this->option('data'), '/');
        if (! $zipPath || ! $dataDir) {
            $this->error('Dono options chahiye: --zip=/path/media.zip --data=/path/import-data');
            return self::FAILURE;
        }
        foreach (['certificates.json', 'videos.json'] as $file) {
            if (! is_file("{$dataDir}/{$file}")) {
                $this->error("Dataset file nahi mili: {$dataDir}/{$file}");
                return self::FAILURE;
            }
        }
        $actor = User::query()->orderBy('id')->firstOrFail();

        // Fewer derivative widths during bulk import to save inodes/time.
        config(['media.images.widths' => [640, 1600]]);

        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            $this->error("Zip nahi khula: {$zipPath}");
            return self::FAILURE;
        }

        $certs = json_decode(file_get_contents("{$dataDir}/certificates.json"), true) ?: [];
        $videos = json_decode(file_get_contents("{$dataDir}/videos.json"), true) ?: [];

        $offset = (int) $this->option('offset');
        $limit = (int) $this->option('limit');
        if ($offset > 0) {
            $certs = array_slice($certs, $offset);
        }
        if ($limit > 0) {
            $certs = array_slice($certs, 0, $limit);
        }
        $vLimit = (int) $this->option('video-limit');
        if ($vLimit > 0) {
            $videos = array_slice($videos, 0, $vLimit);
        }

        $stats = ['cert_created' => 0, 'cert_updated' => 0, 'cert_skipped' => 0, 'cert_no_file' => 0, 'cert_failed' => 0,
                  'video_created' => 0, 'video_updated' => 0, 'video_skipped' => 0, 'video_no_file' => 0, 'video_failed' => 0, 'media' => 0];
        $failures = [];

        foreach ($certs as $i => $row) {
            $code = (string) ($row['code'] ?? '');
            if ($code === '') {
                continue;
            }
            try {
                // Photo and PDF are separate slots; a legacy code can have
                // both. zip_path is the primary file (back-compat), routed
                // by type when the split paths are absent.
                $imagePath = $row['image_zip_path'] ?? (($row['type'] ?? null) === 'pdf' ? null : ($row['zip_path'] ?? null));
                $reportPath = $row['report_zip_path'] ?? (($row['type'] ?? null) === 'pdf' ? ($row['zip_path'] ?? null) : null);

                $existing = Certificate::withTrashed()->where('code', $code)->first();
                $needsImage = $imagePath && ! $existing?->image_media_id;
                $needsReport = $reportPath && ! $existing?->report_media_id;
                if ($existing && ! $needsImage && ! $needsReport) {
                    $this->syncAliases($existing, $row['aliases'] ?? []);
                    $stats['cert_skipped']++;
                    continue;
                }
                if (! $imagePath && ! $reportPath) {
                    $stats['cert_no_file']++;
                }
                $imageMediaId = $existing?->image_media_id;
                if ($needsImage) {
                    $media = $this->storeFromZip($zip, $store, $actor, $imagePath, $code);
                    $imageMediaId = $media->id;
                    $stats['media']++;
                }
                $reportMediaId = $existing?->report_media_id;
                if ($needsReport) {
                    $media = $this->storeFromZip($zip, $store, $actor, $reportPath, $code);
                    $reportMediaId = $media->id;
                    $stats['media']++;
                }
                $issueDate = $row['issue_date'] ?? (preg_match('/^\d{8}/', $code) ? substr($code, 0, 4).'-'.substr($code, 4, 2).'-'.substr($code, 6, 2) : '2021-01-01');
                $sequence = isset($row['sequence']) ? (int) $row['sequence'] : (preg_match('/^\d{8}(\d+)$/', $code, $m) ? (int) $m[1] : 0);
                $attrs = [
                    'code' => $code,
                    'issue_date' => $issueDate,
                    'sequence' => $sequence,
                    'status' => 'published',
                    'published_at' => $row['uploaded_at'] ?? now(),
                    'details' => $row['details'] ?? null,
                    'image_media_id' => $imageMediaId,
                    'report_media_id' => $reportMediaId,
                    'report_public' => true,
                    'internal_notes' => trim('Legacy import. '.($row['original_name'] ?? '').' '.($row['notes'] ?? '')),
                    'created_by' => $actor->id,
                ];
                if ($existing) {
                    $existing->forceFill($attrs)->save();
                    $cert = $existing;
                    $stats['cert_updated']++;
                } else {
                    $cert = new Certificate;
                    $cert->forceFill($attrs)->save();
                    $stats['cert_created']++;
                }
                $this->syncAliases($cert, $row['aliases'] ?? []);
            } catch (\Throwable $e) {
                $stats['cert_failed']++;
                $failures[] = "cert {$code}: {$e->getMessage()}";
            }
            if (($i + 1) % 500 === 0) {
                $this->info('certs '.($i + 1).' '.json_encode($stats));
            }
        }

        foreach ($videos as $row) {
            $code = (string) ($row['video_code'] ?? '');
            if ($code === '') {
                continue;
            }
            try {
                $existing = VideographyItem::withTrashed()->where('video_code', $code)->first();
                if ($existing && ($existing->video_media_id || empty($row['zip_path']))) {
                    $stats['video_skipped']++;
                    continue;
                }
                if (empty($row['zip_path'])) {
                    $stats['video_no_file']++;
                }
                $mediaId = $existing?->video_media_id;
                if (! empty($row['zip_path']) && ! $mediaId) {
                    $media = $this->storeFromZip($zip, $store, $actor, $row['zip_path'], $code);
                    $mediaId = $media->id;
                    $stats['media']++;
                }
                $attrs = [
                    'video_code' => $code,
                    'code_date' => $row['code_date'] ?? null,
                    'sequence' => $row['sequence'] ?? null,
                    'video_id' => $row['video_id'] ?? $code,
                    'title' => $row['title'] ?? null,
                    'status' => 'published',
                    'published_at' => $row['uploaded_at'] ?? now(),
                    'details' => $row['details'] ?? null,
                    'video_media_id' => $mediaId,
                    'internal_notes' => trim('Legacy import. '.($row['original_name'] ?? '').' '.($row['notes'] ?? '')),
                    'created_by' => $actor->id,
                ];
                if ($existing) {
                    $existing->forceFill($attrs)->save();
                    $stats['video_updated']++;
                } else {
                    $item = new VideographyItem;
                    $item->forceFill($attrs)->save();
                    $stats['video_created']++;
                }
            } catch (\Throwable $e) {
                $stats['video_failed']++;
                $failures[] = "video {$code}: {$e->getMessage()}";
            }
        }

        // Daily sequences taaki naye codes purano se na takrayein
        DB::statement("INSERT INTO certificate_daily_sequences (date, last_number, created_at, updated_at)
            SELECT issue_date, MAX(sequence), NOW(), NOW() FROM certificates GROUP BY issue_date
            ON DUPLICATE KEY UPDATE last_number = GREATEST(last_number, VALUES(last_number))");

        $zip->close();
        $this->info('DONE '.json_encode($stats));
        foreach (array_slice($failures, 0, 50) as $f) {
            $this->warn($f);
        }
        if (count($failures) > 50) {
            $this->warn('... aur '.(count($failures) - 50).' failures');
        }
        file_put_contents(storage_path('logs/legacy-import-failures.log'), implode("\n", $failures));

        return self::SUCCESS;
    }

    /** Aliases keep non-standard legacy titles resolving; never steal a code. */
    private function syncAliases(Certificate $cert, array $aliases): void
    {
        foreach ($aliases as $alias) {
            $alias = trim((string) $alias);
            if ($alias === '' || $alias === $cert->code) {
                continue;
            }
            if (Certificate::withTrashed()->where('code', $alias)->whereKeyNot($cert->id)->exists()) {
                continue;
            }
            DB::table('certificate_aliases')->updateOrInsert(
                ['alias' => $alias],
                ['certificate_id' => $cert->id, 'reason' => 'legacy', 'updated_at' => now(), 'created_at' => now()]
            );
        }
    }

    private function storeFromZip(ZipArchive $zip, StoreMediaFile $store, User $actor, string $zipPath, string $title)
    {
        $stream = $zip->getStream($zipPath);
        if ($stream === false) {
            // listing mein naam alag ho sakta hai (./ prefix)
            $stream = $zip->getStream('./'.ltrim($zipPath, './'));
        }
        if ($stream === false) {
            throw new \RuntimeException("zip mein file nahi mili: {$zipPath}");
        }
        $tmp = tempnam(sys_get_temp_dir(), 'cil-imp-');
        $out = fopen($tmp, 'wb');
        stream_copy_to_stream($stream, $out);
        fclose($out);
        fclose($stream);
        try {
            return $store->handle($actor, $tmp, basename($zipPath), ['title' => $title, 'is_public' => true], allowDuplicate: true);
        } finally {
            @unlink($tmp);
        }
    }
}

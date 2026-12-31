<?php

namespace Tests\Feature\Records;

use App\Enums\CertificateStatus;
use App\Models\Certificates\Certificate;
use App\Models\Media\MediaFile;
use App\Models\Videography\VideographyItem;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Certificates\CertificateTestCase;
use ZipArchive;

class ImportLegacyRecordsTest extends CertificateTestCase
{
    private string $dataDir;

    private string $zipPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dataDir = sys_get_temp_dir().'/cil-legacy-'.uniqid();
        mkdir($this->dataDir, 0777, true);
        $this->zipPath = $this->dataDir.'/media.zip';

        $zip = new ZipArchive;
        $zip->open($this->zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('uploads/20261225300.pdf', file_get_contents($this->pdf('legacy report')));
        $zip->close();
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dataDir.'/*') ?: [] as $file) {
            @unlink($file);
        }
        @rmdir($this->dataDir);

        parent::tearDown();
    }

    private function writeDataset(array $certs, array $videos = []): void
    {
        file_put_contents($this->dataDir.'/certificates.json', json_encode($certs));
        file_put_contents($this->dataDir.'/videos.json', json_encode($videos));
    }

    private function runImport(): void
    {
        $this->artisan('cil:import-legacy', ['--zip' => $this->zipPath, '--data' => $this->dataDir])
            ->assertSuccessful();
    }

    public function test_imports_legacy_codes_beyond_old_column_widths_and_is_idempotent(): void
    {
        $this->writeDataset(
            [
                // 11-digit code, sequence 300: needs the widen migration.
                ['code' => '20261225300', 'type' => 'pdf', 'zip_path' => 'uploads/20261225300.pdf',
                    'details' => ['article' => 'Ring'], 'aliases' => ['OLD-CODE-1']],
                // Non-standard code without a file.
                ['code' => 'LEGACY-ABC', 'details' => ['article' => 'Bangle']],
            ],
            [
                ['video_code' => 'V2026122501', 'code_date' => '2026-12-25', 'sequence' => 1, 'title' => 'Legacy video'],
            ],
        );

        $this->runImport();

        $cert = Certificate::where('code', '20261225300')->firstOrFail();
        $this->assertSame(300, $cert->sequence);
        $this->assertSame('2026-12-25', $cert->issue_date->toDateString());
        $this->assertSame(CertificateStatus::Published, $cert->status);
        $this->assertNotNull($cert->report_media_id, 'PDF from zip attached as report');
        $this->assertNull($cert->image_media_id);
        $this->assertDatabaseHas('certificate_aliases', ['alias' => 'OLD-CODE-1', 'certificate_id' => $cert->id]);
        $this->assertSame($cert->id, Certificate::findByCodeOrAlias('OLD-CODE-1')?->id);

        $this->assertDatabaseHas('certificates', ['code' => 'LEGACY-ABC', 'sequence' => 0]);
        $this->assertDatabaseHas('certificate_daily_sequences', ['date' => '2026-12-25', 'last_number' => 300]);
        $this->assertSame(1, VideographyItem::where('video_code', 'V2026122501')->count());
        $this->assertSame(1, MediaFile::count());

        // Re-running the same dataset must not duplicate anything.
        $this->runImport();

        $this->assertSame(2, Certificate::count());
        $this->assertSame(1, VideographyItem::count());
        $this->assertSame(1, MediaFile::count(), 'media not re-stored on rerun');
        $this->assertSame(1, DB::table('certificate_aliases')->count());
        $this->assertSame($cert->report_media_id, $cert->fresh()->report_media_id);
    }

    public function test_missing_zip_file_fails_that_row_but_others_import(): void
    {
        $this->writeDataset([
            ['code' => '2026122501', 'zip_path' => 'uploads/missing.pdf'],
            ['code' => '2026122502'],
        ]);

        $this->runImport();

        $this->assertDatabaseMissing('certificates', ['code' => '2026122501']);
        $this->assertDatabaseHas('certificates', ['code' => '2026122502']);
    }
}

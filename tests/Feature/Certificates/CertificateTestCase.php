<?php

namespace Tests\Feature\Certificates;

use App\Models\Imports\ImportRun;
use App\Models\User;
use App\Support\Certificates\CertificateImporter;
use Database\Seeders\CertificateFieldsSeeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Feature\Media\MediaTestCase;

abstract class CertificateTestCase extends MediaTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(CertificateFieldsSeeder::class);
        // These tests exercise the opt-in details/CSV mode.
        app(\App\Support\SiteSettings::class)->save(['certificate_details_enabled' => '1']);
    }

    /** Create an import run from CSV text and check it. */
    protected function checkCsv(string $csv, string $mode = 'create', ?User $as = null): ImportRun
    {
        $path = 'imports/certificates/'.Str::uuid().'.csv';
        Storage::disk('local')->put($path, $csv);

        $run = new ImportRun;
        $run->forceFill([
            'type' => 'certificates', 'original_filename' => 'test.csv', 'stored_path' => $path,
            'mode' => $mode, 'status' => 'previewed', 'user_id' => ($as ?? $this->admin)->id,
        ])->save();

        return app(CertificateImporter::class)->check($run)->fresh();
    }

    protected function importCsv(string $csv, string $mode = 'create', ?User $as = null): ImportRun
    {
        return app(CertificateImporter::class)->import($this->checkCsv($csv, $mode, $as))->fresh();
    }

    protected function outcomes(ImportRun $run): array
    {
        return collect($run->row_results)->where('outcome', '!=', 'note')->mapWithKeys(fn ($r) => [$r['row'] => $r['outcome']])->all();
    }
}

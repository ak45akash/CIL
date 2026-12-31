<?php

namespace Tests\Feature\Certificates;

use App\Enums\CertificateStatus;
use App\Enums\StaffRole;
use App\Models\Certificates\Certificate;
use App\Support\Certificates\CertificateImporter;
use App\Support\Imports\CsvFile;

class CertificateImportTest extends CertificateTestCase
{
    private string $header = "code,reference,issue_date,status,report_file,article,metal,gross_weight,client_name\n";

    public function test_template_and_guide_cover_every_active_field(): void
    {
        $importer = app(CertificateImporter::class);
        $template = $importer->templateCsv();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $template);
        $lines = array_map('str_getcsv', explode("\n", trim(substr($template, 3))));
        $this->assertSame($importer->templateHeaders(), $lines[0]);
        $this->assertCount(2, $lines, 'header plus one sample row');
        $this->assertContains('gross_weight', $lines[0]);
        $this->assertCount(count($importer->templateHeaders()), $importer->guide());

        $this->actingAs($this->staff(StaffRole::CertificateManager))->get(route('admin.certificates.template'))
            ->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8')->assertDownload('certificates-import-template.csv');
        $this->actingAs($this->staff(StaffRole::BlogEditor))->get(route('admin.certificates.template'))->assertForbidden();
    }

    public function test_check_previews_without_saving_then_import_creates(): void
    {
        $pdf = $this->upload($this->pdf('JOB-1'), 'JOB-1.pdf');
        $csv = $this->header
            ."2026010103,,2026-01-01,draft,JOB-1.pdf,Ring,Gold,4.300,Chauhan Sons\n"
            ."2026011501,JOB-2,15/01/2026,published,,Pendant,Platinum,2.1,\n";

        $preview = $this->checkCsv($csv);
        $this->assertSame([2 => 'create', 3 => 'create'], $this->outcomes($preview), json_encode($preview->row_results));
        $this->assertSame(0, Certificate::count(), 'checking saves nothing');

        $run = app(CertificateImporter::class)->import($preview)->fresh();
        $this->assertSame('completed', $run->status);
        $this->assertSame(2, $run->created_count);

        $legacy = Certificate::where('code', '2026010103')->firstOrFail();
        $this->assertSame($pdf->id, $legacy->report_media_id);
        $this->assertSame('Chauhan Sons', $legacy->detail('client_name'));
        $this->assertSame($run->id, $legacy->import_run_id);
        $this->assertTrue($pdf->fresh()->isInUse());

        $imported = Certificate::where('reference', 'JOB-2')->firstOrFail();
        $this->assertSame('2026011501', $imported->code, 'the code in the file is kept exactly');
        $this->assertSame(CertificateStatus::Published, $imported->status);
        $this->assertDatabaseHas('activity_log', ['event' => 'imported']);
    }

    public function test_reimporting_the_same_file_never_duplicates(): void
    {
        $csv = $this->header."2026020201,JOB-7,2026-02-02,,,Ring,,,\n2026020202,JOB-8,2026-02-02,,,Bangle,,,\n";

        $this->importCsv($csv);
        $second = $this->importCsv($csv);

        $this->assertSame(2, Certificate::count());
        $this->assertSame(2, $second->skipped_count);
        $this->assertSame(0, $second->created_count);
    }

    public function test_update_mode_changes_existing_and_keeps_blank_cells(): void
    {
        $this->importCsv($this->header."2026030301,JOB-9,2026-03-03,,,Ring,Gold,4.3,\n");
        $run = $this->importCsv($this->header.",JOB-9,,,,,White gold,,\n", 'update');

        $this->assertSame(1, $run->updated_count);
        $certificate = Certificate::where('reference', 'JOB-9')->first();
        $this->assertSame('White gold', $certificate->detail('metal'));
        $this->assertSame('Ring', $certificate->detail('article'), 'blank cells leave values unchanged');
    }

    public function test_row_errors_are_reported_and_other_rows_still_import(): void
    {
        $csv = $this->header
            ."2026010199x,,,,,Ring,,,\n"            // bad code
            ."2026023001,,,,,Ring,,,\n"             // not a real date
            .",,2026-04-04,,,Ring,,,\n"             // no code or reference
            .",JOB-A,2026-04-04,,,Ring,,,\n"          // no code: never generated
            ."2026040402,JOB-B,2026-04-04,,missing.pdf,Ring,,,\n" // unknown file
            ."2026040403,JOB-C,2026-04-04,,,Ring,,heavy,\n"     // not a number
            ."2026040404,JOB-D,2026-04-04,maybe,,Ring,,,\n"     // bad status
            ."2026040405,JOB-E,2026-04-04,,,Ring,,,\n"          // fine
            ."2026040405,JOB-E,2026-04-04,,,Ring,,,\n";         // duplicate in file

        $run = $this->importCsv($csv);

        $this->assertSame(8, $run->failed_count);
        $this->assertSame(1, $run->created_count);
        $this->assertSame(1, Certificate::count());

        $messages = collect($run->row_results)->pluck('messages')->flatten()->implode(' | ');
        foreach (['not a valid certificate code', 'real date', 'Add a code or a reference', 'never generated or renamed', 'missing.pdf', 'must be a number', '“draft” or “published”', 'same reference appears on row 9'] as $expected) {
            $this->assertStringContainsString($expected, $messages);
        }

        $errors = $this->actingAs($this->admin)->get(route('admin.imports.errors', $run))->assertOk()->getContent();
        $rows = array_map('str_getcsv', explode("\n", trim(substr($errors, 3))));
        $this->assertSame('import_error', end($rows[0]));
        $this->assertCount(9, $rows, 'header + 8 failed rows, ready to fix and re-import');
    }

    public function test_publishing_through_import_needs_permission(): void
    {
        $writer = $this->staff(StaffRole::Auditor);
        $writer->givePermissionTo(['certificates.create', 'certificates.import']);

        $run = $this->importCsv($this->header."2026050501,JOB-P,2026-05-05,published,,Ring,,,\n", as: $writer);

        $this->assertSame(1, $run->failed_count);
        $this->assertStringContainsString('permission to publish', $run->row_results[0]['messages'][0]);
    }

    public function test_unknown_columns_are_noted_and_missing_key_columns_fail(): void
    {
        $run = $this->checkCsv("reference,issue_date,article,colour_typo\nJOB-X,2026-06-06,Ring,red\n");
        $this->assertStringContainsString('colour_typo', $run->row_results[0]['messages'][0]);

        $failed = $this->checkCsv("article,metal\nRing,Gold\n");
        $this->assertSame('failed', $failed->status);
        $this->assertStringContainsString('“code” or “reference” column', $failed->row_results[0]['messages'][0]);
    }

    public function test_excel_quirks_are_handled_and_formulas_neutralised(): void
    {
        $csv = "\xEF\xBB\xBFcode;reference;issue_date;article\r\n2026070701;JOB-S;2026-07-07;".mb_convert_encoding('Bracelet – crème', 'Windows-1252', 'UTF-8')."\r\n";
        $run = $this->importCsv($csv);

        $this->assertSame(1, $run->created_count);
        $this->assertSame('Bracelet – crème', Certificate::first()->detail('article'));

        $this->assertSame("'=HYPERLINK(\"x\")", CsvFile::safeCell('=HYPERLINK("x")'));
        $this->assertSame('-12.5', CsvFile::safeCell('-12.5'));
    }

    public function test_import_screen_access(): void
    {
        $this->actingAs($this->staff(StaffRole::CertificateManager))->get('/admin/certificates/import')->assertOk()->assertSee('Download CSV template');
        $this->actingAs($this->staff(StaffRole::Auditor))->get('/admin/certificates/import')->assertForbidden();
        $this->actingAs($this->staff(StaffRole::Auditor))->get('/admin/certificates')->assertOk();
        $this->actingAs($this->staff(StaffRole::BlogEditor))->get('/admin/certificates')->assertForbidden();
    }
}

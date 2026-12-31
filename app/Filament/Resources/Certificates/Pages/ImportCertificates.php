<?php

namespace App\Filament\Resources\Certificates\Pages;

use App\Filament\Concerns\RunsCsvImports;
use App\Filament\Resources\Certificates\CertificateResource;
use App\Models\Certificates\Certificate;
use App\Models\Imports\ImportRun;
use App\Support\Certificates\CertificateImporter;
use App\Support\SiteSettings;
use Filament\Resources\Pages\Page;

class ImportCertificates extends Page
{
    use RunsCsvImports;

    protected static string $resource = CertificateResource::class;

    protected string $view = 'filament.imports.page';

    protected static ?string $title = 'Bulk import certificates';

    protected function importType(): string
    {
        return 'certificates';
    }

    protected function importer(): object
    {
        return app(CertificateImporter::class);
    }

    protected function maxKb(): int
    {
        return config('certificates.import_max_kb');
    }

    protected function maxRows(): int
    {
        return config('certificates.import_max_rows');
    }

    protected function canImport(): bool
    {
        return app(SiteSettings::class)->certificateDetailsEnabled() && (auth()->user()?->can('import', Certificate::class) ?? false);
    }

    public function templateUrl(): string
    {
        return route('admin.certificates.template');
    }

    public function guideUrl(): string
    {
        return route('admin.certificates.guide');
    }

    public function importedListUrl(ImportRun $run): string
    {
        return CertificateResource::getUrl('index', ['filters' => ['import_run_id' => ['value' => $run->id]]]);
    }

    public function recordNoun(): string
    {
        return 'certificate';
    }

    public function instructions(): array
    {
        return [
            'Upload the report PDFs first: Certificates → More → <strong>Upload report files</strong>. In the CSV, put each file’s exact name in <code>report_file</code>.',
            'Give every row a <code>code</code> (existing codes) or a <code>reference</code> plus <code>issue_date</code> (codes are generated). This makes re-importing safe.',
        ];
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Certificates\Certificate;
use App\Models\Imports\ImportRun;
use App\Support\Certificates\CertificateImporter;
use App\Support\Imports\CsvFile;
use Illuminate\Http\Request;

/** Staff-only CSV downloads: templates, field guide and import error reports. */
class ImportDownloadsController extends Controller
{
    public function certificateTemplate(Request $request, CertificateImporter $importer)
    {
        abort_unless($request->user()?->can('import', Certificate::class), 403);

        return $this->csv($importer->templateCsv(), 'certificates-import-template.csv');
    }

    public function certificateGuide(Request $request, CertificateImporter $importer)
    {
        abort_unless($request->user()?->can('import', Certificate::class), 403);

        return $this->csv(CsvFile::write(['column', 'required', 'description'], $importer->guide()), 'certificates-import-field-guide.csv');
    }

    public function errors(Request $request, ImportRun $run, CertificateImporter $importer)
    {
        abort_unless($run->type === 'certificates' && $request->user()?->can('import', Certificate::class), 403);

        return $this->csv($importer->errorCsv($run), "import-{$run->id}-errors.csv");
    }

    private function csv(string $content, string $filename)
    {
        return response($content, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}

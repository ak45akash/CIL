<?php

namespace App\Filament\Resources\VideographyItems\Pages;

use App\Filament\Concerns\RunsCsvImports;
use App\Filament\Resources\VideographyItems\VideographyItemResource;
use App\Models\Imports\ImportRun;
use App\Models\Videography\VideographyItem;
use App\Support\Videography\VideographyImporter;
use Filament\Resources\Pages\Page;

class ImportVideography extends Page
{
    use RunsCsvImports;

    protected static string $resource = VideographyItemResource::class;

    protected string $view = 'filament.imports.page';

    protected static ?string $title = 'Bulk import videos';

    protected function importType(): string
    {
        return 'videography';
    }

    protected function importer(): object
    {
        return app(VideographyImporter::class);
    }

    protected function maxKb(): int
    {
        return config('videography.import_max_kb');
    }

    protected function maxRows(): int
    {
        return config('videography.import_max_rows');
    }

    protected function canImport(): bool
    {
        return auth()->user()?->can('import', VideographyItem::class) ?? false;
    }

    public function templateUrl(): string
    {
        return route('admin.videography.template');
    }

    public function guideUrl(): string
    {
        return route('admin.videography.guide');
    }

    public function importedListUrl(ImportRun $run): string
    {
        return VideographyItemResource::getUrl('index', ['filters' => ['import_run_id' => ['value' => $run->id]]]);
    }

    public function recordNoun(): string
    {
        return 'video';
    }

    public function instructions(): array
    {
        return [
            'Upload the video files (and any poster images) first: Videography → More → <strong>Upload video files</strong>. The CSV never contains the videos themselves; put each file’s exact name in <code>video_file</code> / <code>poster_file</code>.',
            'Give every row a <code>video_code</code> or a <code>video_id</code>. Rows without a code get one generated. Matching rows are found again on re-import, so nothing is duplicated.',
            'Use <code>hide_fields</code> to keep particular product details off a video’s public page, e.g. <code>firm_name</code>.',
        ];
    }
}

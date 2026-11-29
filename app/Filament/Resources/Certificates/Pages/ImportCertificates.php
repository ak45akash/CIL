<?php

namespace App\Filament\Resources\Certificates\Pages;

use App\Filament\Resources\Certificates\CertificateResource;
use App\Models\Certificates\Certificate;
use App\Models\Imports\ImportRun;
use App\Support\Certificates\CertificateImporter;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;

/** Upload a CSV, check every row, then import. */
class ImportCertificates extends Page
{
    protected static string $resource = CertificateResource::class;

    protected string $view = 'filament.certificates.import';

    protected static ?string $title = 'Bulk import certificates';

    public ?array $data = [];

    #[Url(as: 'run')]
    public ?int $runId = null;

    public function mount(): void
    {
        abort_unless(auth()->user()->can('import', Certificate::class), 403);
        $this->form->fill(['mode' => 'create']);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            FileUpload::make('file')
                ->label('CSV file')
                ->acceptedFileTypes(['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel'])
                ->maxSize(config('certificates.import_max_kb'))
                ->storeFiles(false)
                ->required()
                ->helperText('Save your spreadsheet as CSV (UTF-8). Up to '.number_format(config('certificates.import_max_rows')).' rows per file.'),
            Radio::make('mode')
                ->label('When a row matches an existing certificate (same code or reference)')
                ->options([
                    'create' => 'Skip it: only add new certificates (safe to re-run)',
                    'update' => 'Update it with the values in the file',
                ])
                ->default('create')
                ->live()
                ->required(),
            Checkbox::make('confirm_update')
                ->label('I understand existing certificates will be changed, including published ones.')
                ->visible(fn (Get $get) => $get('mode') === 'update')
                ->accepted(fn (Get $get) => $get('mode') === 'update'),
        ]);
    }

    public function check(): void
    {
        $state = $this->form->getState();
        $file = is_array($state['file']) ? reset($state['file']) : $state['file'];
        $path = 'imports/certificates/'.now()->format('Y/m/').Str::uuid().'.csv';
        \Illuminate\Support\Facades\Storage::disk('local')->put($path, file_get_contents($file->getRealPath()));
        @unlink($file->getRealPath());

        $run = new ImportRun;
        $run->forceFill([
            'type' => 'certificates',
            'original_filename' => Str::limit(basename($file->getClientOriginalName()), 250, ''),
            'stored_path' => $path,
            'mode' => $state['mode'],
            'status' => 'previewed',
            'user_id' => auth()->id(),
        ])->save();

        app(CertificateImporter::class)->check($run);
        $this->runId = $run->id;
        $this->form->fill(['mode' => $state['mode']]);
    }

    public function import(): void
    {
        $run = $this->run();
        abort_unless($run && $run->status === 'previewed' && $run->user_id === auth()->id(), 403);

        app(CertificateImporter::class)->import($run);

        Notification::make()
            ->title('Import finished')
            ->body("{$run->created_count} created, {$run->updated_count} updated, {$run->skipped_count} skipped, {$run->failed_count} failed.")
            ->{$run->failed_count ? 'warning' : 'success'}()
            ->send();
    }

    public function startOver(): void
    {
        $this->runId = null;
        $this->form->fill(['mode' => 'create']);
    }

    public function run(): ?ImportRun
    {
        return $this->runId ? ImportRun::where('type', 'certificates')->find($this->runId) : null;
    }

    public function history()
    {
        return ImportRun::where('type', 'certificates')->with('user')->latest()->limit(10)->get();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('template')->label('Download CSV template')->icon(Heroicon::OutlinedArrowDownTray)->url(route('admin.certificates.template')),
            Action::make('guide')->label('Field guide')->icon(Heroicon::OutlinedBookOpen)->color('gray')->url(route('admin.certificates.guide')),
        ];
    }
}

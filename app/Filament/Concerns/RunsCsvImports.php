<?php

namespace App\Filament\Concerns;

use App\Models\Imports\ImportRun;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Shared "upload CSV → check every row → import" screen used by the
 * certificate and videography imports. The using page supplies the importer
 * and a few labels/URLs.
 */
trait RunsCsvImports
{
    public ?array $data = [];

    public ?int $runId = null;

    /** e.g. "certificates" (ImportRun.type) */
    abstract protected function importType(): string;

    /** Object with check(ImportRun), import(ImportRun). */
    abstract protected function importer(): object;

    abstract protected function maxKb(): int;

    abstract protected function maxRows(): int;

    abstract public function templateUrl(): string;

    abstract public function guideUrl(): string;

    abstract public function importedListUrl(ImportRun $run): string;

    /** @return list<string> HTML-safe steps shown before upload */
    abstract public function instructions(): array;

    /** e.g. "certificate" */
    abstract public function recordNoun(): string;

    abstract protected function canImport(): bool;

    public function mount(): void
    {
        abort_unless($this->canImport(), 403);
        $this->runId = request()->integer('run') ?: null;
        $this->form->fill(['mode' => 'create']);
    }

    public function form(Schema $schema): Schema
    {
        $noun = $this->recordNoun();

        return $schema->statePath('data')->components([
            FileUpload::make('file')
                ->label('CSV file')
                ->acceptedFileTypes(['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel'])
                ->maxSize($this->maxKb())
                ->storeFiles(false)
                ->required()
                ->helperText('Save your spreadsheet as CSV (UTF-8). Up to '.number_format($this->maxRows()).' rows per file.'),
            Radio::make('mode')
                ->label("When a row matches an existing {$noun}")
                ->options([
                    'create' => "Skip it: only add new {$noun}s (safe to re-run)",
                    'update' => 'Update it with the values in the file',
                ])
                ->default('create')
                ->live()
                ->required(),
            Checkbox::make('confirm_update')
                ->label("I understand existing {$noun}s will be changed, including published ones.")
                ->visible(fn (Get $get) => $get('mode') === 'update')
                ->accepted(fn (Get $get) => $get('mode') === 'update'),
        ]);
    }

    public function check(): void
    {
        abort_unless($this->canImport(), 403);

        $state = $this->form->getState();
        $file = is_array($state['file']) ? reset($state['file']) : $state['file'];
        $path = 'imports/'.$this->importType().'/'.now()->format('Y/m/').Str::uuid().'.csv';
        Storage::disk('local')->put($path, file_get_contents($file->getRealPath()));
        @unlink($file->getRealPath());

        $run = new ImportRun;
        $run->forceFill([
            'type' => $this->importType(),
            'original_filename' => Str::limit(basename($file->getClientOriginalName()), 250, ''),
            'stored_path' => $path,
            'mode' => $state['mode'],
            'status' => 'previewed',
            'user_id' => auth()->id(),
        ])->save();

        $this->importer()->check($run);
        $this->runId = $run->id;
        $this->form->fill(['mode' => $state['mode']]);
    }

    public function import(): void
    {
        $run = $this->run();
        abort_unless($this->canImport() && $run && $run->status === 'previewed' && $run->user_id === auth()->id(), 403);

        $this->importer()->import($run);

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
        return $this->runId ? ImportRun::where('type', $this->importType())->find($this->runId) : null;
    }

    public function history()
    {
        return ImportRun::where('type', $this->importType())->with('user')->latest()->limit(10)->get();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('template')->label('Download CSV template')->icon(Heroicon::OutlinedArrowDownTray)->url($this->templateUrl()),
            Action::make('guide')->label('Field guide')->icon(Heroicon::OutlinedBookOpen)->color('gray')->url($this->guideUrl()),
        ];
    }
}

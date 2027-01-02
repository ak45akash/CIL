<?php

namespace App\Filament\Resources\Leads\Pages;

use App\Enums\SubFirm;
use App\Filament\Resources\Leads\LeadResource;
use App\Models\Crm\Lead;
use App\Support\Crm\LeadExporter;
use App\Support\Crm\LeadImporter;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use RuntimeException;

class ListLeads extends ListRecords
{
    protected static string $resource = LeadResource::class;

    /**
     * The one sub-firm whose status, follow-up and comments the list shows.
     * Switching it updates the list live, without a page reload.
     */
    #[Url(as: 'firm')]
    public string $firm = SubFirm::CilIndia->value;

    public function updatedFirm(): void
    {
        $this->firm = SubFirm::tryFrom($this->firm)?->value ?? SubFirm::CilIndia->value;
        // Keep the city/state/status filters; they now apply to this firm.
        $this->resetPage();
    }

    public function selectedFirm(): SubFirm
    {
        return SubFirm::tryFrom($this->firm) ?? SubFirm::CilIndia;
    }

    public function getHeader(): ?View
    {
        return view('filament.leads.firm-selector');
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->importAction(),
            $this->exportAction(),
            CreateAction::make()->label('Add lead')
                ->url(fn () => LeadResource::getUrl('create', ['firm' => $this->selectedFirm()->value])),
        ];
    }

    private function exportAction(): Action
    {
        return Action::make('export_leads')
            ->label('Download Excel')
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->color('gray')
            ->visible(fn () => auth()->user()?->can('leads.export') ?? false)
            ->modalHeading('Download leads as Excel')
            ->modalDescription('Tick the details you want. Sub-firm, status, follow-up and comments are separate for CIL India and SMJ, so each lead then gets one row per sub-firm.')
            ->modalSubmitActionLabel('Download')
            ->schema([
                Radio::make('scope')
                    ->label('Which leads?')
                    ->options([
                        'filtered' => 'Only the leads matching the current search and filters',
                        'all' => 'All leads',
                    ])
                    ->default('filtered')
                    ->required(),
                CheckboxList::make('columns')
                    ->label('Columns to include')
                    ->options(LeadExporter::COLUMNS)
                    ->default(array_keys(LeadExporter::COLUMNS))
                    ->columns(2)
                    ->required(),
            ])
            ->action(function (array $data) {
                abort_unless(auth()->user()?->can('leads.export'), 403);

                $query = ($data['scope'] ?? 'filtered') === 'all'
                    ? Lead::query()->orderBy('firm_name')
                    : $this->getTableQueryForExport();

                $path = app(LeadExporter::class)->export($query, $data['columns'] ?? []);

                return response()->download($path, 'leads-'.now()->format('Y-m-d-His').'.xlsx')
                    ->deleteFileAfterSend();
            });
    }

    private function importAction(): Action
    {
        return Action::make('import_leads')
            ->label('Import from Excel')
            ->icon(Heroicon::OutlinedArrowUpTray)
            ->color('gray')
            ->visible(fn () => auth()->user()?->can('leads.import') ?? false)
            ->modalHeading('Import leads from Excel / CSV')
            ->modalDescription('The first row must be the header: Firm name, Phone, Email, City, State. Email is optional. Leads whose phone number already exists are skipped, nothing is overwritten.')
            ->modalSubmitActionLabel('Import leads')
            ->schema([
                FileUpload::make('file')
                    ->label('Excel (.xlsx) or CSV file')
                    ->acceptedFileTypes([
                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        'text/csv',
                        'text/plain',
                        'application/csv',
                    ])
                    ->maxSize(5120)
                    ->storeFiles(false)
                    ->required(),
            ])
            ->action(function (array $data) {
                abort_unless(auth()->user()?->can('leads.import'), 403);

                $file = is_array($data['file']) ? reset($data['file']) : $data['file'];

                try {
                    $result = app(LeadImporter::class)->import(
                        $file->getRealPath(),
                        $file->getClientOriginalExtension(),
                        auth()->user(),
                    );
                } catch (RuntimeException $e) {
                    Notification::make()->danger()->title('Import failed')->body($e->getMessage())->persistent()->send();

                    return;
                }

                $body = "{$result['imported']} lead(s) added, {$result['duplicates']} duplicate(s) skipped, {$result['invalid']} invalid row(s) skipped.";
                if ($result['messages'] !== []) {
                    $body .= "\n".implode("\n", array_slice($result['messages'], 0, 10));
                    if (count($result['messages']) > 10) {
                        $body .= "\n…and ".(count($result['messages']) - 10).' more.';
                    }
                }

                Notification::make()
                    ->success()
                    ->title('Leads imported')
                    ->body($body)
                    ->persistent()
                    ->send();
            });
    }
}

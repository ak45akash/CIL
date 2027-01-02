<?php

namespace App\Filament\Resources\Leads\Pages;

use App\Enums\SubFirm;
use App\Filament\Resources\Leads\LeadResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditLead extends EditRecord
{
    protected static string $resource = LeadResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        // The comments relation manager loads lazily in a separate request
        // without the ?firm= query string, so remember the firm picked in
        // the leads list here for it to read.
        session(['lead_firm' => $this->selectedFirm()->value]);
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    /** Big, clear submit button below the form. */
    protected function getSaveFormAction(): Action
    {
        return parent::getSaveFormAction()
            ->label('Save lead')
            ->size('lg');
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Lead saved';
    }

    public function selectedFirm(): SubFirm
    {
        return SubFirm::tryFrom((string) request('firm'))
            ?? SubFirm::tryFrom((string) session('lead_firm'))
            ?? SubFirm::CilIndia;
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $lead = $this->getRecord();
        // Open on the sub-firm that was picked in the leads list.
        $selectedFirm = $this->selectedFirm();
        $data['sub_firm'] = $selectedFirm->value;

        $selected = $lead->firmState($selectedFirm);
        $data['status'] = $selected->status->value;
        $data['follow_up_at'] = $selected->follow_up_at?->format('Y-m-d H:i:s');

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $record = parent::handleRecordUpdate($record, $data);
        LeadResource::saveFirmStates($record, $this->form->getRawState());

        return $record;
    }

    protected function afterSave(): void
    {
        // Refill from the database so the saved result shows immediately.
        $this->fillForm();
    }
}

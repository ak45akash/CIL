<?php

namespace App\Filament\Resources\Leads\Pages;

use App\Enums\SubFirm;
use App\Filament\Resources\Leads\LeadResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditLead extends EditRecord
{
    protected static string $resource = LeadResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $lead = $this->getRecord();
        // Open on the sub-firm that was picked in the leads list.
        $selectedFirm = SubFirm::tryFrom((string) request('firm')) ?? SubFirm::CilIndia;
        $data['sub_firm'] = $selectedFirm->value;

        foreach (SubFirm::cases() as $firm) {
            $state = $lead->firmState($firm);
            $data["stash_{$firm->value}_status"] = $state->status->value;
            $data["stash_{$firm->value}_follow_up_at"] = $state->follow_up_at?->format('Y-m-d H:i:s');
        }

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
}

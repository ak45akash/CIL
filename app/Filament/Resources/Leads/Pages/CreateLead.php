<?php

namespace App\Filament\Resources\Leads\Pages;

use App\Enums\SubFirm;
use App\Filament\Resources\Leads\LeadResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateLead extends CreateRecord
{
    protected static string $resource = LeadResource::class;

    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()->label('Save lead')->size('lg');
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Lead saved';
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        // Start on the sub-firm that was picked in the leads list.
        $data['sub_firm'] = SubFirm::tryFrom((string) request('firm'))?->value ?? SubFirm::CilIndia->value;
        session(['lead_firm' => $data['sub_firm']]);

        return $data;
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();
        $data['assigned_to'] ??= auth()->id();

        return $data;
    }

    protected function handleRecordCreation(array $data): Model
    {
        $lead = parent::handleRecordCreation($data);
        LeadResource::saveFirmStates($lead, $this->form->getRawState());

        return $lead;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('edit', [
            'record' => $this->getRecord(),
            'firm' => $this->form->getRawState()['sub_firm'] ?? SubFirm::CilIndia->value,
        ]);
    }
}

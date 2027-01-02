<?php

namespace App\Filament\Resources\Leads\Pages;

use App\Filament\Resources\Leads\LeadResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateLead extends CreateRecord
{
    protected static string $resource = LeadResource::class;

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
        return $this->getResource()::getUrl('edit', ['record' => $this->getRecord()]);
    }
}

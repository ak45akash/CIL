<?php
namespace App\Filament\Resources\CrmCallsMeetings\Pages;
use App\Filament\Resources\CrmCallsMeetings\CrmCallMeetingResource;
use Filament\Resources\Pages\CreateRecord;
class CreateCrmCallsMeeting extends CreateRecord
{
    protected static string $resource = CrmCallMeetingResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['lead_id'] = request('lead') ?: null;
        $data['firm'] = request('firm') ?: null;
        return $data;
    }
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();
        $data['assigned_to'] ??= auth()->id();
        return $data;
    }

}

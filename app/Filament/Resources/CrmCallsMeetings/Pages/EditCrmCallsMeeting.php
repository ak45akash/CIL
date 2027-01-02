<?php
namespace App\Filament\Resources\CrmCallsMeetings\Pages;
use App\Filament\Resources\CrmCallsMeetings\CrmCallMeetingResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
class EditCrmCallsMeeting extends EditRecord
{
    protected static string $resource = CrmCallMeetingResource::class;
    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}

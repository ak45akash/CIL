<?php
namespace App\Filament\Resources\CrmCallsMeetings\Pages;
use App\Filament\Resources\CrmCallsMeetings\CrmCallMeetingResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
class ListCrmCallsMeetings extends ListRecords
{
    protected static string $resource = CrmCallMeetingResource::class;
    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}

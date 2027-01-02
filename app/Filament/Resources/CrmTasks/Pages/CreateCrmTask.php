<?php
namespace App\Filament\Resources\CrmTasks\Pages;
use App\Filament\Resources\CrmTasks\CrmTaskResource;
use Filament\Resources\Pages\CreateRecord;
class CreateCrmTask extends CreateRecord
{
    protected static string $resource = CrmTaskResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        // Creating a task from a lead/customer pre-fills that lead and firm.
        $data['lead_id'] = request('lead') ?: null;
        $data['firm'] = request('firm') ?: null;
        $data['title'] = request('title') ?: null;
        return $data;
    }
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();
        $data['assigned_to'] ??= auth()->id();
        return $data;
    }

}

<?php

namespace App\Filament\Resources\Roles\Pages;

use App\Actions\Staff\UpdateRolePermissions;
use App\Filament\Resources\Roles\Pages\Concerns\MapsPermissionFields;
use App\Filament\Resources\Roles\RoleResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditRole extends EditRecord
{
    use MapsPermissionFields;

    protected static string $resource = RoleResource::class;

    /** Auditors may open the page read-only; saving is still checked by the policy. */
    protected function authorizeAccess(): void
    {
        abort_unless(static::getResource()::canView($this->getRecord()), 403);
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return [...$data, ...$this->permissionsToFields($this->getRecord()->permissions->pluck('name')->all())];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        if (isset($data['name']) && $data['name'] !== $record->name) {
            abort_unless(auth()->user()->can('update', $record), 403);
            $record->update(['name' => $data['name']]);
        }

        return app(UpdateRolePermissions::class)->handle(auth()->user(), $record, $this->fieldsToPermissions($data));
    }

    protected function getFormActions(): array
    {
        return auth()->user()->can('update', $this->getRecord()) ? parent::getFormActions() : [];
    }

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}

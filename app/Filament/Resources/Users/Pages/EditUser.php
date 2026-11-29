<?php

namespace App\Filament\Resources\Users\Pages;

use App\Actions\Staff\SaveStaffMember;
use App\Exceptions\LastSuperAdminException;
use App\Filament\Resources\Users\Tables\UsersTable;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var User $user */
        $user = $this->getRecord();
        $data['roles'] = $user->getRoleNames()->all();
        $data['direct_permissions'] = $user->getDirectPermissions()->pluck('name')->all();
        unset($data['password']);

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        try {
            return app(SaveStaffMember::class)->handle(
                actor: auth()->user(),
                staff: $record,
                attributes: collect($data)->only(['name', 'job_title', 'email', 'password'])->all(),
                roles: array_key_exists('roles', $data) ? $data['roles'] : null,
                directPermissions: array_key_exists('direct_permissions', $data) ? $data['direct_permissions'] : null,
            );
        } catch (LastSuperAdminException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
            $this->halt();
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            UsersTable::toggleActiveAction(),
            UsersTable::removeAction(),
            UsersTable::restoreAction(),
        ];
    }
}

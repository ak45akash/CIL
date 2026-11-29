<?php

namespace App\Filament\Resources\Users\Pages;

use App\Actions\Staff\SaveStaffMember;
use App\Exceptions\LastSuperAdminException;
use App\Filament\Resources\Users\UserResource;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        try {
            return app(SaveStaffMember::class)->handle(
                actor: auth()->user(),
                staff: null,
                attributes: collect($data)->only(['name', 'job_title', 'email', 'password'])->put('is_active', true)->all(),
                roles: $data['roles'] ?? null,
                directPermissions: $data['direct_permissions'] ?? null,
            );
        } catch (LastSuperAdminException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
            $this->halt();
        }
    }
}

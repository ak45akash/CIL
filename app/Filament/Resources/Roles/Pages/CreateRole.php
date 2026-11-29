<?php

namespace App\Filament\Resources\Roles\Pages;

use App\Actions\Staff\UpdateRolePermissions;
use App\Filament\Resources\Roles\Pages\Concerns\MapsPermissionFields;
use App\Filament\Resources\Roles\RoleResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class CreateRole extends CreateRecord
{
    use MapsPermissionFields;

    protected static string $resource = RoleResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return DB::transaction(function () use ($data) {
            $role = Role::create(['name' => $data['name'], 'guard_name' => 'web']);
            activity('staff')->performedOn($role)->event('role_created')->log("Role {$role->name} created");

            return app(UpdateRolePermissions::class)->handle(auth()->user(), $role, $this->fieldsToPermissions($data));
        });
    }
}

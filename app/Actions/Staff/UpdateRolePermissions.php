<?php

namespace App\Actions\Staff;

use App\Models\User;
use App\Support\Access\Permissions;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class UpdateRolePermissions
{
    /** @param list<string> $permissions */
    public function handle(User $actor, Role $role, array $permissions): Role
    {
        if ($actor->cannot('update', $role)) {
            throw new AuthorizationException;
        }

        $permissions = array_values(array_intersect($permissions, Permissions::all()));

        return DB::transaction(function () use ($role, $permissions) {
            $before = $role->permissions->pluck('name')->sort()->values()->all();
            $role->syncPermissions($permissions);
            $after = collect($permissions)->sort()->values()->all();

            if ($before !== $after) {
                activity('staff')->performedOn($role)->event('role_permissions_changed')
                    ->withProperties([
                        'added' => array_values(array_diff($after, $before)),
                        'removed' => array_values(array_diff($before, $after)),
                    ])
                    ->log("Permissions changed for role {$role->name}");
            }

            return $role;
        });
    }
}

<?php

namespace App\Policies;

use App\Enums\StaffRole;
use App\Models\User;
use Spatie\Permission\Models\Role;

/** Roles and their permissions can be viewed by auditors but changed only by Super Admins. */
class RolePolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('roles.view');
    }

    public function view(User $actor, Role $role): bool
    {
        return $actor->can('roles.view');
    }

    public function create(User $actor): bool
    {
        return $actor->isSuperAdmin();
    }

    public function update(User $actor, Role $role): bool
    {
        // Super Admin always holds every permission; it is not editable.
        return $actor->isSuperAdmin() && $role->name !== StaffRole::SuperAdmin->value;
    }

    public function delete(User $actor, Role $role): bool
    {
        return $actor->isSuperAdmin()
            && ! StaffRole::isSystemRole($role->name)
            && ! $role->users()->exists();
    }

    public function deleteAny(User $actor): bool
    {
        return false;
    }
}

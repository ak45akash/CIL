<?php

namespace App\Policies;

use App\Models\User;
use App\Support\Access\SuperAdminGuard;

/**
 * Staff accounts. Only Super Admins can change roles/permissions or touch
 * another Super Admin's account, so lower roles can never escalate.
 */
class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('staff.view');
    }

    public function view(User $actor, User $staff): bool
    {
        // Super Admin accounts are hidden from everyone else, Admin included.
        return $actor->is($staff) || ($actor->can('staff.view') && $this->mayManage($actor, $staff));
    }

    public function create(User $actor): bool
    {
        return $actor->can('staff.create');
    }

    public function update(User $actor, User $staff): bool
    {
        return $actor->can('staff.update') && $this->mayManage($actor, $staff);
    }

    /** Change roles and direct permissions. Super Admin only, never on yourself. */
    public function assignRoles(User $actor, ?User $staff = null): bool
    {
        return $actor->isSuperAdmin() && ($staff === null || ! $actor->is($staff));
    }

    public function deactivate(User $actor, User $staff): bool
    {
        return $actor->can('staff.deactivate')
            && ! $actor->is($staff)
            && $this->mayManage($actor, $staff)
            && ! ($staff->is_active && SuperAdminGuard::isLastActiveSuperAdmin($staff));
    }

    public function delete(User $actor, User $staff): bool
    {
        return $actor->can('staff.delete')
            && ! $actor->is($staff)
            && $this->mayManage($actor, $staff)
            && ! SuperAdminGuard::isLastActiveSuperAdmin($staff);
    }

    public function deleteAny(User $actor): bool
    {
        return false; // remove staff one at a time so every guard runs
    }

    /** Remove is permanent, so there is nothing to restore. */
    public function restore(User $actor, User $staff): bool
    {
        return false;
    }

    public function restoreAny(User $actor): bool
    {
        return false;
    }

    /** Remove deletes the account for good; same guard as delete. */
    public function forceDelete(User $actor, User $staff): bool
    {
        return $this->delete($actor, $staff);
    }

    public function forceDeleteAny(User $actor): bool
    {
        return false;
    }

    private function mayManage(User $actor, User $staff): bool
    {
        return $actor->isSuperAdmin() || ! $staff->isSuperAdmin();
    }
}

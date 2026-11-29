<?php

namespace App\Actions\Staff;

use App\Models\User;
use App\Support\Access\SuperAdminGuard;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/** Soft-deletes a staff account so the audit trail keeps its name. */
class RemoveStaffMember
{
    public function handle(User $actor, User $staff): void
    {
        if ($actor->cannot('delete', $staff)) {
            throw new AuthorizationException;
        }

        SuperAdminGuard::protect(function () use ($staff) {
            $staff->delete();
            DB::table(config('session.table', 'sessions'))->where('user_id', $staff->getKey())->delete();
        });
    }
}

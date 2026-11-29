<?php

namespace App\Actions\Staff;

use App\Models\User;
use App\Support\Access\SuperAdminGuard;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class SetStaffActive
{
    public function handle(User $actor, User $staff, bool $active): User
    {
        if ($actor->cannot('deactivate', $staff) && ! ($active && $actor->can('staff.deactivate') && ! $actor->is($staff))) {
            throw new AuthorizationException;
        }

        return SuperAdminGuard::protect(function () use ($staff, $active) {
            $staff->forceFill(['is_active' => $active])->save();

            if (! $active) {
                // Sign the account out everywhere.
                $staff->forceFill(['remember_token' => null])->saveQuietly();
                DB::table(config('session.table', 'sessions'))->where('user_id', $staff->getKey())->delete();
            }

            return $staff;
        });
    }
}

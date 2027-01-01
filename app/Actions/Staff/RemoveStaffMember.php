<?php

namespace App\Actions\Staff;

use App\Models\User;
use App\Support\Access\SuperAdminGuard;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/**
 * Permanently removes a staff account from the database.
 *
 * Deactivate is the reversible option (the account stays, sign-in stops).
 * Remove is final: the user row is deleted and cannot be restored. Their
 * activity history is kept, but it no longer carries their name or email —
 * it reads as "Removed staff" so the audit trail does not break.
 */
class RemoveStaffMember
{
    public function handle(User $actor, User $staff): void
    {
        if ($actor->cannot('delete', $staff)) {
            throw new AuthorizationException;
        }

        SuperAdminGuard::protect(function () use ($staff) {
            $staffId = $staff->getKey();
            $morphClass = $staff->getMorphClass();

            DB::table(config('session.table', 'sessions'))->where('user_id', $staffId)->delete();
            DB::table('password_reset_tokens')->where('email', $staff->email)->delete();

            $staff->forceDelete();

            // Keep the history, drop the identity: rows this person caused or
            // that were about them now read as "Removed staff".
            DB::table('activity_log')
                ->where(function ($query) use ($morphClass, $staffId) {
                    $query->where(fn ($q) => $q->where('causer_type', $morphClass)->where('causer_id', $staffId))
                        ->orWhere(fn ($q) => $q->where('subject_type', $morphClass)->where('subject_id', $staffId));
                })
                ->orderBy('id')
                ->chunkById(200, function ($rows) use ($morphClass, $staffId) {
                    foreach ($rows as $row) {
                        $properties = json_decode($row->properties ?? '[]', true) ?: [];
                        $properties['removed_staff'] = 'Removed staff';

                        DB::table('activity_log')->where('id', $row->id)->update([
                            'causer_id' => $row->causer_type === $morphClass && (int) $row->causer_id === (int) $staffId ? null : $row->causer_id,
                            'subject_id' => $row->subject_type === $morphClass && (int) $row->subject_id === (int) $staffId ? null : $row->subject_id,
                            'attribute_changes' => $row->subject_type === $morphClass && (int) $row->subject_id === (int) $staffId ? null : $row->attribute_changes,
                            'properties' => json_encode($properties),
                        ]);
                    }
                });
        });
    }
}

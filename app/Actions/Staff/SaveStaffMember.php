<?php

namespace App\Actions\Staff;

use App\Models\User;
use App\Support\Access\Permissions;
use App\Support\Access\SuperAdminGuard;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Creates or updates a staff account, including roles and direct permissions.
 * Used by the admin panel (and later by any staff API) so the same rules apply.
 */
class SaveStaffMember
{
    /**
     * @param  array{name: string, email: string, job_title?: ?string, password?: ?string, is_active?: bool}  $attributes
     * @param  list<string>|null  $roles  null = leave unchanged
     * @param  list<string>|null  $directPermissions  null = leave unchanged
     */
    public function handle(User $actor, ?User $staff, array $attributes, ?array $roles = null, ?array $directPermissions = null): User
    {
        $creating = $staff === null;

        if ($creating ? $actor->cannot('create', User::class) : $actor->cannot('update', $staff)) {
            throw new AuthorizationException;
        }

        if (($roles !== null || $directPermissions !== null) && $actor->cannot('assignRoles', [User::class, $staff])) {
            throw new AuthorizationException('Only a Super Admin can change roles and permissions, and not on their own account.');
        }

        if (! $creating && array_key_exists('is_active', $attributes) && $attributes['is_active'] !== $staff->is_active
            && $actor->cannot('deactivate', $staff)) {
            throw new AuthorizationException;
        }

        if ($directPermissions !== null) {
            $directPermissions = array_values(array_intersect($directPermissions, Permissions::all()));
        }

        $staff = SuperAdminGuard::protect(function () use ($staff, $attributes, $roles, $directPermissions, $creating) {
            $attributes['email'] = strtolower(trim($attributes['email']));

            if (blank($attributes['password'] ?? null)) {
                unset($attributes['password']);
            }

            $staff ??= new User(['is_active' => true]);
            $staff->fill($attributes)->save();

            if ($creating) {
                $staff->forceFill(['email_verified_at' => now()])->saveQuietly();
            }

            if ($roles !== null) {
                $before = $staff->getRoleNames()->sort()->values()->all();
                $staff->syncRoles($roles);
                $after = $staff->fresh()->getRoleNames()->sort()->values()->all();

                if ($before !== $after) {
                    activity('staff')->performedOn($staff)->event('roles_changed')
                        ->withProperties(['old' => $before, 'new' => $after])
                        ->log('Roles changed');
                }
            }

            if ($directPermissions !== null) {
                $before = $staff->getDirectPermissions()->pluck('name')->sort()->values()->all();
                $staff->syncPermissions($directPermissions);
                $after = collect($directPermissions)->sort()->values()->all();

                if ($before !== $after) {
                    activity('staff')->performedOn($staff)->event('permissions_changed')
                        ->withProperties(['old' => $before, 'new' => $after])
                        ->log('Direct permissions changed');
                }
            }

            if (array_key_exists('password', $attributes) && ! $creating) {
                activity('staff')->performedOn($staff)->event('password_changed')->log('Password changed');
            }

            return $staff;
        });

        if ($creating) {
            // New staff get a welcome/invite email with the login link and a
            // set-password link. They show as "Invited" in the staff list
            // until their first sign-in makes them "Active".
            app(SendStaffInvite::class)->send($staff);
        }

        return $staff;
    }
}

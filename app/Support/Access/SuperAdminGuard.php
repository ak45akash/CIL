<?php

namespace App\Support\Access;

use App\Enums\StaffRole;
use App\Exceptions\LastSuperAdminException;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Guarantees at least one active Super Admin always exists.
 *
 * Every change that could remove the last one (delete, deactivate, role
 * removal) runs inside a transaction: the Super Admin rows are locked, the
 * change is applied, and the transaction is rolled back if no active Super
 * Admin would remain. This holds no matter which UI or code path calls it.
 */
final class SuperAdminGuard
{
    /**
     * @template T
     *
     * @param  Closure(): T  $change
     * @return T
     *
     * @throws LastSuperAdminException
     */
    public static function protect(Closure $change): mixed
    {
        return DB::transaction(function () use ($change) {
            self::activeSuperAdminQuery()->lockForUpdate()->pluck('users.id');

            $result = $change();

            if (! self::activeSuperAdminQuery()->exists()) {
                throw LastSuperAdminException::make();
            }

            return $result;
        });
    }

    public static function activeSuperAdminCount(): int
    {
        return self::activeSuperAdminQuery()->count();
    }

    /** Would this user be the only active Super Admin left after losing access? */
    public static function isLastActiveSuperAdmin(User $user): bool
    {
        // Use the stored state: during an "updating" event is_active already holds the new value.
        $wasActive = (bool) $user->getOriginal('is_active', $user->is_active)
            && $user->getOriginal('deleted_at') === null;

        return $wasActive
            && $user->isSuperAdmin()
            && ! self::activeSuperAdminQuery()->whereKeyNot($user->getKey())->exists();
    }

    private static function activeSuperAdminQuery()
    {
        // Query the pivot directly so the check never reads a stale role cache.
        return User::query()
            ->where('users.is_active', true)
            ->whereNull('users.deleted_at')
            ->whereExists(function ($query) {
                $tables = config('permission.table_names');
                $columns = config('permission.column_names');

                $query->select(DB::raw(1))
                    ->from($tables['model_has_roles'])
                    ->join($tables['roles'], $tables['roles'].'.id', '=', $tables['model_has_roles'].'.'.app(\Spatie\Permission\PermissionRegistrar::class)->pivotRole)
                    ->whereColumn($tables['model_has_roles'].'.'.$columns['model_morph_key'], 'users.id')
                    ->where($tables['model_has_roles'].'.model_type', (new User)->getMorphClass())
                    ->where($tables['roles'].'.name', StaffRole::SuperAdmin->value);
            });
    }
}

<?php

namespace Database\Seeders;

use App\Enums\StaffRole;
use App\Support\Access\Permissions;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Idempotent: safe to run on every deploy.
 *
 * - Creates any missing permissions from App\Support\Access\Permissions.
 * - Creates missing built-in roles with their default permissions.
 * - Keeps Super Admin holding every permission.
 * - Does NOT reset permissions a Super Admin has customised on other roles,
 *   unless run with --reset (RESET_ROLE_PERMISSIONS=true).
 */
class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (Permissions::all() as $name) {
            Permission::findOrCreate($name, 'web');
        }

        $reset = filter_var(env('RESET_ROLE_PERMISSIONS', false), FILTER_VALIDATE_BOOL);

        foreach (StaffRole::cases() as $staffRole) {
            $role = Role::where('name', $staffRole->value)->where('guard_name', 'web')->first();
            $isNew = $role === null;
            $role ??= Role::create(['name' => $staffRole->value, 'guard_name' => 'web']);

            if ($isNew || $reset || $staffRole === StaffRole::SuperAdmin) {
                $role->syncPermissions($staffRole->defaultPermissions());
            }
        }

        // Remove permissions that no longer exist in the catalogue.
        Permission::whereNotIn('name', Permissions::all())->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}

<?php

namespace Database\Seeders;

use App\Enums\StaffRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * LOCAL DEVELOPMENT ONLY: one demo account per role, e.g. super_admin@cil.test.
 * The shared password comes from LOCAL_DEMO_PASSWORD in .env. Never runs in
 * production (see DatabaseSeeder); production admins are created with
 * `php artisan cil:create-super-admin`.
 */
class LocalDemoStaffSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('LocalDemoStaffSeeder may only run in the local environment.');
        }

        $password = env('LOCAL_DEMO_PASSWORD');

        if (blank($password)) {
            $this->command?->warn('LOCAL_DEMO_PASSWORD is not set; skipping demo staff.');

            return;
        }

        foreach (StaffRole::cases() as $role) {
            $user = User::firstOrCreate(
                ['email' => "{$role->value}@cil.test"],
                ['name' => "Demo {$role->label()}", 'password' => $password, 'is_active' => true],
            );
            $user->forceFill(['email_verified_at' => now()])->saveQuietly();
            $user->syncRoles([$role->value]);
        }

        $this->command?->info('Demo staff ready: <role>@cil.test (password = LOCAL_DEMO_PASSWORD).');
    }
}

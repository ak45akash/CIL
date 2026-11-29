<?php

namespace Tests\Feature\Access;

use App\Enums\StaffRole;
use App\Support\Access\Permissions;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RolesSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_all_roles_and_permissions_and_is_idempotent(): void
    {
        $this->seedAccess();
        $this->seedAccess();

        $this->assertSame(count(Permissions::all()), Permission::count());
        $this->assertSame(count(StaffRole::cases()), Role::count());
        $this->assertCount(count(Permissions::all()), Role::findByName('super_admin')->permissions);
    }

    public function test_reseeding_keeps_customised_role_permissions(): void
    {
        $this->seedAccess();
        $editor = Role::findByName(StaffRole::BlogEditor->value);
        $editor->revokePermissionTo('blog.delete');

        $this->seed(RolesAndPermissionsSeeder::class);

        $this->assertFalse($editor->fresh()->hasPermissionTo('blog.delete'));
    }
}

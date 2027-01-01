<?php

namespace Tests\Feature\Access;

use App\Actions\Staff\RemoveStaffMember;
use App\Actions\Staff\SetStaffActive;
use App\Enums\StaffRole;
use App\Exceptions\LastSuperAdminException;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuperAdminProtectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccess();
    }

    public function test_last_super_admin_cannot_be_deleted(): void
    {
        $admin = $this->staff(StaffRole::SuperAdmin);

        $this->expectException(LastSuperAdminException::class);
        $admin->delete();
    }

    public function test_last_super_admin_cannot_be_deactivated_directly(): void
    {
        $admin = $this->staff(StaffRole::SuperAdmin);

        try {
            $admin->update(['is_active' => false]);
            $this->fail('Expected LastSuperAdminException');
        } catch (LastSuperAdminException) {
            $this->assertTrue($admin->fresh()->is_active);
        }
    }

    public function test_last_super_admin_role_cannot_be_removed_and_change_is_rolled_back(): void
    {
        $admin = $this->staff(StaffRole::SuperAdmin);

        foreach ([fn () => $admin->syncRoles(['blog_editor']), fn () => $admin->removeRole('super_admin')] as $change) {
            try {
                $change();
                $this->fail('Expected LastSuperAdminException');
            } catch (LastSuperAdminException) {
                $this->assertTrue($admin->fresh()->isSuperAdmin());
            }
        }
    }

    public function test_inactive_super_admin_does_not_count(): void
    {
        $active = $this->staff(StaffRole::SuperAdmin);
        $this->staff(StaffRole::SuperAdmin, ['is_active' => false]);

        $this->expectException(LastSuperAdminException::class);
        $active->delete();
    }

    public function test_super_admin_can_be_removed_when_another_is_active(): void
    {
        $first = $this->staff(StaffRole::SuperAdmin);
        $second = $this->staff(StaffRole::SuperAdmin);

        app(RemoveStaffMember::class)->handle($second, $first);

        // Remove is permanent: the row is gone from the database.
        $this->assertDatabaseMissing('users', ['id' => $first->id]);
    }

    public function test_actions_refuse_to_act_on_yourself(): void
    {
        $first = $this->staff(StaffRole::SuperAdmin);
        $this->staff(StaffRole::SuperAdmin);

        $this->expectException(\Illuminate\Auth\Access\AuthorizationException::class);
        app(SetStaffActive::class)->handle($first, $first, false);
    }

    public function test_deactivating_signs_the_user_out_everywhere(): void
    {
        $admin = $this->staff(StaffRole::SuperAdmin);
        $editor = $this->staff(StaffRole::BlogEditor);
        \DB::table('sessions')->insert(['id' => 'abc', 'user_id' => $editor->id, 'payload' => '', 'last_activity' => time()]);

        app(SetStaffActive::class)->handle($admin, $editor, false);

        $this->assertFalse($editor->fresh()->is_active);
        $this->assertDatabaseMissing('sessions', ['user_id' => $editor->id]);
    }
}

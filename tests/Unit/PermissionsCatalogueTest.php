<?php

namespace Tests\Unit;

use App\Enums\StaffRole;
use App\Support\Access\Permissions;
use PHPUnit\Framework\TestCase;

class PermissionsCatalogueTest extends TestCase
{
    public function test_permission_names_are_unique_and_well_formed(): void
    {
        $all = Permissions::all();

        $this->assertSame($all, array_values(array_unique($all)));
        foreach ($all as $name) {
            $this->assertMatchesRegularExpression('/^[a-z]+\.[a-z_]+$/', $name);
        }
    }

    public function test_every_role_default_uses_known_permissions(): void
    {
        foreach (StaffRole::cases() as $role) {
            $this->assertSame([], array_diff($role->defaultPermissions(), Permissions::all()), $role->value);
        }
    }

    public function test_auditor_is_read_only(): void
    {
        foreach (StaffRole::Auditor->defaultPermissions() as $permission) {
            $this->assertTrue(
                str_ends_with($permission, '.view') || in_array($permission, ['system.health', 'system.seo'], true),
                "Auditor should not have {$permission}",
            );
        }
    }

    public function test_only_super_admin_and_admin_get_staff_management_by_default(): void
    {
        foreach (StaffRole::cases() as $role) {
            if (in_array($role, [StaffRole::SuperAdmin, StaffRole::Admin], true)) {
                continue;
            }

            $this->assertEmpty(
                array_intersect($role->defaultPermissions(), ['staff.create', 'staff.update', 'staff.deactivate', 'staff.delete']),
                $role->value,
            );
        }

        // Admin holds every permission except System Health and the Leads
        // section (Super Admin only for now); the Excel download permission
        // is ready with Admin for when the section opens up.
        $this->assertSame(
            array_values(array_diff(Permissions::all(), ['system.health', ...Permissions::for(['leads'], ['view', 'create', 'update', 'import', 'delete'])])),
            StaffRole::Admin->defaultPermissions(),
        );
        $this->assertContains('leads.export', StaffRole::Admin->defaultPermissions());
        $this->assertSame([], StaffRole::HelpDesk->defaultPermissions());
    }
}

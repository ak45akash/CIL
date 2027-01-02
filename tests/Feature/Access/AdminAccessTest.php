<?php

namespace Tests\Feature\Access;

use App\Actions\Staff\SaveStaffMember;
use App\Enums\StaffRole;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use App\Support\Access\Permissions;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccess();
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk()->assertSee('images/brand/cil-logo.png');
    }

    public function test_auth_pages_are_available(): void
    {
        $this->get('/admin/password-reset/request')->assertOk();
        $this->get('/admin/register')->assertNotFound();

        $user = User::factory()->withRole(StaffRole::SuperAdmin)->create();
        $this->actingAs($user)->get('/admin/profile')->assertOk();
    }

    public function test_certificate_form_is_simple_by_default_and_details_are_opt_in(): void
    {
        $admin = User::factory()->withRole(StaffRole::SuperAdmin)->create();

        // Default: only the file upload, no details fields, no CSV import.
        $this->actingAs($admin)->get('/admin/certificates/create')->assertOk()
            ->assertSee('Certificate JPEG image or PDF file')
            ->assertDontSee('Certificate details');
        $this->actingAs($admin)->get('/admin/certificates')->assertOk()
            ->assertDontSee('Bulk import (CSV)');

        app(\App\Support\SiteSettings::class)->save(['certificate_details_enabled' => '1']);

        $this->actingAs($admin)->get('/admin/certificates/create')->assertOk()
            ->assertSee('Certificate details');
        $this->actingAs($admin)->get('/admin/certificates')->assertOk()
            ->assertSee('Bulk import (CSV)');
    }

    public function test_bulk_uploads_allow_many_files_at_once(): void
    {
        $field = \App\Filament\Resources\MediaFiles\Actions\MediaUploadFields::file('files', multiple: true);

        $this->assertGreaterThanOrEqual(100, $field->getMaxFiles());
        $this->assertGreaterThan(3, $field->getMaxParallelUploads());
        $this->assertGreaterThanOrEqual(10000, config('videography.import_max_rows'));
        $this->assertGreaterThanOrEqual(10000, config('certificates.import_max_rows'));
    }

    public function test_admin_has_dark_mode_and_a_one_click_theme_toggle(): void
    {
        $user = User::factory()->withRole(StaffRole::BlogEditor)->create();

        $this->actingAs($user)->get('/admin')->assertOk()
            ->assertSee('data-theme-toggle', false)
            ->assertSee('images/brand/cil-logo-dark.png');
    }

    public function test_inactive_staff_and_staff_without_roles_cannot_use_the_panel(): void
    {
        $inactive = User::factory()->inactive()->withRole(StaffRole::BlogEditor)->create();
        $noRole = User::factory()->create();

        $this->actingAs($inactive)->get('/admin')->assertForbidden();
        $this->actingAs($noRole)->get('/admin')->assertForbidden();
    }

    /** @return array<string, array{StaffRole, string, int}> */
    public static function pageAccess(): array
    {
        return [
            'super admin sees staff' => [StaffRole::SuperAdmin, '/admin/staff', 200],
            'super admin sees roles' => [StaffRole::SuperAdmin, '/admin/roles', 200],
            'super admin sees activity' => [StaffRole::SuperAdmin, '/admin/activities', 200],
            'super admin can add staff' => [StaffRole::SuperAdmin, '/admin/staff/create', 200],
            'auditor sees staff' => [StaffRole::Auditor, '/admin/staff', 200],
            'auditor sees activity' => [StaffRole::Auditor, '/admin/activities', 200],
            'auditor cannot add staff' => [StaffRole::Auditor, '/admin/staff/create', 403],
            'auditor cannot create roles' => [StaffRole::Auditor, '/admin/roles/create', 403],
            'blog editor cannot see staff' => [StaffRole::BlogEditor, '/admin/staff', 403],
            'blog editor cannot see roles' => [StaffRole::BlogEditor, '/admin/roles', 403],
            'blog editor cannot see activity' => [StaffRole::BlogEditor, '/admin/activities', 403],
            'media manager cannot see staff' => [StaffRole::MediaManager, '/admin/staff', 403],
            'blog editor reaches dashboard' => [StaffRole::BlogEditor, '/admin', 200],
        ];
    }

    #[DataProvider('pageAccess')]
    public function test_pages_are_authorised_server_side(StaffRole $role, string $url, int $status): void
    {
        $this->actingAs($this->staff($role))->get($url)->assertStatus($status);
    }

    public function test_auditor_can_open_a_role_read_only(): void
    {
        $role = \Spatie\Permission\Models\Role::findByName('blog_editor');

        $this->actingAs($this->staff(StaffRole::Auditor))
            ->get("/admin/roles/{$role->id}/edit")
            ->assertOk()
            ->assertDontSee('Save changes');
    }

    public function test_admin_role_has_every_permission_except_system_health_and_cannot_see_super_admin(): void
    {
        $superAdmin = $this->staff(StaffRole::SuperAdmin, ['name' => 'Hidden Boss', 'email' => 'hidden-boss@example.com']);
        $admin = $this->staff(StaffRole::Admin, ['name' => 'Regular Admin', 'email' => 'regular-admin@example.com']);
        $editor = $this->staff(StaffRole::BlogEditor);

        foreach (Permissions::all() as $permission) {
            $expected = $permission !== 'system.health' && ! (str_starts_with($permission, 'leads.') && $permission !== 'leads.export');
            $this->assertSame($expected, $admin->can($permission), "Admin permission: {$permission}");
        }

        $this->actingAs($admin)->get('/admin/health')->assertForbidden();
        $this->actingAs($admin)->get('/admin')->assertOk()->assertDontSee('System Health');
        $this->actingAs($admin)->get('/admin/certificates')->assertOk();
        $this->actingAs($admin)->get('/admin/staff')->assertOk()
            ->assertDontSee('Hidden Boss')
            ->assertDontSee('hidden-boss@example.com');

        Livewire::test(ListUsers::class)
            ->assertCanSeeTableRecords([$admin, $editor])
            ->assertCanNotSeeTableRecords([$superAdmin]);

        // No touching the Super Admin, and no promoting yourself.
        $this->assertFalse($admin->can('view', $superAdmin));
        $this->assertFalse($admin->can('update', $superAdmin));
        $this->assertFalse($admin->can('delete', $superAdmin));
        $this->assertContains($this->actingAs($admin)->get("/admin/staff/{$superAdmin->id}/edit")->status(), [403, 404]);

        try {
            app(SaveStaffMember::class)->handle($admin, $admin, ['name' => $admin->name, 'email' => $admin->email], ['super_admin']);
            $this->fail('Admin must not be able to give themselves the Super Admin role.');
        } catch (AuthorizationException) {
            $this->assertFalse($admin->fresh()->isSuperAdmin());
        }

        // Super Admin still sees everyone and the health page.
        $this->actingAs($superAdmin)->get('/admin/health')->assertOk();
        Livewire::test(ListUsers::class)->assertCanSeeTableRecords([$superAdmin, $admin, $editor]);
    }

    public function test_only_super_admin_can_edit_a_super_admin(): void
    {
        $admin = $this->staff(StaffRole::SuperAdmin);
        $manager = $this->staff(StaffRole::Auditor);
        $manager->givePermissionTo(['staff.update']);

        // Super Admin accounts are hidden from everyone else, so the edit
        // page does not even resolve for a non-Super-Admin.
        $this->actingAs($manager)->get("/admin/staff/{$admin->id}/edit")->assertNotFound();
        $this->actingAs($this->staff(StaffRole::SuperAdmin))->get("/admin/staff/{$admin->id}/edit")->assertOk();
    }
}

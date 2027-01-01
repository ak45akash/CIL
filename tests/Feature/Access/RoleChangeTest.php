<?php

namespace Tests\Feature\Access;

use App\Actions\Staff\UpdateRolePermissions;
use App\Enums\StaffRole;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\Certificates\Certificate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Role changes made in the admin panel must land in the database and the
 * user's real permissions must follow the new role immediately.
 */
class RoleChangeTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccess();
        $this->superAdmin = $this->staff(StaffRole::SuperAdmin, [
            'name' => 'Hidden Boss',
            'email' => 'hidden-boss@iakash.dev',
        ]);
        $this->actingAs($this->superAdmin);
    }

    private function roleNamesInDatabase(User $user): array
    {
        return DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('model_has_roles.model_id', $user->id)
            ->pluck('roles.name')
            ->all();
    }

    public function test_role_change_in_admin_panel_reflects_in_database_and_permissions(): void
    {
        Mail::fake();

        // 1. Create the test user as Website Content Editor.
        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'XYZ Test',
                'email' => 'xyz-test@iakash.dev',
                'password' => 'a-secure-pass-123',
                'roles' => ['content_editor'],
                'direct_permissions' => [],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $user = User::where('email', 'xyz-test@iakash.dev')->firstOrFail();
        $this->assertSame(['content_editor'], $this->roleNamesInDatabase($user));

        // Content Editor: pages yes, certificates untouched, no staff/health.
        $this->assertTrue($user->can('pages.update'));
        $this->assertFalse($user->can('certificates.view'));
        $this->assertFalse($user->can('certificates.update'));
        $this->assertFalse($user->can('certificates.delete'));
        $this->assertFalse($user->can('staff.view'));
        $this->actingAs($user)->get('/admin/certificates')->assertForbidden();
        $this->actingAs($user)->get('/admin/health')->assertForbidden();

        // 2. Promote to Admin from the admin panel.
        $this->actingAs($this->superAdmin);
        Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])
            ->fillForm(['roles' => ['admin']])
            ->call('save')
            ->assertHasNoFormErrors();

        $user = $user->fresh();
        $this->assertSame(['admin'], $this->roleNamesInDatabase($user));
        $this->assertTrue($user->hasRole('admin'));
        $this->assertFalse($user->hasRole('content_editor'));

        // Admin: certificates incl. real delete, staff list, but never
        // System Health and never sees the Super Admin.
        $this->assertTrue($user->can('certificates.delete'));
        $this->assertTrue($user->can('staff.view'));
        $this->assertFalse($user->can('system.health'));
        $this->actingAs($user)->get('/admin/certificates')->assertOk();
        $this->actingAs($user)->get('/admin/health')->assertForbidden();
        $this->actingAs($user)->get('/admin/staff')->assertOk()
            ->assertDontSee('hidden-boss@iakash.dev');
        Livewire::test(ListUsers::class)
            ->assertCanSeeTableRecords([$user])
            ->assertCanNotSeeTableRecords([$this->superAdmin]);

        // 3. Move to Certificate Manager from the admin panel.
        $this->actingAs($this->superAdmin);
        Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])
            ->fillForm(['roles' => ['certificate_manager']])
            ->call('save')
            ->assertHasNoFormErrors();

        $user = $user->fresh();
        $this->assertSame(['certificate_manager'], $this->roleNamesInDatabase($user));

        // Certificate Manager: manages certificates, but real delete is gone;
        // only a deletion request (unpublish for Admin review) is allowed.
        $certificate = new Certificate;
        $this->assertTrue($user->can('certificates.update'));
        $this->assertTrue($user->can('certificates.request_delete'));
        $this->assertFalse($user->can('certificates.delete'));
        $this->assertFalse($user->can('delete', $certificate));
        $this->assertTrue($user->can('requestDelete', $certificate));
        $this->assertFalse($user->can('staff.view'));
        $this->actingAs($user)->get('/admin/certificates')->assertOk();
        $this->actingAs($user)->get('/admin/staff')->assertForbidden();
        $this->actingAs($user)->get('/admin/health')->assertForbidden();

        // Cleanup: the test user goes away again.
        $this->actingAs($this->superAdmin);
        $user->delete();
        $this->assertSoftDeleted($user);
    }

    public function test_changing_role_permissions_takes_real_effect(): void
    {
        $editor = $this->staff(StaffRole::ContentEditor);
        $this->assertFalse($editor->can('certificates.view'));

        $role = Role::findByName('content_editor');
        $permissions = $role->permissions->pluck('name')->all();

        // Grant certificates.view to the role: the user gains it at once.
        app(UpdateRolePermissions::class)->handle(
            $this->superAdmin,
            $role,
            [...$permissions, 'certificates.view'],
        );
        $this->assertTrue($editor->fresh()->can('certificates.view'));
        $this->actingAs($editor)->get('/admin/certificates')->assertOk();

        // Take it away again: access closes again.
        $this->actingAs($this->superAdmin);
        app(UpdateRolePermissions::class)->handle($this->superAdmin, $role, $permissions);
        $this->assertFalse($editor->fresh()->can('certificates.view'));
        $this->actingAs($editor)->get('/admin/certificates')->assertForbidden();
    }
}

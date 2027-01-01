<?php

namespace Tests\Feature\Access;

use App\Actions\Staff\SaveStaffMember;
use App\Enums\StaffRole;
use App\Mail\StaffWelcome;
use Illuminate\Support\Facades\Mail;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class StaffManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccess();
        $this->admin = $this->staff(StaffRole::SuperAdmin);
        $this->actingAs($this->admin);
    }

    public function test_super_admin_adds_a_staff_member_with_roles(): void
    {
        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Priya Shah',
                'email' => 'Priya@Example.com',
                'password' => 'a-secure-pass-123',
                'roles' => ['certificate_manager'],
                'direct_permissions' => ['blog.view'],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $user = User::where('email', 'priya@example.com')->firstOrFail();
        $this->assertTrue($user->hasRole('certificate_manager'));
        $this->assertTrue($user->can('blog.view'));
        $this->assertTrue($user->is_active);
    }

    public function test_new_staff_member_receives_a_welcome_email(): void
    {
        Mail::fake();

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Priya Shah',
                'email' => 'priya@example.com',
                'password' => 'a-secure-pass-123',
                'roles' => ['content_editor'],
                'direct_permissions' => [],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        Mail::assertSent(StaffWelcome::class, function (StaffWelcome $mail) {
            return $mail->hasTo('priya@example.com')
                && str_contains($mail->loginUrl, '/admin/login')
                && str_contains($mail->setPasswordUrl, 'password-reset')
                && $mail->roleLabels === 'Website Content Editor';
        });
    }

    public function test_welcome_email_set_password_link_opens_and_sets_the_password(): void
    {
        Mail::fake();

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Priya Shah',
                'email' => 'priya@example.com',
                'password' => 'a-secure-pass-123',
                'roles' => ['content_editor'],
                'direct_permissions' => [],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $setPasswordUrl = null;
        Mail::assertSent(StaffWelcome::class, function (StaffWelcome $mail) use (&$setPasswordUrl) {
            $setPasswordUrl = $mail->setPasswordUrl;

            return true;
        });

        // Filament's reset page rejects unsigned links with 403.
        $this->assertStringContainsString('signature=', (string) $setPasswordUrl);

        auth()->logout();
        $this->get($setPasswordUrl)->assertOk();

        parse_str((string) parse_url((string) $setPasswordUrl, PHP_URL_QUERY), $query);

        Livewire::test(\Filament\Auth\Pages\PasswordReset\ResetPassword::class, [
            'email' => $query['email'],
            'token' => $query['token'],
        ])
            ->fillForm([
                'password' => 'my-own-new-pass-789',
                'passwordConfirmation' => 'my-own-new-pass-789',
            ])
            ->call('resetPassword')
            ->assertHasNoFormErrors();

        $this->assertTrue(auth()->attempt([
            'email' => 'priya@example.com',
            'password' => 'my-own-new-pass-789',
        ]));
    }

    public function test_weak_passwords_and_missing_roles_are_rejected(): void
    {
        Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'X', 'email' => 'x@example.com', 'password' => 'short', 'roles' => []])
            ->call('create')
            ->assertHasFormErrors(['password', 'roles']);
    }

    public function test_super_admin_cannot_change_own_roles(): void
    {
        $this->expectException(AuthorizationException::class);

        app(SaveStaffMember::class)->handle($this->admin, $this->admin, ['name' => 'A', 'email' => $this->admin->email], ['blog_editor']);
    }

    public function test_non_super_admin_cannot_assign_roles_even_with_staff_permissions(): void
    {
        $manager = $this->staff(StaffRole::Auditor);
        $manager->givePermissionTo(['staff.create', 'staff.update']);
        $target = $this->staff(StaffRole::BlogEditor);

        $this->expectException(AuthorizationException::class);

        app(SaveStaffMember::class)->handle($manager, $target, ['name' => $target->name, 'email' => $target->email], ['super_admin']);
    }

    public function test_role_and_password_changes_are_logged_without_secrets(): void
    {
        $editor = $this->staff(StaffRole::BlogEditor);

        Livewire::test(EditUser::class, ['record' => $editor->getRouteKey()])
            ->fillForm(['roles' => ['blog_editor', 'media_manager'], 'password' => 'another-pass-456'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue($editor->fresh()->hasRole('media_manager'));

        $logged = Activity::all()->toJson();
        $this->assertStringContainsString('roles_changed', $logged);
        $this->assertStringContainsString('password_changed', $logged);
        $this->assertStringNotContainsString('another-pass-456', $logged);
        $this->assertStringNotContainsString($editor->fresh()->password, $logged);
    }

    public function test_deactivate_action_from_the_staff_table(): void
    {
        $editor = $this->staff(StaffRole::BlogEditor);

        Livewire::test(ListUsers::class)->callTableAction('toggleActive', $editor);

        $this->assertFalse($editor->fresh()->is_active);
    }

    public function test_last_super_admin_has_no_deactivate_or_remove_action(): void
    {
        Livewire::test(ListUsers::class)
            ->assertTableActionHidden('toggleActive', $this->admin)
            ->assertTableActionHidden('delete', $this->admin);
    }

    public function test_sign_ins_are_audited(): void
    {
        auth()->logout();
        $user = $this->staff(StaffRole::BlogEditor, ['password' => 'correct-pass-123']);

        $this->assertFalse(auth()->attempt(['email' => $user->email, 'password' => 'wrong-pass']));
        $this->assertTrue(auth()->attempt(['email' => $user->email, 'password' => 'correct-pass-123']));

        $this->assertDatabaseHas('activity_log', ['event' => 'login_failed']);
        $this->assertDatabaseHas('activity_log', ['event' => 'login', 'causer_id' => $user->id]);
        $this->assertNotNull($user->fresh()->last_login_at);
        $this->assertStringNotContainsString('wrong-pass', Activity::all()->toJson());
    }
}

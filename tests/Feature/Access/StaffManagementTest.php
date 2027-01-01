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

    public function test_new_staff_member_is_invited_until_first_sign_in_then_active(): void
    {
        Mail::fake();

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Invite Test',
                'email' => 'invite-test@cilindia.in',
                'password' => 'a-secure-pass-123',
                'roles' => ['content_editor'],
                'direct_permissions' => [],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $user = User::where('email', 'invite-test@cilindia.in')->firstOrFail();

        // Invite sent, never signed in: shown as Invited, not Active.
        $this->assertSame('Invited', $user->staffStatus());
        $this->assertNotNull($user->invited_at);
        $this->assertNull($user->last_login_at);

        Livewire::test(ListUsers::class)
            ->assertCanSeeTableRecords([$user])
            ->assertTableActionVisible('resendInvite', $user);

        // First sign-in makes them Active and hides the resend action.
        auth()->logout();
        $this->assertTrue(auth()->attempt([
            'email' => 'invite-test@cilindia.in',
            'password' => 'a-secure-pass-123',
        ]));

        $this->assertSame('Active', $user->fresh()->staffStatus());
        $this->assertNotNull($user->fresh()->last_login_at);

        $this->actingAs($this->admin);
        Livewire::test(ListUsers::class)
            ->assertTableActionHidden('resendInvite', $user->fresh());
    }

    public function test_resend_invite_replaces_the_expired_link_and_login_activates(): void
    {
        Mail::fake();

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Invite Test',
                'email' => 'invite-test@cilindia.in',
                'password' => 'a-secure-pass-123',
                'roles' => ['content_editor'],
                'direct_permissions' => [],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $user = User::where('email', 'invite-test@cilindia.in')->firstOrFail();
        $firstUrl = null;
        Mail::assertSent(StaffWelcome::class, function (StaffWelcome $mail) use (&$firstUrl) {
            $firstUrl = $mail->setPasswordUrl;

            return true;
        });

        // Simulate the first link expiring: its token no longer works.
        \Illuminate\Support\Facades\DB::table('password_reset_tokens')
            ->where('email', 'invite-test@cilindia.in')
            ->update(['created_at' => now()->subDays(2)]);

        // Admin resends the invite from the staff list.
        Livewire::test(ListUsers::class)
            ->callTableAction('resendInvite', $user);

        $secondUrl = null;
        Mail::assertSent(StaffWelcome::class, 2);
        foreach (Mail::sent(StaffWelcome::class) as $mail) {
            $secondUrl = $mail->setPasswordUrl;
        }
        $this->assertNotSame($firstUrl, $secondUrl);
        $this->assertNotNull($user->fresh()->invited_at);

        // The new link opens and sets the password; the old token is dead.
        auth()->logout();
        $this->get($secondUrl)->assertOk();

        parse_str((string) parse_url((string) $firstUrl, PHP_URL_QUERY), $oldQuery);
        $this->assertFalse(\Illuminate\Support\Facades\Password::broker()->tokenExists(
            $user,
            $oldQuery['token'],
        ));

        parse_str((string) parse_url((string) $secondUrl, PHP_URL_QUERY), $query);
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
            'email' => 'invite-test@cilindia.in',
            'password' => 'my-own-new-pass-789',
        ]));
        $this->assertSame('Active', $user->fresh()->staffStatus());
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

    public function test_welcome_email_puts_set_password_first_then_sign_in(): void
    {
        $staff = $this->staff(StaffRole::BlogEditor, ['name' => 'Priya Shah']);
        $mail = new StaffWelcome($staff, 'https://cilindia.in/admin/login', 'https://cilindia.in/admin/password-reset?token=x');

        foreach ([$mail->render(), view('mail.staff-welcome', [
            'staff' => $staff,
            'roleLabels' => $mail->roleLabels,
            'loginUrl' => $mail->loginUrl,
            'setPasswordUrl' => $mail->setPasswordUrl,
        ])->render()] as $body) {
            $this->assertStringContainsString('Hello Priya Shah,', $body);
            $this->assertStringContainsString('CIL India has invited you to join as a staff member', $body);
            $this->assertStringContainsString('Set your password', $body);
            $this->assertLessThan(
                strpos($body, 'After setting your password, sign in here'),
                strpos($body, 'Set your password'),
                'Set-password must come before the sign-in link'
            );
            $this->assertStringContainsString('Forgot password', $body);
        }
    }

    public function test_full_invite_flow_then_deactivate_activate_and_permanent_remove(): void
    {
        Mail::fake();

        // 1. Invite: admin adds the staff member, welcome email goes out.
        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Flow Test',
                'email' => 'flow-test@cilindia.in',
                'password' => 'admin-set-pass-123',
                'roles' => ['content_editor'],
                'direct_permissions' => [],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $user = User::where('email', 'flow-test@cilindia.in')->firstOrFail();
        $this->assertSame('Invited', $user->staffStatus());

        $setPasswordUrl = null;
        Mail::assertSent(StaffWelcome::class, function (StaffWelcome $mail) use (&$setPasswordUrl) {
            $setPasswordUrl = $mail->setPasswordUrl;

            return $mail->hasTo('flow-test@cilindia.in');
        });

        // 2. The email link opens and the staff member sets their own password.
        auth()->logout();
        $this->get($setPasswordUrl)->assertOk();
        parse_str((string) parse_url((string) $setPasswordUrl, PHP_URL_QUERY), $query);
        Livewire::test(\Filament\Auth\Pages\PasswordReset\ResetPassword::class, [
            'email' => $query['email'],
            'token' => $query['token'],
        ])
            ->fillForm([
                'password' => 'my-own-pass-456',
                'passwordConfirmation' => 'my-own-pass-456',
            ])
            ->call('resetPassword')
            ->assertHasNoFormErrors();

        // 3. Login with the new password works; status becomes Active.
        $this->assertTrue(auth()->attempt(['email' => 'flow-test@cilindia.in', 'password' => 'my-own-pass-456']));
        $this->assertSame('Active', $user->fresh()->staffStatus());
        auth()->logout();

        // 4. Deactivate: account stays in the database, panel access stops.
        $this->actingAs($this->admin);
        Livewire::test(ListUsers::class)->callTableAction('toggleActive', $user);
        $this->assertDatabaseHas('users', ['email' => 'flow-test@cilindia.in', 'is_active' => false]);
        $this->assertFalse($user->fresh()->canAccessPanel(\Filament\Facades\Filament::getPanel('admin')));
        $this->assertSame('Deactivated', $user->fresh()->staffStatus());

        // 5. Activate again: access returns.
        Livewire::test(ListUsers::class)->callTableAction('toggleActive', $user->fresh());
        $this->assertTrue($user->fresh()->is_active);
        $this->assertTrue($user->fresh()->canAccessPanel(\Filament\Facades\Filament::getPanel('admin')));

        // 6. Remove: permanently gone from the database, cannot sign in,
        //    history kept as "Removed staff", nothing to restore.
        Livewire::test(ListUsers::class)->callTableAction('delete', $user->fresh());
        $this->assertDatabaseMissing('users', ['email' => 'flow-test@cilindia.in']);
        $this->assertNull(User::withTrashed()->where('email', 'flow-test@cilindia.in')->first());
        auth()->logout();
        $this->assertFalse(auth()->attempt(['email' => 'flow-test@cilindia.in', 'password' => 'my-own-pass-456']));
        $this->assertTrue(Activity::where('properties->removed_staff', 'Removed staff')->exists());
        $this->assertFalse($this->admin->can('restore', $user));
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

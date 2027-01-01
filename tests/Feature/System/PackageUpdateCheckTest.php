<?php

namespace Tests\Feature\System;

use App\Enums\StaffRole;
use App\Mail\PackageSecurityAlert;
use App\Models\System\PackageUpdateReport;
use App\Support\Health\PackageUpdateChecker;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Blog\BlogTestCase;

class PackageUpdateCheckTest extends BlogTestCase
{
    private array $fakeAdvisories = [];

    private bool $packagistDown = false;

    private function fakePackagist(array $advisories = []): void
    {
        $this->fakeAdvisories = $advisories;
        Http::fake([
            'packagist.org/api/security-advisories/' => fn () => $this->packagistDown
                ? Http::response('down', 503)
                : Http::response(['advisories' => $this->fakeAdvisories]),
            'repo.packagist.org/p2/*' => function ($request) {
                if ($this->packagistDown) {
                    return Http::response('down', 503);
                }
                preg_match('#p2/(.+)\.json#', $request->url(), $m);
                $name = $m[1];

                return Http::response(['packages' => [$name => [['version' => 'v99.0.0']]]]);
            },
        ]);
    }

    private function advisory(string $affected, string $id = 'PKSA-test-0001'): array
    {
        return ['laravel/framework' => [[
            'advisoryId' => $id,
            'title' => 'Test security issue',
            'severity' => 'high',
            'link' => 'https://example.org/advisory',
            'cve' => null,
            'affectedVersions' => $affected,
        ]]];
    }

    public function test_check_lists_real_packages_with_current_versions(): void
    {
        $this->fakePackagist();
        $report = app(PackageUpdateChecker::class)->run();

        $this->assertSame('ok', $report->status);
        $names = collect($report->packages)->pluck('name');
        $this->assertContains('laravel/framework', $names);
        $this->assertContains('filament/filament', $names);
        $laravel = collect($report->packages)->firstWhere('name', 'laravel/framework');
        $this->assertTrue($laravel['direct']);
        $this->assertMatchesRegularExpression('/^v?13\./', $laravel['current']);
        $this->assertSame('v99.0.0', $laravel['latest']);
        $this->assertTrue($laravel['update_available']);
    }

    public function test_no_email_when_all_clear(): void
    {
        Mail::fake();
        $this->fakePackagist();
        app(PackageUpdateChecker::class)->run();
        Mail::assertNothingSent();
    }

    public function test_email_only_for_new_security_issue_and_never_repeated(): void
    {
        Mail::fake();
        // Affects the installed Laravel 13.x.
        $this->fakePackagist($this->advisory('>=13.0.0,<99.0.0'));
        app(PackageUpdateChecker::class)->run();
        Mail::assertSent(PackageSecurityAlert::class, 1);
        Mail::assertSent(PackageSecurityAlert::class, fn ($mail) => $mail->hasTo($this->admin->email));

        // Same advisory again on the next check: no second email.
        app(PackageUpdateChecker::class)->run();
        Mail::assertSent(PackageSecurityAlert::class, 1);

        // A different, new advisory: one more email.
        $this->fakeAdvisories = $this->advisory('>=13.0.0,<99.0.0', 'PKSA-test-0002');
        app(PackageUpdateChecker::class)->run();
        Mail::assertSent(PackageSecurityAlert::class, 2);
    }

    public function test_advisory_for_other_versions_is_not_an_issue(): void
    {
        Mail::fake();
        $this->fakePackagist($this->advisory('<12.0.0'));
        $report = app(PackageUpdateChecker::class)->run();

        $laravel = collect($report->packages)->firstWhere('name', 'laravel/framework');
        $this->assertSame([], $laravel['advisories']);
        Mail::assertNothingSent();
    }

    public function test_packagist_failure_keeps_previous_report_and_page_loads(): void
    {
        $this->fakePackagist();
        app(PackageUpdateChecker::class)->run();

        $this->packagistDown = true;
        $report = app(PackageUpdateChecker::class)->run();
        $this->assertSame('failed', $report->status);
        $this->assertNotEmpty($report->packages);

        $this->actingAs($this->admin)->get('/admin/health')
            ->assertOk()
            ->assertSee('Package updates')
            ->assertSee('laravel/framework')
            ->assertSee('Last checked');
    }

    public function test_health_package_section_super_admin_only(): void
    {
        $this->fakePackagist($this->advisory('>=13.0.0,<99.0.0'));
        Mail::fake();
        app(PackageUpdateChecker::class)->run();

        $this->actingAs($this->admin)->get('/admin/health')
            ->assertOk()->assertSee('Security issue')->assertSee('Test security issue');
        $this->actingAs($this->staff(StaffRole::Admin))->get('/admin/health')->assertForbidden();
    }

    public function test_schedule_runs_at_8am_and_8pm(): void
    {
        $events = collect(app(Schedule::class)->events())
            ->filter(fn ($event) => str_contains($event->command ?? '', 'cil:check-package-updates'));
        $this->assertCount(1, $events);
        $this->assertSame('0 8,20 * * *', $events->first()->expression);
    }

    public function test_version_constraint_matching(): void
    {
        $this->assertTrue(PackageUpdateChecker::versionMatches('v13.44.1', '>=13.0.0,<13.46.0|<12.77.0'));
        $this->assertFalse(PackageUpdateChecker::versionMatches('v13.50.0', '>=13.0.0,<13.46.0|<12.77.0'));
        $this->assertTrue(PackageUpdateChecker::versionMatches('1.2.3', '*'));
        $this->assertTrue(PackageUpdateChecker::versionMatches('v5.12.1', '5.*'));
        $this->assertFalse(PackageUpdateChecker::versionMatches('v6.0.0', '5.*'));
        // Real Packagist formats: "||" alternatives and space-separated ranges.
        $this->assertFalse(PackageUpdateChecker::versionMatches('v8.2.3', '>=4.4.0,<4.4.4||>=5.0.0,<5.0.4'));
        $this->assertTrue(PackageUpdateChecker::versionMatches('v5.0.2', '>=4.4.0,<4.4.4||>=5.0.0,<5.0.4'));
        $this->assertFalse(PackageUpdateChecker::versionMatches('3.17.0', '>=3.0.0 <3.8.4|<2.72.6'));
        $this->assertTrue(PackageUpdateChecker::versionMatches('3.5.0', '>=3.0.0 <3.8.4|<2.72.6'));
    }
}

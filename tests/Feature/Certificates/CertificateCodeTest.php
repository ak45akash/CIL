<?php

namespace Tests\Feature\Certificates;

use App\Actions\Certificates\CertificateManager;
use App\Enums\StaffRole;
use App\Exceptions\CertificateCodeException;
use App\Models\Certificates\Certificate;
use App\Support\Certificates\CertificateCode;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;

class CertificateCodeTest extends CertificateTestCase
{
    public function test_code_format_and_real_dates_are_validated(): void
    {
        $this->assertTrue(CertificateCode::isValid('2026082219'));
        $this->assertSame(19, CertificateCode::parse('2026082219')['sequence']);
        $this->assertSame('2026-08-22', CertificateCode::parse('2026082219')['date']->format('Y-m-d'));

        foreach (['202608221', '20260822190', '2026AB2219', '2026022919', '2026130119', '2026083219', '2026082200'] as $bad) {
            $this->assertFalse(CertificateCode::isValid($bad), $bad);
        }
    }

    public function test_codes_are_never_generated_the_given_id_is_kept_exactly(): void
    {
        $manager = app(CertificateManager::class);

        // No code given: refused, never auto-generated or renamed.
        try {
            $manager->create($this->admin, [], Carbon::parse('2026-08-22'));
            $this->fail('a code was generated');
        } catch (CertificateCodeException $e) {
            $this->assertStringContainsString('never generated or renamed', $e->getMessage());
        }
        $this->assertSame(0, Certificate::count());

        $this->assertSame('2026082204', $manager->create($this->admin, [], null, '2026082204')->code);
        $this->assertSame('2026082301', $manager->create($this->admin, [], null, '2026082301')->code);
    }

    public function test_existing_code_must_be_free_and_match_issue_date(): void
    {
        $manager = app(CertificateManager::class);
        $manager->create($this->admin, [], null, '2025121003');

        try {
            $manager->create($this->admin, [], null, '2025121003');
            $this->fail('duplicate accepted');
        } catch (CertificateCodeException) {
        }

        $this->expectException(CertificateCodeException::class);
        $manager->create($this->admin, [], Carbon::parse('2025-12-11'), '2025121004');
    }

    public function test_changing_a_code_keeps_the_old_one_working(): void
    {
        $manager = app(CertificateManager::class);
        $certificate = $manager->create($this->admin, ['details' => ['article' => 'Ring']], null, '2024070107');

        $manager->changeCode($this->admin, $certificate, '2024070108', 'Typo on intake');

        $this->assertSame('2024070108', $certificate->fresh()->code);
        $this->assertTrue(Certificate::findByCodeOrAlias('2024070107')->is($certificate));
        $this->assertTrue(CertificateCode::isTaken('2024070107'), 'old codes are never reissued');
        $this->assertDatabaseHas('activity_log', ['event' => 'code_changed']);
    }

    public function test_permissions(): void
    {
        $manager = app(CertificateManager::class);
        $blogEditor = $this->staff(StaffRole::BlogEditor);
        $certificateManager = $this->staff(StaffRole::CertificateManager);

        $certificate = $manager->create($certificateManager, ['details' => ['article' => 'Ring']], null, '2026100101');
        $manager->publish($certificateManager, $certificate);

        $writer = $this->staff(StaffRole::Auditor);
        $writer->givePermissionTo(['certificates.create', 'certificates.update']);
        $this->assertFalse($writer->can('update', $certificate->fresh()), 'published certificates need publish rights to edit');
        $this->assertFalse($writer->can('changeCode', $certificate->fresh()));
        $this->assertFalse($certificateManager->can('forceDelete', $certificate), 'codes are never freed by hard deletion');

        $this->expectException(AuthorizationException::class);
        $manager->create($blogEditor, []);
    }

    public function test_only_public_fields_are_exposed(): void
    {
        $certificate = app(CertificateManager::class)->create($this->admin, ['details' => [
            'article' => 'Ring', 'gross_weight' => '4.300', 'client_name' => 'Chauhan Sons', 'unknown_field' => 'x',
        ]], null, '2026100102');

        $public = collect($certificate->publicDetails());
        $this->assertSame(['Article', 'Gross weight'], $public->pluck('label')->all());
        $this->assertSame('4.300 g', $public->firstWhere('label', 'Gross weight')['value']);
        $this->assertArrayNotHasKey('unknown_field', $certificate->details);
        $this->assertSame('Chauhan Sons', $certificate->detail('client_name'), 'staff-only values are stored');
    }

    public function test_publishing_requires_content_and_numbers_are_validated(): void
    {
        $manager = app(CertificateManager::class);

        try {
            $manager->create($this->admin, ['details' => ['gross_weight' => 'heavy']], null, '2026100103');
            $this->fail('non-numeric weight accepted');
        } catch (\Illuminate\Validation\ValidationException) {
        }

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $manager->publish($this->admin, $manager->create($this->admin, [], null, '2026100104'));
    }
}

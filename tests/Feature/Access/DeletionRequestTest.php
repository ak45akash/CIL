<?php

namespace Tests\Feature\Access;

use App\Actions\Certificates\CertificateManager;
use App\Actions\Videography\VideographyManager;
use App\Enums\CertificateStatus;
use App\Enums\StaffRole;
use App\Enums\VideographyStatus;
use App\Filament\Resources\Certificates\Pages\ListCertificates;
use App\Filament\Resources\VideographyItems\Pages\ListVideographyItems;
use App\Models\Certificates\Certificate;
use App\Models\Videography\VideographyItem;
use Database\Seeders\CertificateFieldsSeeder;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;
use Tests\Feature\Videography\VideographyTestCase;

/**
 * Akash's rule: real deletion belongs to Admin / Super Admin only.
 * A manager pressing Delete unpublishes the record and marks it
 * "Deletion requested" for an Admin to delete or publish again.
 */
class DeletionRequestTest extends VideographyTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CertificateFieldsSeeder::class);
    }

    public function test_manager_roles_have_no_delete_permission_by_default_but_can_request_it(): void
    {
        $certificates = Role::findByName(StaffRole::CertificateManager->value);
        $this->assertFalse($certificates->hasPermissionTo('certificates.delete'));
        $this->assertTrue($certificates->hasPermissionTo('certificates.request_delete'));

        $videos = Role::findByName(StaffRole::VideographyManager->value);
        $this->assertFalse($videos->hasPermissionTo('videography.delete'));
        $this->assertTrue($videos->hasPermissionTo('videography.request_delete'));

        // Admin and Super Admin keep the real delete permission.
        $this->assertTrue(Role::findByName(StaffRole::Admin->value)->hasPermissionTo('certificates.delete'));
        $this->assertTrue(Role::findByName(StaffRole::Admin->value)->hasPermissionTo('videography.delete'));
        $this->assertTrue(Role::findByName(StaffRole::SuperAdmin->value)->hasPermissionTo('certificates.delete'));
    }

    public function test_certificate_manager_delete_unpublishes_and_marks_for_admin_review(): void
    {
        $manager = $this->staff(StaffRole::CertificateManager);
        $certificates = app(CertificateManager::class);
        $certificate = $certificates->create($manager, ['details' => ['article' => 'Ring']], null, '2027010201');
        $certificates->publish($manager, $certificate);

        $this->assertFalse($manager->can('delete', $certificate->fresh()), 'manager cannot really delete');

        $this->actingAs($manager);
        Livewire::test(ListCertificates::class)
            ->assertTableActionHidden('delete', $certificate)
            ->assertTableActionVisible('requestDelete', $certificate)
            ->callTableAction('requestDelete', $certificate);

        $certificate = $certificate->fresh();
        $this->assertFalse($certificate->trashed(), 'not deleted, only unpublished');
        $this->assertSame(CertificateStatus::Draft, $certificate->status);
        $this->assertTrue($certificate->deletionRequested());
        $this->assertSame($manager->id, $certificate->deletion_requested_by);
        $this->assertNotNull($certificate->deletion_requested_at);

        // Customers no longer find it.
        $this->get('/?s=2027010201')->assertOk()->assertSee('No data found. Please check your certificate / report / video code.');

        // The request is in the activity log with who asked.
        $this->assertTrue(Activity::query()
            ->where('log_name', 'certificates')->where('event', 'deletion_requested')
            ->where('subject_id', $certificate->id)->where('causer_id', $manager->id)->exists());

        // Admin sees it clearly in the list.
        $this->actingAs($this->staff(StaffRole::Admin));
        Livewire::test(ListCertificates::class)
            ->assertSee('Deletion requested')
            ->assertTableActionVisible('delete', $certificate);
    }

    public function test_admin_can_publish_a_deletion_requested_certificate_again(): void
    {
        $manager = $this->staff(StaffRole::CertificateManager);
        $certificates = app(CertificateManager::class);
        $certificate = $certificates->create($manager, ['details' => ['article' => 'Ring']], null, '2027010202');
        $certificates->publish($manager, $certificate);
        $certificates->requestDeletion($manager, $certificate->fresh());

        $admin = $this->staff(StaffRole::Admin);
        $certificates->publish($admin, $certificate->fresh());

        $certificate = $certificate->fresh();
        $this->assertSame(CertificateStatus::Published, $certificate->status);
        $this->assertFalse($certificate->deletionRequested(), 'publishing clears the request');
        $this->get('/?s=2027010202')->assertOk()->assertDontSee('No data found. Please check your certificate / report / video code.');
    }

    public function test_admin_delete_still_works_directly(): void
    {
        $certificates = app(CertificateManager::class);
        $certificate = $certificates->create($this->admin, ['details' => ['article' => 'Ring']], null, '2027010203');
        $certificates->publish($this->admin, $certificate);

        $this->actingAs($this->staff(StaffRole::Admin));
        Livewire::test(ListCertificates::class)
            ->assertTableActionVisible('delete', $certificate)
            ->assertTableActionHidden('requestDelete', $certificate)
            ->callTableAction('delete', $certificate);

        $this->assertTrue(Certificate::withTrashed()->find($certificate->id)->trashed());
    }

    public function test_video_manager_delete_unpublishes_and_marks_for_admin_review(): void
    {
        $manager = $this->staff(StaffRole::VideographyManager);
        $videos = app(VideographyManager::class);
        $item = $videos->create($manager, ['video_media_id' => $this->uploadVideo('V2027010201.mp4')->id], null, 'V2027010201');
        $videos->publish($manager, $item);

        $this->assertFalse($manager->can('delete', $item->fresh()), 'manager cannot really delete');

        $this->actingAs($manager);
        Livewire::test(ListVideographyItems::class)
            ->assertTableActionHidden('delete', $item)
            ->assertTableActionVisible('requestDelete', $item)
            ->callTableAction('requestDelete', $item);

        $item = $item->fresh();
        $this->assertFalse($item->trashed(), 'not deleted, only unpublished');
        $this->assertSame(VideographyStatus::Draft, $item->status);
        $this->assertTrue($item->deletionRequested());
        $this->assertSame($manager->id, $item->deletion_requested_by);

        $this->get('/?s=V2027010201')->assertOk()->assertSee('No data found. Please check your certificate / report / video code.');

        $this->assertTrue(Activity::query()
            ->where('log_name', 'videography')->where('event', 'deletion_requested')
            ->where('subject_id', $item->id)->where('causer_id', $manager->id)->exists());

        // Admin can publish it again, which clears the request.
        $videos->publish($this->staff(StaffRole::Admin), $item->fresh());
        $item = $item->fresh();
        $this->assertSame(VideographyStatus::Published, $item->status);
        $this->assertFalse($item->deletionRequested());
    }

    public function test_admin_can_delete_a_deletion_requested_video(): void
    {
        $manager = $this->staff(StaffRole::VideographyManager);
        $videos = app(VideographyManager::class);
        $item = $videos->create($manager, ['video_media_id' => $this->uploadVideo('V2027010202.mp4', 'b')->id], null, 'V2027010202');
        $videos->publish($manager, $item);
        $videos->requestDeletion($manager, $item->fresh());

        $this->actingAs($this->staff(StaffRole::Admin));
        Livewire::test(ListVideographyItems::class)
            ->assertSee('Deletion requested')
            ->assertTableActionVisible('delete', $item)
            ->callTableAction('delete', $item);

        $this->assertTrue(VideographyItem::withTrashed()->find($item->id)->trashed());
    }
}

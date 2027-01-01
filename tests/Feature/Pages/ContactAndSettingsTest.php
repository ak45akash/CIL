<?php

namespace Tests\Feature\Pages;

use App\Enums\StaffRole;
use App\Filament\Pages\SiteSettingsPage;
use App\Filament\Resources\Enquiries\Pages\ListEnquiries;
use App\Http\Controllers\ContactController;
use App\Mail\EnquiryReceived;
use App\Models\Site\Enquiry;
use App\Support\SiteSettings;
use Database\Seeders\SitePagesSeeder;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\Feature\Media\MediaTestCase;

class ContactAndSettingsTest extends MediaTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SitePagesSeeder::class);
    }

    private function form(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Asha Mehta',
            'email' => 'Asha@Example.com',
            'phone' => '+91 98765 43210',
            'topic' => 'videography',
            'message' => 'We would like videos of our bridal collection.',
            'website' => '',
            'form_token' => Crypt::encryptString((string) now()->subMinute()->timestamp),
        ], $overrides);
    }

    public function test_contact_page_shows_the_protected_form(): void
    {
        $this->get('/contact')->assertOk()
            ->assertSee('name="website"', false)
            ->assertSee('name="form_token"', false)
            ->assertSee('name="_token"', false);
    }

    public function test_valid_enquiry_is_stored(): void
    {
        $this->post('/contact', $this->form())
            ->assertRedirect(url('/contact').'#enquiry')
            ->assertSessionHas('enquiry_sent');

        $enquiry = Enquiry::firstOrFail();
        $this->assertSame('asha@example.com', $enquiry->email);
        $this->assertSame('new', $enquiry->status);
        $this->assertNotNull($enquiry->ip_hash);
        $this->assertNotSame('127.0.0.1', $enquiry->ip_hash);

        $this->followingRedirects()->post('/contact', $this->form())->assertSee('your message has been sent');
    }

    public function test_spam_is_silently_discarded(): void
    {
        $this->post('/contact', $this->form(['website' => 'http://spam.example']))->assertSessionHas('enquiry_sent');
        $this->post('/contact', $this->form(['form_token' => ContactController::formToken()]))->assertSessionHas('enquiry_sent'); // too fast
        $this->post('/contact', $this->form(['form_token' => 'tampered']))->assertSessionHas('enquiry_sent');
        $this->post('/contact', $this->form(['form_token' => Crypt::encryptString((string) now()->subDays(2)->timestamp)]))->assertSessionHas('enquiry_sent');

        $this->assertDatabaseCount('enquiries', 0);
    }

    public function test_validation_errors_are_shown(): void
    {
        $this->from('/contact')->post('/contact', $this->form(['email' => 'nope', 'message' => 'hi', 'topic' => 'invalid']))
            ->assertRedirect('/contact')
            ->assertSessionHasErrors(['email', 'message', 'topic']);
    }

    public function test_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/contact', $this->form())->assertRedirect();
        }

        $this->post('/contact', $this->form())->assertStatus(429);
    }

    public function test_notification_email_only_when_configured(): void
    {
        Mail::fake();
        $this->post('/contact', $this->form());
        Mail::assertNothingSent();

        app(SiteSettings::class)->save([
            'enquiry_notify_email' => 'office@cil.test',
            'enquiry_notify_cc' => 'copy@cil.test, second-copy@cil.test',
            'enquiry_notify_bcc' => 'hidden@cil.test, second-hidden@cil.test',
        ]);
        $this->post('/contact', $this->form(['name' => 'Second']));
        Mail::assertSent(EnquiryReceived::class, fn ($mail) => $mail->hasTo('office@cil.test')
            && $mail->hasCc('copy@cil.test')
            && $mail->hasCc('second-copy@cil.test')
            && $mail->hasBcc('hidden@cil.test')
            && $mail->hasBcc('second-hidden@cil.test')
            && $mail->hasReplyTo('asha@example.com'));
    }

    public function test_settings_drive_public_contact_details(): void
    {
        // Archived defaults are seeded; staff can change them in settings.
        $this->get('/')->assertSee('mailto:admin@cilindia.in', false);

        $this->actingAs($this->admin);
        Livewire::test(SiteSettingsPage::class)
            ->fillForm(['contact_email' => 'hello@cil.test', 'contact_phone' => '+91 11 2345 6789', 'social_instagram' => 'https://instagram.com/cil'])
            ->call('save')
            ->assertHasNoFormErrors();
        auth()->logout();

        $this->get('/')->assertSee('mailto:hello@cil.test', false)->assertSee('https://instagram.com/cil', false);
        $this->get('/contact')->assertSee('tel:+911123456789', false);
    }

    public function test_settings_and_enquiries_access(): void
    {
        $this->actingAs($this->staff(StaffRole::ContentEditor))->get('/admin/settings')->assertForbidden();
        $this->actingAs($this->admin)->get('/admin/settings')->assertOk();

        $this->post('/contact', $this->form());
        $enquiry = Enquiry::firstOrFail();

        $contentEditor = $this->staff(StaffRole::ContentEditor);
        $this->actingAs($contentEditor)->get('/admin/enquiries')->assertOk();
        $this->actingAs($contentEditor)->get("/admin/enquiries/{$enquiry->id}")->assertOk()->assertSee('bridal collection');
        $this->actingAs($this->staff(StaffRole::MediaManager))->get('/admin/enquiries')->assertForbidden();

        $this->actingAs($contentEditor);
        Livewire::test(ListEnquiries::class)
            ->callTableAction('markHandled', $enquiry, data: ['staff_notes' => 'Called back'])
            ->assertHasNoTableActionErrors();

        $this->assertSame('handled', $enquiry->fresh()->status);
        $this->assertSame($contentEditor->id, $enquiry->fresh()->handled_by);
        $this->assertFalse($contentEditor->can('delete', $enquiry), 'content editors cannot delete enquiries');
    }
}

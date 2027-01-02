<?php

namespace Tests\Feature\Crm;

use App\Enums\LeadStatus;
use App\Enums\StaffRole;
use App\Enums\SubFirm;
use App\Filament\Resources\Leads\Pages\EditLead;
use App\Filament\Resources\Leads\Pages\ListLeads;
use App\Filament\Resources\Leads\RelationManagers\LeadCommentsRelationManager;
use App\Mail\LeadFollowUpReminder;
use App\Models\Crm\Lead;
use App\Support\Crm\LeadExporter;
use App\Support\Crm\LeadImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Tests\TestCase;

class LeadsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccess();
    }

    public function test_leads_are_super_admin_only_for_now(): void
    {
        $superAdmin = $this->staff(StaffRole::SuperAdmin);
        $admin = $this->staff(StaffRole::Admin);
        $helpDesk = $this->staff(StaffRole::HelpDesk);

        // Help Desk role exists but has no access yet.
        $this->assertSame([], $helpDesk->getAllPermissions()->pluck('name')->all());
        $this->assertFalse($admin->can('leads.view'));
        $this->assertTrue($superAdmin->can('leads.view'));

        $this->actingAs($superAdmin)->get('/admin/leads')->assertOk()->assertSee('Leads');
        $this->actingAs($superAdmin)->get('/admin/leads/create')->assertOk();
        $this->actingAs($admin)->get('/admin/leads')->assertForbidden();
        $this->actingAs($helpDesk)->get('/admin/leads')->assertForbidden();
        $this->actingAs($helpDesk)->get('/admin/certificates')->assertForbidden();
        $this->actingAs($helpDesk)->get('/admin/health')->assertForbidden();
        $this->actingAs($helpDesk)->get('/admin/staff')->assertForbidden();
    }

    public function test_excel_import_adds_leads_and_skips_duplicates_and_invalid_rows(): void
    {
        $actor = $this->staff(StaffRole::SuperAdmin);
        Lead::create(['firm_name' => 'Existing Jewellers', 'phone' => '98140 00001', 'city' => 'Ludhiana', 'state' => 'Punjab']);

        $path = tempnam(sys_get_temp_dir(), 'leads').'.xlsx';
        $writer = new XlsxWriter;
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues(['Firm name', 'Phone', 'Email', 'City', 'State']));
        for ($i = 1; $i <= 10; $i++) {
            $writer->addRow(Row::fromValues(["Firm {$i}", '98140000'.str_pad((string) $i, 2, '0', STR_PAD_LEFT), '', $i % 2 ? 'Ludhiana' : 'Amritsar', 'Punjab']));
        }
        $writer->addRow(Row::fromValues(['Existing Jewellers Again', '+91 98140 00001', '', 'Ludhiana', 'Punjab']));
        $writer->addRow(Row::fromValues(['No Phone Firm', '', '', 'Patiala', 'Punjab']));
        $writer->close();

        $result = app(LeadImporter::class)->import($path, 'xlsx', $actor);
        @unlink($path);

        // Firm 1 uses 9814000001, the same number as the existing lead.
        $this->assertSame(9, $result['imported']);
        $this->assertSame(2, $result['duplicates']);
        $this->assertSame(1, $result['invalid']);
        $this->assertSame(10, Lead::count());
        $this->assertSame($actor->id, Lead::where('firm_name', 'Firm 2')->first()->assigned_to);

        // Every imported lead starts fresh for both sub-firms.
        $lead = Lead::where('firm_name', 'Firm 2')->first();
        $this->assertSame(LeadStatus::New, $lead->firmState(SubFirm::CilIndia)->status);
        $this->assertSame(LeadStatus::New, $lead->firmState(SubFirm::Smj)->status);
    }

    public function test_csv_import_and_duplicate_inside_the_sheet(): void
    {
        $actor = $this->staff(StaffRole::SuperAdmin);
        $path = tempnam(sys_get_temp_dir(), 'leads').'.csv';
        file_put_contents($path, "Company,Mobile,City,State\nAlpha Jewels,9876500001,Ludhiana,Punjab\nAlpha Again,09876500001,Ludhiana,Punjab\n");

        $result = app(LeadImporter::class)->import($path, 'csv', $actor);
        @unlink($path);

        $this->assertSame(1, $result['imported']);
        $this->assertSame(1, $result['duplicates']);
    }

    public function test_sub_firm_city_and_status_filters_work_together(): void
    {
        $actor = $this->staff(StaffRole::SuperAdmin);

        $smjInterested = Lead::create(['firm_name' => 'SMJ Interested Ludhiana', 'phone' => '9814000011', 'city' => 'Ludhiana', 'state' => 'Punjab']);
        $smjInterested->firmState(SubFirm::Smj)->update(['status' => LeadStatus::Interested]);

        $cilInterested = Lead::create(['firm_name' => 'CIL Interested Ludhiana', 'phone' => '9814000012', 'city' => 'Ludhiana', 'state' => 'Punjab']);
        $cilInterested->firmState(SubFirm::CilIndia)->update(['status' => LeadStatus::Interested]);

        $smjAmritsar = Lead::create(['firm_name' => 'SMJ Interested Amritsar', 'phone' => '9814000013', 'city' => 'Amritsar', 'state' => 'Punjab']);
        $smjAmritsar->firmState(SubFirm::Smj)->update(['status' => LeadStatus::Interested]);

        $this->actingAs($actor);
        // The big sub-firm dropdown above the list decides which firm's
        // status the status filter applies to.
        Livewire::test(ListLeads::class)
            ->set('firm', SubFirm::Smj->value)
            ->filterTable('city', 'Ludhiana')
            ->filterTable('status', LeadStatus::Interested->value)
            ->assertCanSeeTableRecords([$smjInterested])
            ->assertCanNotSeeTableRecords([$cilInterested, $smjAmritsar])
            // Same filters, other sub-firm: now the CIL India lead matches.
            ->set('firm', SubFirm::CilIndia->value)
            ->assertCanSeeTableRecords([$cilInterested])
            ->assertCanNotSeeTableRecords([$smjInterested, $smjAmritsar]);
    }

    public function test_list_has_one_firm_dropdown_and_one_status_column_that_switch_live(): void
    {
        $actor = $this->staff(StaffRole::SuperAdmin);
        $lead = Lead::create(['firm_name' => 'Demo Jewellers Ludhiana', 'phone' => '9000000001', 'city' => 'Ludhiana', 'state' => 'Punjab']);
        $lead->firmState(SubFirm::Smj)->update(['status' => LeadStatus::Interested]);
        $lead->firmState(SubFirm::CilIndia)->update([
            'status' => LeadStatus::FollowUp,
            'follow_up_at' => now()->addDays(2)->setTime(11, 0),
        ]);
        $lead->comments()->create(['firm' => SubFirm::Smj, 'user_id' => $actor->id, 'body' => 'SMJ: owner is interested.']);
        $lead->comments()->create(['firm' => SubFirm::CilIndia, 'user_id' => $actor->id, 'body' => 'CIL India: call again later.']);

        $this->actingAs($actor);
        $page = Livewire::test(ListLeads::class)
            // One dropdown at the top, one status column — no separate
            // SMJ / CIL India columns any more.
            ->assertSee('Select firm')
            ->assertSee('Add lead')
            ->assertSee('Import from Excel')
            ->assertSee('Download Excel')
            ->assertTableColumnExists('status')
            ->assertTableColumnExists('follow_up')
            ->assertTableColumnExists('latest_comment')
            ->assertTableColumnDoesNotExist('smj_status')
            ->assertTableColumnDoesNotExist('cil_india_status')
            ->assertTableColumnDoesNotExist('next_follow_up');

        // SMJ picked: the Ludhiana lead shows Interested with the SMJ comment.
        $page->set('firm', SubFirm::Smj->value)
            ->assertSee('Leads — SMJ')
            ->assertSee('Interested')
            ->assertSee('SMJ: owner is interested.')
            ->assertDontSee('CIL India: call again later.');

        // Dropdown switched to CIL India, same lead, live: Follow-up status,
        // its follow-up time and the CIL India comment.
        $page->set('firm', SubFirm::CilIndia->value)
            ->assertSee('Leads — CIL India')
            ->assertSee('Follow-up')
            ->assertSee(now()->addDays(2)->setTime(11, 0)->format('d M Y, h:i A'))
            ->assertSee('CIL India: call again later.')
            ->assertDontSee('SMJ: owner is interested.');

        // Opening the lead keeps the firm picked in the list.
        $this->get('/admin/leads/'.$lead->id.'/edit?firm=smj')
            ->assertOk()
            ->assertSee('Status — SMJ');
        Livewire::withQueryParams(['firm' => 'smj'])
            ->test(EditLead::class, ['record' => $lead->id])
            ->assertFormSet(['sub_firm' => 'smj', 'status' => LeadStatus::Interested->value]);
    }

    public function test_firm_is_disabled_inside_a_lead_and_only_that_firm_changes(): void
    {
        $actor = $this->staff(StaffRole::SuperAdmin);
        $lead = Lead::create(['firm_name' => 'Two Firm Jewellers', 'phone' => '9814000021', 'assigned_to' => $actor->id]);
        $lead->firmState(SubFirm::Smj)->update(['status' => LeadStatus::Interested]);
        $lead->comments()->create(['firm' => SubFirm::Smj, 'user_id' => $actor->id, 'body' => 'SMJ: owner is interested.']);
        $lead->comments()->create(['firm' => SubFirm::CilIndia, 'user_id' => $actor->id, 'body' => 'CIL India: not called yet.']);

        $this->actingAs($actor);

        // Opened from the list with SMJ selected: firm shows SMJ, disabled,
        // and the status is SMJ's. There is no way to change the firm inside.
        $page = Livewire::withQueryParams(['firm' => 'smj'])
            ->test(EditLead::class, ['record' => $lead->id])
            ->assertFormSet(['sub_firm' => 'smj', 'status' => LeadStatus::Interested->value])
            ->assertFormFieldIsDisabled('sub_firm')
            ->assertSee('Firm (selected in the leads list)');

        // Changing the status inside saves to SMJ only; CIL India untouched.
        $page->fillForm(['status' => LeadStatus::Converted->value])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(LeadStatus::Converted, $lead->firmState(SubFirm::Smj)->status);
        $this->assertSame(LeadStatus::New, $lead->firmState(SubFirm::CilIndia)->status);

        // Opened with CIL India selected, the same lead shows Not contacted.
        Livewire::withQueryParams(['firm' => 'cil_india'])
            ->test(EditLead::class, ['record' => $lead->id])
            ->assertFormSet(['sub_firm' => 'cil_india', 'status' => LeadStatus::New->value])
            ->assertFormFieldIsDisabled('sub_firm');

        // Comments follow the firm picked in the list, and only that firm.
        Livewire::withQueryParams(['firm' => 'smj'])
            ->test(LeadCommentsRelationManager::class, [
                'ownerRecord' => $lead,
                'pageClass' => EditLead::class,
            ])
            ->assertSee('SMJ: owner is interested.')
            ->assertDontSee('CIL India: not called yet.');
        Livewire::withQueryParams(['firm' => 'cil_india'])
            ->test(LeadCommentsRelationManager::class, [
                'ownerRecord' => $lead,
                'pageClass' => EditLead::class,
            ])
            ->assertSee('CIL India: not called yet.')
            ->assertDontSee('SMJ: owner is interested.');
    }

    public function test_comment_can_be_added_for_the_selected_sub_firm(): void
    {
        $actor = $this->staff(StaffRole::SuperAdmin);
        $lead = Lead::create(['firm_name' => 'Comment Firm', 'phone' => '9814000022', 'assigned_to' => $actor->id]);

        $this->actingAs($actor);
        Livewire::withQueryParams(['firm' => 'smj'])
            ->test(LeadCommentsRelationManager::class, [
                'ownerRecord' => $lead,
                'pageClass' => EditLead::class,
            ])
            ->callTableAction('create', data: ['body' => 'SMJ: call after 2 days.'])
            ->assertHasNoTableActionErrors();

        $comment = $lead->comments()->first();
        $this->assertNotNull($comment);
        $this->assertSame(SubFirm::Smj, $comment->firm);
        $this->assertSame($actor->id, $comment->user_id);
        $this->assertSame(0, $lead->commentsFor(SubFirm::CilIndia)->count());
    }

    public function test_comments_follow_the_firm_picked_in_the_list_even_when_loaded_lazily(): void
    {
        // Regression: the comments relation manager loads lazily in a
        // separate Livewire request without ?firm=, so it used to fall
        // back to CIL India — SMJ comments were saved to CIL India and
        // never showed under SMJ.
        $actor = $this->staff(StaffRole::SuperAdmin);
        $lead = Lead::create(['firm_name' => 'Lazy Comment Firm', 'phone' => '9814000023', 'assigned_to' => $actor->id]);
        $lead->comments()->create(['firm' => SubFirm::Smj, 'user_id' => $actor->id, 'body' => 'SMJ: interested.']);
        $lead->comments()->create(['firm' => SubFirm::CilIndia, 'user_id' => $actor->id, 'body' => 'CIL India: not called.']);

        $this->actingAs($actor);

        // No ?firm= on the request, but the edit page remembered SMJ.
        session(['lead_firm' => 'smj']);
        Livewire::test(LeadCommentsRelationManager::class, [
            'ownerRecord' => $lead,
            'pageClass' => EditLead::class,
        ])
            ->assertSee('Comments — SMJ')
            ->assertSee('SMJ: interested.')
            ->assertDontSee('CIL India: not called.')
            ->callTableAction('create', data: ['body' => 'SMJ: second call done.'])
            ->assertHasNoTableActionErrors()
            ->assertSee('SMJ: second call done.');

        $this->assertSame(2, $lead->commentsFor(SubFirm::Smj)->count());
        $this->assertSame(1, $lead->commentsFor(SubFirm::CilIndia)->count());
    }

    public function test_edit_save_shows_saved_result_and_only_touches_selected_firm(): void
    {
        $actor = $this->staff(StaffRole::SuperAdmin);
        $lead = Lead::create(['firm_name' => 'Edit Save Firm', 'phone' => '9814000024', 'city' => 'Ludhiana', 'state' => 'Punjab', 'assigned_to' => $actor->id]);
        $lead->firmState(SubFirm::Smj)->update(['status' => LeadStatus::Interested]);

        $this->actingAs($actor);
        Livewire::withQueryParams(['firm' => 'smj'])
            ->test(EditLead::class, ['record' => $lead->id])
            ->assertSee('Save lead')
            ->fillForm([
                'city' => 'Mohali',
                'status' => LeadStatus::FollowUp->value,
                'follow_up_at' => now()->addDays(2)->setTime(10, 30)->format('Y-m-d H:i:s'),
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified('Lead saved')
            // Saved result is refilled and visible immediately.
            ->assertFormSet(['city' => 'Mohali', 'status' => LeadStatus::FollowUp->value]);

        $lead->refresh();
        $this->assertSame('Mohali', $lead->city);
        $this->assertSame(LeadStatus::FollowUp, $lead->firmState(SubFirm::Smj)->status);
        $this->assertNotNull($lead->firmState(SubFirm::Smj)->follow_up_at);
        $this->assertSame(LeadStatus::New, $lead->firmState(SubFirm::CilIndia)->status);
        $this->assertNull($lead->firmState(SubFirm::CilIndia)->follow_up_at);
    }

    public function test_follow_up_reminder_email_names_the_sub_firm_and_is_sent_once(): void
    {
        Mail::fake();
        $actor = $this->staff(StaffRole::SuperAdmin);
        $lead = Lead::create([
            'firm_name' => 'Follow Up Firm',
            'phone' => '9814000031',
            'city' => 'Ludhiana',
            'state' => 'Punjab',
            'assigned_to' => $actor->id,
        ]);
        $smj = $lead->firmState(SubFirm::Smj);
        $smj->update(['status' => LeadStatus::FollowUp, 'follow_up_at' => now()->subMinute()]);
        $lead->comments()->create(['firm' => SubFirm::Smj, 'user_id' => $actor->id, 'body' => 'SMJ catalogue call.']);
        $lead->comments()->create(['firm' => SubFirm::CilIndia, 'user_id' => $actor->id, 'body' => 'CIL comment must not appear.']);

        $this->artisan('cil:send-lead-follow-up-reminders')->assertSuccessful();
        $this->artisan('cil:send-lead-follow-up-reminders')->assertSuccessful();

        Mail::assertSent(LeadFollowUpReminder::class, 1);
        Mail::assertSent(LeadFollowUpReminder::class, function ($mail) use ($actor, $smj) {
            return $mail->hasTo($actor->email)
                && $mail->state->is($smj)
                && str_contains($mail->envelope()->subject, 'SMJ');
        });
        $this->assertNotNull($smj->fresh()->follow_up_reminded_at);
        $this->assertNull($lead->firmState(SubFirm::CilIndia)->follow_up_reminded_at);

        // Moving the follow-up time arms a fresh reminder.
        $smj->update(['follow_up_at' => now()->subMinutes(10)]);
        $this->assertNull($smj->fresh()->follow_up_reminded_at);
        $this->artisan('cil:send-lead-follow-up-reminders')->assertSuccessful();
        Mail::assertSent(LeadFollowUpReminder::class, 2);
    }

    public function test_future_follow_up_sends_no_email(): void
    {
        Mail::fake();
        $actor = $this->staff(StaffRole::SuperAdmin);
        $lead = Lead::create([
            'firm_name' => 'Later Firm',
            'phone' => '9814000041',
            'assigned_to' => $actor->id,
        ]);
        $lead->firmState(SubFirm::CilIndia)->update([
            'status' => LeadStatus::FollowUp,
            'follow_up_at' => now()->addDays(2),
        ]);

        $this->artisan('cil:send-lead-follow-up-reminders')->assertSuccessful();

        Mail::assertNothingSent();
    }

    public function test_excel_export_permission_defaults(): void
    {
        $superAdmin = $this->staff(StaffRole::SuperAdmin);
        $admin = $this->staff(StaffRole::Admin);
        $helpDesk = $this->staff(StaffRole::HelpDesk);
        $editor = $this->staff(StaffRole::BlogEditor);

        $this->assertTrue($superAdmin->can('leads.export'));
        // Admin keeps the download permission ready, but cannot see the
        // section yet, so cannot actually download until Akash opens it.
        $this->assertTrue($admin->can('leads.export'));
        $this->assertFalse($admin->can('leads.view'));
        $this->actingAs($admin)->get('/admin/leads')->assertForbidden();
        $this->assertFalse($helpDesk->can('leads.export'));
        $this->assertFalse($editor->can('leads.export'));
    }

    public function test_excel_export_has_only_ticked_columns_and_filtered_rows(): void
    {
        $actor = $this->staff(StaffRole::SuperAdmin);
        $ludhiana = Lead::create(['firm_name' => 'Ludhiana Jewels', 'phone' => '9814000051', 'email' => 'l@example.com', 'city' => 'Ludhiana', 'state' => 'Punjab']);
        $ludhiana->firmState(SubFirm::Smj)->update(['status' => LeadStatus::Interested]);
        $ludhiana->comments()->create(['firm' => SubFirm::Smj, 'user_id' => $actor->id, 'body' => 'SMJ interested.']);
        Lead::create(['firm_name' => 'Amritsar Jewels', 'phone' => '9814000052', 'city' => 'Amritsar', 'state' => 'Punjab']);

        // Filtered to Ludhiana, only firm + sub-firm + status ticked.
        $path = app(LeadExporter::class)->export(
            Lead::query()->where('city', 'Ludhiana'),
            ['firm_name', 'sub_firm', 'status'],
        );
        $rows = $this->readSheet($path);
        @unlink($path);

        $this->assertSame(['Firm name', 'Sub-firm', 'Status'], $rows[0]);
        $this->assertCount(3, $rows); // header + CIL India row + SMJ row
        $this->assertSame(['Ludhiana Jewels', 'CIL India', 'New / Not contacted'], $rows[1]);
        $this->assertSame(['Ludhiana Jewels', 'SMJ', 'Interested'], $rows[2]);

        // All leads, basic columns only: one row per lead, no sub-firm split.
        $path = app(LeadExporter::class)->export(Lead::query()->orderBy('firm_name'), ['firm_name', 'phone', 'city']);
        $rows = $this->readSheet($path);
        @unlink($path);

        $this->assertSame(['Firm name', 'Phone', 'City'], $rows[0]);
        $this->assertCount(3, $rows);
        $this->assertSame(['Amritsar Jewels', '9814000052', 'Amritsar'], $rows[1]);
    }

    public function test_super_admin_can_download_from_the_leads_screen(): void
    {
        $actor = $this->staff(StaffRole::SuperAdmin);
        Lead::create(['firm_name' => 'Download Jewels', 'phone' => '9814000061', 'city' => 'Ludhiana', 'state' => 'Punjab']);

        $this->actingAs($actor);
        Livewire::test(ListLeads::class)
            ->assertActionVisible('export_leads')
            ->callAction('export_leads', data: [
                'scope' => 'all',
                'columns' => ['firm_name', 'phone'],
            ])
            ->assertHasNoActionErrors()
            ->assertFileDownloaded();
    }

    /** @return list<list<string>> */
    private function readSheet(string $path): array
    {
        $reader = new XlsxReader;
        $reader->open($path);
        $rows = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $rows[] = array_map(fn ($cell) => (string) $cell, $row->toArray());
            }
            break;
        }
        $reader->close();

        return $rows;
    }
}
